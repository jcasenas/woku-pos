<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\StoreToppingRequest;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Topping;
use App\Services\ProductService;
use App\Services\StockAvailability;
use App\Services\StockCountService;
use App\Services\ToppingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin-only. Every product — canned drinks included — is made from a
 * recipe, so this page shows how many cups/cans can currently be made.
 * Stock itself lives entirely on `ingredients`.
 *
 * An archived ingredient anywhere in a recipe makes the product
 * unavailable. The "Can Make" count reads 0 and the row shows an
 * "Ingredient archived" badge so the admin knows why. The product is
 * still listed (unlike on the POS where it's hidden entirely) because
 * the admin needs to see it to fix the recipe or un-archive the
 * ingredient.
 *
 * Toppings are also managed here: create with "+ Add Topping", edit
 * name/type/price/recipe via the row's Edit button. Recipe ingredients
 * for a topping are restricted to active `raw` ingredients, since
 * toppings are always food.
 */
class ProductController extends Controller
{
    public function index(Request $request, StockAvailability $availability): View
    {
        $filter = in_array($request->query('category'), ['woku_fan', 'fruit_soda', 'canned_drink', 'toppings'], true)
            ? $request->query('category')
            : null;

        // Menu items and toppings are shown even when their recipe
        // references an archived ingredient — the admin needs to see them
        // in order to fix the situation. The unavailable flag travels
        // alongside the capacity so the blade can render a badge.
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

        $menuCapacity = $menuItems->mapWithKeys(
            fn ($item) => [$item->menu_item_id => $availability->maxCups($menuRecipes[$item->menu_item_id], $stock)]
        )->all();

        $toppingCapacity = $toppings->mapWithKeys(
            fn ($topping) => [$topping->topping_id => $availability->maxCups($toppingRecipes[$topping->topping_id], $stock)]
        )->all();

        return view('inventory.products', [
            'filter' => $filter,
            'menuItems' => $menuItems,
            'toppings' => $toppings,
            'menuCapacity' => $menuCapacity,
            'toppingCapacity' => $toppingCapacity,
            // Recipe line ingredients: any active non-disposable, used by
            // the Add Product modal for menu item recipes.
            'recipeIngredients' => Ingredient::where('is_active', true)
                ->where('category', '!=', 'disposables')
                ->orderBy('ingredient_name')
                ->get(['ingredient_id', 'ingredient_name', 'unit']),
            // Topping recipe line ingredients: active raw ingredients only.
            // A topping is food, so restricting to `raw` keeps the admin
            // from building one out of, say, Rice or packaging.
            'toppingIngredients' => Ingredient::where('is_active', true)
                ->where('category', 'raw')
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

    /**
     * Full product edit — name, category, price, has_toppings flag, and
     * recipe. Replaces the old single-field price-only edit.
     *
     * The category lock and canned-drink recipe constraint are enforced
     * by StoreProductRequest, so any invalid submit comes back with a
     * 422 and the form reopens with the admin's typed values intact.
     */
    public function updateProduct(
        StoreProductRequest $request,
        MenuItem $menuItem,
        ProductService $products,
    ): RedirectResponse {
        $products->update($menuItem, $request->validated(), $request->user());

        return back()->with('status', "{$menuItem->menu_name} updated.");
    }

    /**
     * @deprecated Use updateProduct() instead. Kept for safety in case an
     *             old form, bookmark, or cached page still posts to
     *             /inventory/products/{id}/price.
     */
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
     * canned drink, in practice). Uses StockCountService::correct() so the
     * change is recorded AND written immediately.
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

        $stockCount->correct(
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

    public function storeTopping(StoreToppingRequest $request, ToppingService $toppings): RedirectResponse
    {
        $topping = $toppings->create($request->validated(), $request->user());

        return redirect()->route('products.index', ['category' => 'toppings'])
            ->with('status', "{$topping->topping_name} topping was added.");
    }

    public function updateTopping(StoreToppingRequest $request, Topping $topping, ToppingService $toppings): RedirectResponse
    {
        $toppings->update($topping, $request->validated(), $request->user());

        return back()->with('status', "{$topping->topping_name} topping updated.");
    }
}