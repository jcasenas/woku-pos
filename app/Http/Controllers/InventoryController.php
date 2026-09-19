<?php

namespace App\Http\Controllers;

use App\Http\Requests\IngredientRequest;
use App\Models\Ingredient;
use App\Models\Replenishment;
use App\Models\StockAdjustment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Admin-only ingredient management. Cashiers use RestockController instead.
 */
class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $category = in_array($request->query('category'), ['condiment', 'raw', 'disposable'], true)
            ? $request->query('category')
            : null;

        $showArchived = $request->boolean('archived');

        $ingredients = Ingredient::where('is_active', ! $showArchived)
            ->when($category, fn ($query) => $query->where('category', $category))
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return view('inventory.index', [
            'ingredients' => $ingredients,
            'category' => $category,
            'showArchived' => $showArchived,
            'replenishments' => Replenishment::with(['ingredient', 'staff'])->latest()->limit(10)->get(),
            'adjustments' => StockAdjustment::with(['ingredient', 'staff'])->latest()->limit(10)->get(),
        ]);
    }

    public function store(IngredientRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $ingredient = Ingredient::create($this->ingredientFields($data));

            // Opening stock is logged like any other manual quantity change,
            // so the audit trail starts at zero.
            if ((float) $ingredient->quantity_on_hand > 0) {
                StockAdjustment::create([
                    'ingredient_id' => $ingredient->id,
                    'staff_id' => auth()->id(),
                    'quantity_before' => 0,
                    'quantity_after' => $ingredient->quantity_on_hand,
                    'reason' => 'Opening stock',
                ]);
            }
        });

        return redirect()->route('inventory.index')->with('status', "{$data['name']} added.");
    }

    public function update(IngredientRequest $request, Ingredient $ingredient): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $ingredient, $data) {
            $locked = Ingredient::whereKey($ingredient->id)->lockForUpdate()->firstOrFail();
            $quantityBefore = (float) $locked->quantity_on_hand;

            $fields = $this->ingredientFields($data);

            // Only touch stock when the admin actually edited that field. Otherwise
            // a sale that happened while the modal was open would be overwritten
            // by the stale number the modal opened with.
            if (! $request->quantityWasEdited()) {
                unset($fields['quantity_on_hand']);
            }

            $locked->update($fields);

            if ($request->quantityWasEdited()) {
                StockAdjustment::create([
                    'ingredient_id' => $locked->id,
                    'staff_id' => auth()->id(),
                    'quantity_before' => $quantityBefore,
                    'quantity_after' => $locked->quantity_on_hand,
                    'reason' => $data['adjustment_reason'],
                ]);
            }
        });

        return redirect()->back()->with('status', "{$data['name']} updated.");
    }

    public function archive(Ingredient $ingredient): RedirectResponse
    {
        $ingredient->update(['is_active' => false]);

        return back()->with('status', "{$ingredient->name} archived.");
    }

    public function unarchive(Ingredient $ingredient): RedirectResponse
    {
        $ingredient->update(['is_active' => true]);

        return back()->with('status', "{$ingredient->name} restored.");
    }

    private function ingredientFields(array $data): array
    {
        return [
            'name' => $data['name'],
            'category' => $data['category'],
            'unit' => $data['unit'],
            'quantity_on_hand' => $data['quantity_on_hand'],
            'min_stock_threshold' => $data['min_stock_threshold'],
            'cost_per_unit' => $data['cost_per_unit'] ?? 0,
            // Expiration only applies to raw ingredients
            'expiration_date' => $data['category'] === 'raw' ? ($data['expiration_date'] ?? null) : null,
        ];
    }
}
