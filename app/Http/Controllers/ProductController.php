<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Topping;
use App\Services\ProductService;
use App\Services\StockAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin-only. Every product — including canned drinks now — is made from a
 * recipe, so this page shows how many can be made from current stock. Stock
 * itself lives entirely on `ingredients`; there's no separate can-count
 * editing here anymore (see InventoryController + StockCountController).
 */
class ProductController extends Controller
{
    public function index(Request $request, StockAvailability $availability): View
    {
        $filter = in_array($request->query('category'), ['woku_fan', 'fruit_soda', 'canned_drink', 'toppings'], true)
            ? $request->query('category')
            : null;

        $menuItems = $filter === 'toppings'
            ? collect()
            : MenuItem::with('menuItemIngredients')
                ->when($filter, fn ($query) => $query->where('category', $filter))
                ->orderBy('category')
                ->orderBy('menu_name')
                ->get();

        $toppings = ($filter === null || $filter === 'toppings')
            ? Topping::with('toppingIngredients')->orderBy('topping_name')->get()
            : collect();

        $stock = $availability->stockLevels();
        $menuRecipes = $availability->menuRecipes($menuItems);
        $toppingRecipes = $availability->toppingRecipes($toppings);

        return view('inventory.products', [
            'filter' => $filter,
            'menuItems' => $menuItems,
            'toppings' => $toppings,
            'menuCapacity' => $menuItems->mapWithKeys(
                fn ($item) => [$item->menu_item_id => $availability->maxCups($menuRecipes[$item->menu_item_id], $stock)]
            )->all(),
            'toppingCapacity' => $toppings->mapWithKeys(
                fn ($topping) => [$topping->topping_id => $availability->maxCups($toppingRecipes[$topping->topping_id], $stock)]
            )->all(),
            'ingredientNames' => Ingredient::pluck('ingredient_name', 'ingredient_id')->all(),
            // Recipe lines can use any active ingredient except the disposables, which are added per cup automatically
            'recipeIngredients' => Ingredient::where('is_active', true)
                ->where('category', '!=', 'disposables')
                ->orderBy('ingredient_name')
                ->get(['ingredient_id', 'ingredient_name', 'unit']),
        ]);
    }

    public function store(ProductRequest $request, ProductService $products): RedirectResponse
    {
        $item = $products->create($request->validated(), $request->user()->user_id);

        return redirect()->route('products.index', ['category' => $item->category])
            ->with('status', "{$item->menu_name} was added.");
    }

    public function updatePrice(Request $request, MenuItem $menuItem, ProductService $products): RedirectResponse
    {
        $data = $request->validate([
            'base_price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'price_with_toppings' => [Rule::requiredIf($menuItem->has_toppings), 'nullable', 'numeric', 'min:0', 'max:99999.99'],
        ], [
            'price_with_toppings.required' => 'Enter the price with toppings.',
        ]);

        $products->updatePrices(
            $menuItem,
            (float) $data['base_price'],
            isset($data['price_with_toppings']) ? (float) $data['price_with_toppings'] : null,
            $request->user()->user_id,
        );

        return back()->with('status', "{$menuItem->menu_name} price updated.");
    }

    public function toggleMenuItem(MenuItem $menuItem): RedirectResponse
    {
        $menuItem->is_active = ! $menuItem->is_active;
        $menuItem->save();

        AuditLog::record(auth()->id(), $menuItem->is_active ? 'product.enabled' : 'product.disabled', ($menuItem->is_active ? 'Enabled ' : 'Disabled ')."{$menuItem->menu_name} on the POS");

        return back()->with('status', $menuItem->menu_name.($menuItem->is_active ? ' is back on the POS.' : ' was removed from the POS.'));
    }

    public function toggleTopping(Topping $topping): RedirectResponse
    {
        $topping->is_active = ! $topping->is_active;
        $topping->save();

        AuditLog::record(auth()->id(), $topping->is_active ? 'topping.enabled' : 'topping.disabled', ($topping->is_active ? 'Enabled ' : 'Disabled ')."the {$topping->topping_name} topping on the POS");

        return back()->with('status', $topping->topping_name.($topping->is_active ? ' topping is back on the POS.' : ' topping was removed from the POS.'));
    }
}
