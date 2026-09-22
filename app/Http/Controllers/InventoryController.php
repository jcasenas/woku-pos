<?php

namespace App\Http\Controllers;

use App\Http\Requests\IngredientRequest;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Admin-only ingredient management. Canned drinks are ingredients now too, so
 * there's no separate "products" branch here anymore — everything with stock
 * goes through this one page.
 */
class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $category = in_array($request->query('category'), ['raw', 'condiments', 'disposables'], true)
            ? $request->query('category')
            : null;

        $showArchived = $request->boolean('archived');
        $lowOnly = $request->query('stock') === 'low';

        $ingredients = Ingredient::where('is_active', ! $showArchived)
            ->when($category, fn ($query) => $query->where('category', $category))
            // low = at or under the low-stock threshold (this includes anything out of stock)
            ->when($lowOnly, fn ($query) => $query->whereColumn('current_stock', '<=', 'stock_threshold'))
            ->orderBy('category')
            ->orderBy('ingredient_name')
            ->get();

        return view('inventory.index', [
            'ingredients' => $ingredients,
            'category' => $category,
            'showArchived' => $showArchived,
            'lowOnly' => $lowOnly,
            'stockIns' => InventoryTransaction::with(['ingredient', 'user', 'stockIn'])->stockIns()->latest('transaction_id')->limit(10)->get(),
            'stockCounts' => InventoryTransaction::with(['ingredient', 'user', 'stockCount'])->stockCounts()->latest('transaction_id')->limit(10)->get(),
        ]);
    }

    public function store(IngredientRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $ingredient = null;
        DB::transaction(function () use ($data, &$ingredient) {
            $ingredient = Ingredient::create($this->ingredientFields($data));

            // Opening stock is logged like any other manual quantity change,
            // so the audit trail starts at zero.
            if ((float) $ingredient->current_stock > 0) {
                app(StockService::class)->correctIngredient(
                    $ingredient->ingredient_id,
                    (float) $ingredient->current_stock,
                    'Opening stock',
                    auth()->id(),
                );
            }
        });

        AuditLog::record($request->user()->user_id, 'ingredient.created', "Added ingredient {$data['ingredient_name']}");

        return redirect()->route('inventory.index')->with('status', "{$data['ingredient_name']} added.");
    }

    public function update(IngredientRequest $request, Ingredient $ingredient, StockService $stock): RedirectResponse
    {
        $data = $request->validated();

        // Only touch stock when the admin actually edited that field. Otherwise
        // a sale that happened while the modal was open would be overwritten
        // by the stale number the modal opened with.
        $fields = $this->ingredientFields($data);
        if (! $request->quantityWasEdited()) {
            unset($fields['current_stock']);
        }

        $ingredient->update($fields);

        if ($request->quantityWasEdited()) {
            $stock->correctIngredient(
                $ingredient->ingredient_id,
                (float) $data['current_stock'],
                $data['adjustment_reason'],
                auth()->id(),
            );
        }

        AuditLog::record($request->user()->user_id, 'ingredient.updated', "Edited ingredient {$data['ingredient_name']}");

        return redirect()->back()->with('status', "{$data['ingredient_name']} updated.");
    }

    public function archive(Ingredient $ingredient): RedirectResponse
    {
        $ingredient->update(['is_active' => false]);

        AuditLog::record(auth()->id(), 'ingredient.archived', "Archived ingredient {$ingredient->ingredient_name}");

        return back()->with('status', "{$ingredient->ingredient_name} archived.");
    }

    public function unarchive(Ingredient $ingredient): RedirectResponse
    {
        $ingredient->update(['is_active' => true]);

        AuditLog::record(auth()->id(), 'ingredient.restored', "Restored ingredient {$ingredient->ingredient_name}");

        return back()->with('status', "{$ingredient->ingredient_name} restored.");
    }

    private function ingredientFields(array $data): array
    {
        return [
            'ingredient_name' => $data['ingredient_name'],
            'category' => $data['category'],
            'unit' => $data['unit'],
            'current_stock' => $data['current_stock'],
            'stock_threshold' => $data['stock_threshold'],
        ];
    }
}
