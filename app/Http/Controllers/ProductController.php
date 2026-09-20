<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Topping;
use App\Services\StockAvailability;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin-only. Made-to-order products have no stock of their own: they are made
 * from ingredients, so this page shows how many can be made from current stock.
 * Canned drinks are bought ready-made and are counted in cans instead.
 * An admin can also switch a product off the POS (or back on).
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
                ->orderBy('name')
                ->get();

        $toppings = ($filter === null || $filter === 'toppings')
            ? Topping::with('toppingIngredients')->orderBy('name')->get()
            : collect();

        $stock = $availability->stockLevels();
        $menuRecipes = $availability->menuRecipes($menuItems);
        $toppingRecipes = $availability->toppingRecipes($toppings);

        return view('inventory.products', [
            'filter' => $filter,
            'menuItems' => $menuItems,
            'toppings' => $toppings,
            'menuCapacity' => $menuItems->mapWithKeys(
                fn ($item) => [$item->id => $availability->maxCups($menuRecipes[$item->id], $stock)]
            )->all(),
            'toppingCapacity' => $toppings->mapWithKeys(
                fn ($topping) => [$topping->id => $availability->maxCups($toppingRecipes[$topping->id], $stock)]
            )->all(),
            'ingredientNames' => Ingredient::pluck('name', 'id')->all(),
        ]);
    }

    public function toggleMenuItem(MenuItem $menuItem): RedirectResponse
    {
        $menuItem->is_active = ! $menuItem->is_active;
        $menuItem->save();

        return back()->with('status', $menuItem->name.($menuItem->is_active ? ' is back on the POS.' : ' was removed from the POS.'));
    }

    public function toggleTopping(Topping $topping): RedirectResponse
    {
        $topping->is_active = ! $topping->is_active;
        $topping->save();

        return back()->with('status', $topping->name.($topping->is_active ? ' topping is back on the POS.' : ' topping was removed from the POS.'));
    }

    /**
     * Edit a counted product's can count and low-stock threshold.
     */
    public function updateStock(Request $request, MenuItem $menuItem, StockService $stock): RedirectResponse
    {
        abort_unless($menuItem->isCounted(), 404);

        $edited = (int) $request->input('quantity_on_hand') !== (int) $request->input('original_quantity');

        $data = $request->validate([
            'quantity_on_hand' => ['required', 'integer', 'min:0', 'max:1000000'],
            'original_quantity' => ['required', 'integer', 'min:0'],
            'min_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reason' => [Rule::requiredIf($edited), 'nullable', 'string', 'max:255'],
        ], [
            'reason.required' => 'Give a reason for changing the stock count.',
        ]);

        $stock->updateProduct(
            $menuItem->id,
            (int) $data['quantity_on_hand'],
            (int) $data['original_quantity'],
            (int) $data['min_stock_threshold'],
            $data['reason'] ?? null,
            $request->user()->id,
        );

        return back()->with('status', "{$menuItem->name} stock updated.");
    }
}
