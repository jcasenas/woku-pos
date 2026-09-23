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
 */
class StockCountController extends Controller
{
    public function create(): View
    {
        $ingredients = Ingredient::where('is_active', true)
            ->orderBy('category')
            ->orderBy('ingredient_name')
            ->get(['ingredient_id', 'ingredient_name', 'category', 'unit']);

        return view('stock-count.create', [
            'ingredients' => $ingredients,
            'grouped' => $ingredients->groupBy('category'),
        ]);
    }

    public function store(StoreStockCountRequest $request, StockCountService $stockCount): RedirectResponse
    {
        $data = $request->validated();

        $result = $stockCount->submit($data['counts'], $data['remarks'] ?? [], $request->user());

        $message = "Stock count submitted: {$result['counted']} ingredients counted";
        $message .= $result['variances'] > 0
            ? ", {$result['variances']} with a variance."
            : ', all matched.';

        // Both roles can land here. Cashiers return to the POS; admins
        // return to Inventory.
        return $request->user()->isCashier()
            ? redirect()->route('pos.index')->with('status', $message)
            : redirect()->route('inventory.index')->with('status', $message);
    }
}