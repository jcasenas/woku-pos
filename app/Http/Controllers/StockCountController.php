<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockCountRequest;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Services\DisposalService;
use App\Services\StockCountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Stock Count module — two operations:
 *
 *   1. Physical count  (create/store) — blind observation, does NOT
 *      change stock. Both roles. Feeds the Stock Variance report.
 *
 *   2. Disposal        (dispose)      — records waste / spill / expiry
 *      as a real stock_out. DOES change stock. Both roles, no admin
 *      approval. Feeds the Disposed column in the Inventory Report.
 *
 * The count stays blind (no current_stock in the view). The disposal
 * form does load current_stock so the user can see what's available
 * to dispose.
 */
class StockCountController extends Controller
{
    public function create(): View
    {
        // Fetch all active ingredients in a SINGLE query to save network round-trips.
        $allIngredients = Ingredient::where('is_active', true)
            ->orderBy('category')
            ->orderBy('ingredient_name')
            ->get();

        // 1. For the count section (blind — no current_stock)
        $ingredients = $allIngredients->map(fn ($i) => $i->only([
            'ingredient_id', 'ingredient_name', 'category', 'unit', 'stock_unit'
        ]));

        // 2. For the disposal dropdown — includes current_stock so the user
        // can see what's on hand.
        $disposalCandidates = $allIngredients->map(fn ($i) => $i->only([
            'ingredient_id', 'ingredient_name', 'category', 'unit', 'stock_unit', 'current_stock'
        ]));

        return view('stock-count.create', [
            'ingredients' => $ingredients,
            'grouped' => $ingredients->groupBy('category'),
            'disposalCandidates' => $disposalCandidates,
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

        return redirect()->route('stock-count.create')->with('status', $message);
    }

    /**
     * Record a disposal. Cashiers and admins both allowed, no approval.
     *
     * On success, flashes a structured `disposal_receipt` payload (not
     * just a status string) so the view can render a full receipt card
     * with the ingredient, the delta, the new on-hand balance, the
     * reason, the time, and who recorded it.
     */
    public function dispose(Request $request, DisposalService $disposal): RedirectResponse
    {
        $data = $request->validate([
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,ingredient_id'],
            'quantity'      => ['required', 'numeric', 'min:0.01'],
            'reason'        => ['required', 'in:waste,spill,expired,other'],
            'notes'         => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $transaction = $disposal->dispose(
                (int) $data['ingredient_id'],
                (float) $data['quantity'],
                $data['reason'],
                $data['notes'] ?? null,
                $request->user(),
            );
        } catch (ValidationException $e) {
            return back()
                ->withInput()
                ->withErrors($e->errors())
                ->with('disposal_modal_open', true);
        }

        // Re-read the ingredient so `remaining` reflects the post-decrement
        // value. $transaction->ingredient was loaded before the decrement
        // inside DisposalService, so ->fresh() is required here.
        $ingredient = $transaction->ingredient->fresh();

        return redirect()
            ->route('stock-count.create')
            ->with('disposal_receipt', [
                'ingredient_name' => $ingredient->ingredient_name,
                'quantity'        => (float) $transaction->quantity,
                'unit'            => $transaction->unit,
                'reason_label'    => InventoryTransaction::STOCK_OUT_REASON_LABELS[$data['reason']] ?? $data['reason'],
                'remaining'       => (float) $ingredient->current_stock,
                'by'              => $request->user()->name,
                'at'              => now()->format('g:i A'),
            ]);
    }
}