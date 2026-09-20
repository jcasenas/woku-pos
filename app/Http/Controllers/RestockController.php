<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRestockRequest;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\ProductStockEntry;
use App\Models\Replenishment;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Purchase entries: available to cashiers and admins. Every entry adds to stock
 * and is logged (`replenishments` for ingredients, `product_stock_entries` for cans).
 */
class RestockController extends Controller
{
    public function create(): View
    {
        $ingredients = Ingredient::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        // Canned drinks are counted products; a disabled one can still be restocked
        $products = MenuItem::where('category', 'canned_drink')->orderBy('name')->get();

        // Cashiers only see their own entries; admins see everyone's
        $ownOnly = auth()->user()->isCashier();

        $ingredientEntries = Replenishment::with(['ingredient', 'staff'])
            ->when($ownOnly, fn ($query) => $query->where('staff_id', auth()->id()))
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn ($entry) => (object) [
                'date' => $entry->entry_date,
                'name' => $entry->ingredient->name,
                'added' => $entry->quantity_added,
                'unit' => $entry->ingredient->unit,
                'cost' => $entry->cost,
                'by' => $entry->staff->name,
                'at' => $entry->created_at,
            ]);

        $productEntries = ProductStockEntry::with(['menuItem', 'staff'])
            ->where('type', 'restock')
            ->when($ownOnly, fn ($query) => $query->where('staff_id', auth()->id()))
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn ($entry) => (object) [
                'date' => $entry->entry_date,
                'name' => $entry->menuItem->name,
                'added' => $entry->quantity_after - $entry->quantity_before,
                'unit' => 'can',
                'cost' => $entry->cost,
                'by' => $entry->staff->name,
                'at' => $entry->created_at,
            ]);

        return view('inventory.restock', [
            'ingredients' => $ingredients,
            'products' => $products,
            'recent' => $ingredientEntries->concat($productEntries)->sortByDesc('at')->take(10)->values(),
        ]);
    }

    public function store(StoreRestockRequest $request, StockService $stock): RedirectResponse
    {
        $data = $request->validated();
        [$kind, $id] = $request->stockItem();

        $message = $kind === 'ingredient'
            ? $stock->restockIngredient($id, $data, auth()->id())
            : $stock->restockProduct($id, $data, auth()->id());

        return redirect()->route('inventory.restock')->with('status', $message);
    }
}
