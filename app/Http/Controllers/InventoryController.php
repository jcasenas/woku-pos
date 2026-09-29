<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIngredientRequest;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Services\DashboardService;
use App\Services\StockCountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin-only. Ingredient CRUD — never touches cost_per_unit or
 * expiration_date, since neither exists anymore (see stock_ins.cost /
 * stock_ins.expiry_date for the per-batch equivalents).
 *
 * current_stock is not writable directly from update(): the schema only
 * has two ways to move stock — a stock_in (restock) or a stock_count —
 * so an admin correcting a number here goes through StockCountService's
 * correct() path, which records AND writes immediately (the admin is
 * explicitly overriding the system's number). Cashier shift-end counts
 * use submit() instead, which records but does not write.
 */
class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $category = in_array($request->query('category'), ['raw', 'condiments', 'disposables'], true)
            ? $request->query('category')
            : null;

        $showArchived = $request->boolean('archived');

        // Single "stock" query param drives both filters: ?stock=low or
        // ?stock=expiring. Only one can be active at a time.
        $stockFilter = in_array($request->query('stock'), ['low', 'expiring'], true)
            ? $request->query('stock')
            : null;
        $lowOnly = $stockFilter === 'low';
        $expiringOnly = $stockFilter === 'expiring';

        $ingredients = Ingredient::where('is_active', ! $showArchived)
            ->when($category, fn ($query) => $query->where('category', $category))
            ->when($lowOnly, fn ($query) => $query->whereColumn('current_stock', '<=', 'stock_threshold'))
            ->orderBy('category')
            ->orderBy('ingredient_name')
            ->get();

        // Expiry is computed per ingredient (it depends on the earliest
        // non-null stock_in.expiry_date, which is a derived value), so
        // the filter has to run in PHP rather than SQL.
        if ($expiringOnly) {
            $warningDays = DashboardService::EXPIRY_WARNING_DAYS;
            $ingredients = $ingredients
                ->filter(function ($i) use ($warningDays) {
                    if ($i->category !== 'raw') {
                        return false;
                    }
                    $days = $i->daysUntilExpiry();
                    return ! is_null($days) && $days <= $warningDays;
                })
                ->values();
        }

        $recentRestocks = InventoryTransaction::with(['ingredient', 'user', 'stockIn'])
            ->stockIns()
            ->latest('transaction_id')
            ->limit(10)
            ->get();

        $recentCounts = InventoryTransaction::with(['ingredient', 'user', 'stockCount'])
            ->stockCounts()
            ->latest('transaction_id')
            ->limit(10)
            ->get();

        $lowCans = $lowOnly
            ? Ingredient::where('is_active', true)
                ->where('ingredient_name', 'like', 'Canned %')
                ->whereColumn('current_stock', '<=', 'stock_threshold')
                ->orderBy('current_stock')
                ->get()
            : collect();

        return view('inventory.index', [
            'ingredients' => $ingredients,
            'category' => $category,
            'showArchived' => $showArchived,
            'lowOnly' => $lowOnly,
            'expiringOnly' => $expiringOnly,
            'stockParam' => $stockFilter,
            'recentRestocks' => $recentRestocks,
            'recentCounts' => $recentCounts,
            'lowCans' => $lowCans,
        ]);
    }

    public function store(StoreIngredientRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $ingredient = Ingredient::create([
            'ingredient_name' => $data['ingredient_name'],
            'category' => $data['category'],
            'unit' => $data['unit'],
            'stock_unit' => $data['stock_unit'] ?? null,
            'stock_unit_factor' => $data['stock_unit'] ? ($data['stock_unit_factor'] ?? 1) : 1,
            'stock_threshold' => $data['stock_threshold'],
            'current_stock' => $data['current_stock'],
        ]);

        AuditLog::record($request->user()->user_id, 'ingredient.created', "Added ingredient {$ingredient->ingredient_name}");

        return redirect()->route('inventory.index')->with('status', "{$ingredient->ingredient_name} added.");
    }

    public function update(StoreIngredientRequest $request, Ingredient $ingredient, StockCountService $stockCount): RedirectResponse
    {
        $data = $request->validated();

        $ingredient->update([
            'ingredient_name' => $data['ingredient_name'],
            'category' => $data['category'],
            'unit' => $data['unit'],
            'stock_unit' => $data['stock_unit'] ?? null,
            'stock_unit_factor' => $data['stock_unit'] ? ($data['stock_unit_factor'] ?? 1) : 1,
            'stock_threshold' => $data['stock_threshold'],
        ]);

        if ($request->quantityWasEdited()) {
            $stockCount->correct(
                [$ingredient->ingredient_id => (float) $data['current_stock']],
                [$ingredient->ingredient_id => $data['adjustment_reason']],
                $request->user(),
            );
        }

        AuditLog::record($request->user()->user_id, 'ingredient.updated', "Edited ingredient {$ingredient->ingredient_name}");

        return redirect()->back()->with('status', "{$ingredient->ingredient_name} updated.");
    }

    public function archive(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $ingredient->update(['is_active' => false]);

        AuditLog::record($request->user()->user_id, 'ingredient.archived', "Archived ingredient {$ingredient->ingredient_name}");

        return back()->with('status', "{$ingredient->ingredient_name} archived.");
    }

    public function unarchive(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $ingredient->update(['is_active' => true]);

        AuditLog::record($request->user()->user_id, 'ingredient.restored', "Restored ingredient {$ingredient->ingredient_name}");

        return back()->with('status', "{$ingredient->ingredient_name} restored.");
    }
}