<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The shift-end stock count. Cashiers count every active ingredient blind —
 * this screen never shows them current_stock or any other cashier's count.
 * Submitting sets ingredients.current_stock to what they counted right away;
 * system_est_quantity is kept on the row purely for the admin to look back on.
 */
class StockCountController extends Controller
{
    public function create(): View
    {
        // Deliberately not eager-loading current_stock into the view data the
        // cashier can see — see IngredientResource/whatever the blade uses to
        // keep this blind. Only ingredient_id/ingredient_name/unit go to the view.
        $ingredients = Ingredient::where('is_active', true)
            ->orderBy('category')
            ->orderBy('ingredient_name')
            ->get(['ingredient_id', 'ingredient_name', 'category', 'unit']);

        return view('inventory.stock-count', [
            'ingredients' => $ingredients,
        ]);
    }

    /**
     * @param  Request  $request  expects counts => [ingredient_id => counted_quantity, ...], remarks => [ingredient_id => string, ...]
     */
    public function store(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'counts' => ['required', 'array', 'min:1'],
            'counts.*' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'array'],
            'remarks.*' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($data['counts'] as $ingredientId => $counted) {
            $stock->stockCount(
                (int) $ingredientId,
                (float) $counted,
                $data['remarks'][$ingredientId] ?? null,
                auth()->id(),
            );
        }

        return redirect()->route('inventory.index')->with('status', 'Stock count submitted.');
    }

    /**
     * Admin-only: today's counts vs the system estimate at the time, for review.
     */
    public function history(): View
    {
        $counts = InventoryTransaction::with(['ingredient', 'user', 'stockCount'])
            ->stockCounts()
            ->whereDate('transaction_date', today())
            ->latest('transaction_id')
            ->get();

        return view('inventory.stock-count-history', [
            'counts' => $counts,
        ]);
    }
}
