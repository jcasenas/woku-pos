<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRestockRequest;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Purchase entries: available to cashiers and admins. Canned drinks are
 * ingredients now, so this is a single list instead of an ingredient/product
 * split — every entry adds to stock and is logged in inventory_transactions.
 */
class RestockController extends Controller
{
    public function create(): View
    {
        $ingredients = Ingredient::where('is_active', true)
            ->orderBy('category')
            ->orderBy('ingredient_name')
            ->get();

        // Cashiers only see their own entries; admins see everyone's
        $ownOnly = auth()->user()->isCashier();

        $recent = InventoryTransaction::with(['ingredient', 'user', 'stockIn'])
            ->stockIns()
            ->when($ownOnly, fn ($query) => $query->where('user_id', auth()->id()))
            ->latest('transaction_id')
            ->limit(10)
            ->get()
            ->map(fn ($t) => (object) [
                'date' => $t->transaction_date,
                'name' => $t->ingredient->ingredient_name,
                'added' => $t->quantity,
                'unit' => $t->ingredient->unit,
                'cost' => $t->stockIn->cost,
                'by' => $t->user->name,
                'at' => $t->created_at,
            ]);

        return view('inventory.restock', [
            'ingredients' => $ingredients,
            'recent' => $recent,
        ]);
    }

    public function store(StoreRestockRequest $request, StockService $stock): RedirectResponse
    {
        $data = $request->validated();

        $message = $stock->stockIn($data['ingredient_id'], $data, auth()->id());

        return redirect()->route('inventory.restock')->with('status', $message);
    }
}
