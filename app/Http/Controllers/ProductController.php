<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Topping;
use App\Services\ProductService;
use App\Services\StockAvailability;
use App\Services\StockCountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin-only. Every product — canned drinks included — is made from a
 * recipe, so this page shows how many cups/cans can currently be made.
 * Stock itself lives entirely on `ingredients`.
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
            : MenuItem::with('ingredients')
                ->when($filter, fn ($query) => $query->where('category', $filter))
                ->orderBy('category')
                ->orderBy('menu_name')
                ->get();

        $toppings = ($filter === null || $filter === 'toppings')
            ? Topping::with('ingredients')->orderBy('topping_name')->get()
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
            // Recipe lines can use any active ingredient except the disposables, which every Woku Fan/Fruit Soda already carries
            'recipeIngredients' => Ingredient::where('is_active', true)
                ->where('category', '!=', 'disposables')
                ->orderBy('ingredient_name')
                ->get(['ingredient_id', 'ingredient_name', 'unit']),
        ]);
    }

    public function store(StoreProductRequest $request, ProductService $products): RedirectResponse
    {
        $item = $products->create($request->validated(), $request->user());

        return redirect()->route('products.index', ['category' => $item->category])
            ->with('status', "{$item->menu_name} was added.");
    }

    public function updatePrice(Request $request, MenuItem $menuItem, ProductService $products): RedirectResponse
    {
        $data = $request->validate([
            'base_price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
        ]);

        $products->updatePrice($menuItem, (float) $data['base_price'], $request->user());

        return back()->with('status', "{$menuItem->menu_name} price updated.");
    }

    /**
     * Repointed at the ingredient behind this product (a 1:1 recipe — a
     * canned drink, in practice) since menu_items has no stock of its own
     * anymore. Reuses StockCountService so the change is audited the same
     * way any other stock correction is — there's no separate
     * transaction_type for this in the schema.
     */
    public function updateStock(Request $request, MenuItem $menuItem, StockCountService $stockCount): RedirectResponse
    {
        $data = $request->validate([
            'current_stock' => ['required', 'numeric', 'min:0'],
            'adjustment_reason' => ['required', 'string', 'max:255'],
        ]);

        $recipe = $menuItem->ingredients;

        if ($recipe->count() !== 1) {
            return back()->withErrors([
                'current_stock' => "{$menuItem->menu_name} has ".$recipe->count()." ingredients in its recipe — edit stock from the Inventory page for the specific ingredient instead.",
            ]);
        }

        $ingredient = $recipe->first();

        $stockCount->submit(
            [$ingredient->ingredient_id => (float) $data['current_stock']],
            [$ingredient->ingredient_id => "Via {$menuItem->menu_name} product page: {$data['adjustment_reason']}"],
            $request->user(),
        );

        return back()->with('status', "{$menuItem->menu_name} stock updated.");
    }

    public function toggleMenuItem(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $menuItem->update(['is_active' => ! $menuItem->is_active]);

        AuditLog::record($request->user()->user_id, $menuItem->is_active ? 'product.enabled' : 'product.disabled', ($menuItem->is_active ? 'Enabled ' : 'Disabled ')."{$menuItem->menu_name} on the POS");

        return back()->with('status', $menuItem->menu_name.($menuItem->is_active ? ' is back on the POS.' : ' was removed from the POS.'));
    }

    public function toggleTopping(Request $request, Topping $topping): RedirectResponse
    {
        $topping->update(['is_active' => ! $topping->is_active]);

        AuditLog::record($request->user()->user_id, $topping->is_active ? 'topping.enabled' : 'topping.disabled', ($topping->is_active ? 'Enabled ' : 'Disabled ')."the {$topping->topping_name} topping on the POS");

        return back()->with('status', $topping->topping_name.($topping->is_active ? ' topping is back on the POS.' : ' topping was removed from the POS.'));
    }
}
