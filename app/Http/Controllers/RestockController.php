<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRestockRequest;
use App\Models\Ingredient;
use App\Models\Replenishment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Purchase entries: available to cashiers and admins. Every entry adds to
 * quantity_on_hand and writes one row to `replenishments`.
 */
class RestockController extends Controller
{
    public function create(): View
    {
        $ingredients = Ingredient::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        // Cashiers only see their own entries; admins see everyone's
        $recent = Replenishment::with(['ingredient', 'staff'])
            ->when(auth()->user()->isCashier(), fn ($query) => $query->where('staff_id', auth()->id()))
            ->latest()
            ->limit(10)
            ->get();

        return view('inventory.restock', [
            'ingredients' => $ingredients,
            'recent' => $recent,
        ]);
    }

    public function store(StoreRestockRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $ingredient = DB::transaction(function () use ($data) {
            $ingredient = Ingredient::whereKey($data['ingredient_id'])->lockForUpdate()->firstOrFail();

            Replenishment::create([
                'ingredient_id' => $ingredient->id,
                'staff_id' => auth()->id(),
                'quantity_added' => $data['quantity_added'],
                'cost' => $data['cost'] ?? 0,
                'entry_date' => $data['entry_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            $ingredient->increment('quantity_on_hand', $data['quantity_added']);

            if ($ingredient->category === 'raw' && ! empty($data['expiration_date'])) {
                $ingredient->update(['expiration_date' => $data['expiration_date']]);
            }

            return $ingredient;
        });

        return redirect()->route('inventory.restock')
            ->with('status', "Restock recorded: +{$data['quantity_added']} {$ingredient->unit} {$ingredient->name}.");
    }
}
