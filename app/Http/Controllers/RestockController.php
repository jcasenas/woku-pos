<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRestockRequest;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Services\RestockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Admin-only (see web.php — restock isn't in the cashier group).
 */
class RestockController extends Controller
{
    public function create(): View
    {
        $ingredients = Ingredient::where('is_active', true)
            ->orderBy('category')
            ->orderBy('ingredient_name')
            ->get();

        $recent = InventoryTransaction::with(['ingredient', 'user', 'stockIn'])
            ->stockIns()
            ->latest('transaction_id')
            ->limit(10)
            ->get();

        return view('inventory.restock', [
            'ingredients' => $ingredients,
            'recent' => $recent,
        ]);
    }

    public function store(StoreRestockRequest $request, RestockService $restock): RedirectResponse
    {
        $data = $request->validated();

        $message = $restock->stockIn($data['ingredient_id'], $data, $request->user());

        return redirect()->route('inventory.restock')->with('status', $message);
    }
}
