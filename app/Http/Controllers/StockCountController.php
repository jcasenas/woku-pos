<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockCountRequest;
use App\Models\Ingredient;
use App\Services\StockCountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Blind physical count. Both cashiers and admins may submit one, so the
 * view is deliberately the same for both — it never loads current_stock,
 * so nothing on the screen can tip the counter off to what the system
 * thinks is on the shelf.
 *
 * Observation only — the count records what was found but does NOT
 * change stock. Stock is only ever corrected through the Inventory
 * module (StockCountService::correct()).
 */
class StockCountController extends Controller
{
    public function create(): View
    {
        $ingredients = Ingredient::where('is_active', true)
            ->orderBy('category')
            ->orderBy('ingredient_name')
            ->get(['ingredient_id', 'ingredient_name', 'category', 'unit', 'stock_unit']);

        return view('stock-count.create', [
            'ingredients' => $ingredients,
            'grouped' => $ingredients->groupBy('category'),
        ]);
    }

    public function store(StoreStockCountRequest $request, StockCountService $stockCount): RedirectResponse
    {
        $data = $request->validated();

        $result = $stockCount->submit($data['counts'], $data['remarks'] ?? [], $request->user());

        $message = "Count submitted: {$result['counted']} ingredients counted";
        $message .= $result['variances'] > 0
            ? ", {$result['variances']} with a variance."
            : ', all matched.';

        // Stay in the Count Correction module after submitting, for both
        // roles, so the cashier or admin can keep counting the next section
        // without being bounced to POS or Inventory.
        return redirect()->route('stock-count.create')->with('status', $message);
    }
}