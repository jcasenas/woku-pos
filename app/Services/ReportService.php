<?php

namespace App\Services;

use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds report data as plain arrays. The same array is rendered on screen
 * (reports/_report.blade.php), in the PDF (reports/pdf.blade.php) and in
 * the Excel file (ReportXlsx), so a report is defined in exactly one place.
 *
 * Shape of a report:
 *   title, subtitle,
 *   summary => [[label, value, type], ...]
 *   tables  => [['title', 'columns' => [[label, type], ...], 'rows' => [[...], ...], 'footer' => [...]|null], ...]
 *
 * Column/summary types:
 *   text       — plain string, left-aligned
 *   menu       — structured ['name' => ..., 'toppings' => [...]], rendered
 *                by each template with the base name prominent and the
 *                topping detail smaller. formatValue() returns the plain
 *                "Name (with X and Y)" form for any code path that can't
 *                render the two-tier version.
 *   int        — whole number, right-aligned
 *   money      — peso amount, right-aligned
 *   qty        — decimal quantity, right-aligned
 */
class ReportService
{
    /** Labels for the `reports.report_type` audit column */
    public const TYPE_LABELS = [
        'shift_report'   => 'End-of-Shift',
        'sales_weekly'   => 'Weekly Sales',
        'sales_monthly'  => 'Monthly Sales',
        'best_seller'    => 'Best Sellers',
        'stock_variance' => 'Stock Variance',
        'inventory'      => 'Inventory',
    ];

    private const MENU_CATEGORIES = [
        'woku_fan' => 'Woku Fans',
        'fruit_soda' => 'Fruit Soda',
        'canned_drink' => 'Drinks',
    ];

    private const INGREDIENT_CATEGORIES = [
        'raw' => 'Raw',
        'condiments' => 'Condiments',
        'beverages' => 'Beverages',
        'disposables' => 'Disposables',
    ];

    private const PAYMENT_METHODS = ['cash' => 'Cash', 'gcash' => 'GCash'];

    private const DISCOUNTS = ['senior' => 'Senior Citizen', 'pwd' => 'PWD'];

    /**
     * @param  array{report: string, period: string, date: Carbon, cashier_id: ?int}  $filters
     */
    public function make(array $filters): array
    {
        [$from, $to] = $this->range($filters['report'], $filters['period'], $filters['date']);

        return match ($filters['report']) {
            'best_sellers'   => $this->bestSellers($from, $to, $filters['period']),
            'inventory'      => $this->inventory($from, $to, $filters['period']),
            'stock_variance' => $this->stockVariance($from, $to, $filters['period']),
            'shift'          => $this->shift($filters['date'], $filters['cashier_id']),
            default          => $this->sales($from, $to, $filters['period']),
        };
    }

    /** The value stored in reports.report_type for the audit log. */
    public function logType(array $filters): string
    {
        return match ($filters['report']) {
            'best_sellers'   => 'best_seller',
            'inventory'      => 'inventory',
            'stock_variance' => 'stock_variance',
            'shift'          => 'shift_report',
            default          => $filters['period'] === 'month' ? 'sales_monthly' : 'sales_weekly',
        };
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function range(string $report, string $period, Carbon $date): array
    {
        if ($report === 'shift') {
            return [$date->copy()->startOfDay(), $date->copy()->endOfDay()];
        }

        // Weeks run Monday to Sunday
        return $period === 'month'
            ? [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()]
            : [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()];
    }

    /**
     * Formats a scalar cell for display. Menu cells are arrays — the
     * templates render those directly with their two-tier styling, but
     * this method still returns a plain-string form so any code path
     * that doesn't know about the menu type (XLSX fallbacks, sorting,
     * exports that only care about text) has something sensible.
     */
    public static function formatValue(mixed $value, string $type): string
    {
        if ($type === 'menu') {
            $name = is_array($value) ? ($value['name'] ?? '') : (string) $value;
            $toppings = is_array($value) ? ($value['toppings'] ?? []) : [];

            if (empty($toppings)) {
                return $name;
            }

            $list = count($toppings) === 1
                ? $toppings[0]
                : implode(', ', array_slice($toppings, 0, -1)).' and '.end($toppings);

            return $name.' (with '.$list.')';
        }

        return match ($type) {
            'money' => '₱'.number_format((float) $value, 2),
            'int' => number_format((float) $value),
            'qty' => rtrim(rtrim(number_format((float) $value, 2), '0'), '.'),
            default => (string) $value,
        };
    }

    // ------------------------------------------------------------------
    // Sales (weekly / monthly)
    // ------------------------------------------------------------------

    public function sales(Carbon $from, Carbon $to, string $period): array
    {
        $orders = Order::with('items')->completed()->whereBetween('created_at', [$from, $to])->get();
        $voided = Order::voided()->whereBetween('created_at', [$from, $to])->count();

        return $this->buildSales($orders, $from, $to, $period, $voided);
    }

    public function buildSales(Collection $orders, Carbon $from, Carbon $to, string $period, int $voided): array
    {
        $items = fn (Collection $group): int => (int) $group->sum(fn ($order) => $order->items->sum('quantity'));

        $gross = (float) $orders->sum('subtotal');
        $discounts = (float) $orders->sum('discount_amount');
        $net = (float) $orders->sum('total');

        $byDay = $orders->groupBy(fn ($order) => $order->created_at->toDateString());
        $daily = [];
        for ($day = $from->copy()->startOfDay(); $day->lte($to); $day->addDay()) {
            $group = $byDay->get($day->toDateString(), collect());
            $daily[] = [
                $day->format('D, M j'),
                $group->count(),
                $items($group),
                (float) $group->sum('subtotal'),
                (float) $group->sum('discount_amount'),
                (float) $group->sum('total'),
            ];
        }

        $payments = [];
        foreach (self::PAYMENT_METHODS as $key => $label) {
            $group = $orders->where('payment_method', $key);
            $payments[] = [$label, $group->count(), (float) $group->sum('total')];
        }

        $discountRows = [];
        foreach (self::DISCOUNTS as $key => $label) {
            $group = $orders->where('discount_type', $key);
            $discountRows[] = [$label, $group->count(), (float) $group->sum('discount_amount')];
        }

        return [
            'title' => 'Sales Report',
            'subtitle' => ($period === 'month' ? 'Monthly' : 'Weekly').' · '.$this->rangeLabel($from, $to),
            'summary' => [
                ['Net Sales', $net, 'money'],
                ['Orders', $orders->count(), 'int'],
                ['Items Sold', $items($orders), 'int'],
                ['Discounts', $discounts, 'money'],
            ],
            'tables' => [
                [
                    'title' => 'Daily Sales',
                    'columns' => [['Date', 'text'], ['Orders', 'int'], ['Items', 'int'], ['Gross Sales', 'money'], ['Discounts', 'money'], ['Net Sales', 'money']],
                    'rows' => $daily,
                    'footer' => ['Total', $orders->count(), $items($orders), $gross, $discounts, $net],
                ],
                [
                    'title' => 'Payment Methods',
                    'columns' => [['Method', 'text'], ['Orders', 'int'], ['Net Sales', 'money']],
                    'rows' => $payments,
                    'footer' => null,
                ],
                [
                    'title' => 'Senior / PWD Discounts',
                    'columns' => [['Type', 'text'], ['Orders', 'int'], ['Discount Given', 'money']],
                    'rows' => $discountRows,
                    'footer' => null,
                ],
            ],
        ];
    }

    // ------------------------------------------------------------------
    // Best sellers
    // ------------------------------------------------------------------

    public function bestSellers(Carbon $from, Carbon $to, string $period): array
    {
        $orders = Order::with('items.menuItem', 'items.toppings')->completed()->whereBetween('created_at', [$from, $to])->get();

        return $this->buildBestSellers($orders, $from, $to, $period);
    }

    public function buildBestSellers(Collection $orders, Carbon $from, Carbon $to, string $period): array
    {
        $lines = $orders->flatMap(fn ($order) => $order->items);

        $rows = $lines->groupBy(function ($line) {
            $menuItem = $line->menuItem;

            if (! $menuItem?->has_toppings) {
                return 'item:'.$line->menu_item_id;
            }

            $toppingIds = $line->toppings->pluck('topping_id')->sort()->values()->all();

            return 'item:'.$line->menu_item_id.'|toppings:'.implode(',', $toppingIds);
        })
        ->map(function ($group) {
            $first = $group->first();
            $menuItem = $first->menuItem;

            $quantity = (int) $group->sum('quantity');
            $revenue = (float) $group->sum('line_total');

            $toppings = $first->toppings
                ->pluck('topping_name')
                ->sort()
                ->values()
                ->all();

            return [
                'menu' => [
                    'name' => $menuItem->menu_name,
                    'toppings' => $toppings,
                ],
                'name' => $menuItem->menu_name.($toppings ? ' + '.implode(' + ', $toppings) : ''),
                'category' => $menuItem->category,
                'quantity' => $quantity,
                'revenue' => $revenue,
                'unit_price' => $quantity > 0 ? round($revenue / $quantity, 2) : 0.0,
            ];
        })
        ->sortBy([['quantity', 'desc'], ['name', 'asc']])
        ->values();

        $itemRows = $rows
            ->map(fn ($item, $index) => [
                $index + 1,
                $item['menu'],
                self::MENU_CATEGORIES[$item['category']] ?? $item['category'],
                $item['unit_price'],
                $item['quantity'],
                $item['revenue'],
            ])
            ->all();

        $toppingRows = $lines->flatMap(fn ($line) => $line->toppings->map(fn ($topping) => ['name' => $topping->topping_name, 'quantity' => $line->quantity]))
            ->groupBy('name')
            ->map(fn ($group) => [$group->first()['name'], (int) $group->sum('quantity')])
            ->sortByDesc(fn ($row) => $row[1])
            ->values()
            ->all();

        $categoryRows = [];
        foreach (self::MENU_CATEGORIES as $key => $label) {
            $group = $rows->where('category', $key);
            $categoryRows[] = [$label, (int) $group->sum('quantity'), (float) $group->sum('revenue')];
        }

        return [
            'title' => 'Best Sellers',
            'subtitle' => ($period === 'month' ? 'Monthly' : 'Weekly').' · '.$this->rangeLabel($from, $to),
            'summary' => [
                ['Items Sold', (int) $rows->sum('quantity'), 'int'],
                ['Menu Items Sold', $rows->count(), 'int'],
                ['Top Seller', $rows->first()['name'] ?? 'None', 'text'],
            ],
            'tables' => [
                [
                    'title' => 'Menu Items Ranked',
                    'columns' => [
                        ['#', 'int'],
                        ['Item', 'menu'],
                        ['Category', 'text'],
                        ['Unit Price', 'money'],
                        ['Items Sold', 'int'],
                        ['Revenue', 'money'],
                    ],
                    'rows' => $itemRows,
                    'footer' => null,
                ],
                [
                    'title' => 'Toppings Chosen',
                    'columns' => [['Topping', 'text'], ['Items', 'int']],
                    'rows' => $toppingRows,
                    'footer' => null,
                ],
                [
                    'title' => 'By Category',
                    'columns' => [['Category', 'text'], ['Items Sold', 'int'], ['Revenue', 'money']],
                    'rows' => $categoryRows,
                    'footer' => null,
                ],
            ],
        ];
    }

    // ------------------------------------------------------------------
    // Stock variance — cashier counts vs system estimates
    // ------------------------------------------------------------------

    public function stockVariance(Carbon $from, Carbon $to, string $period): array
    {
        $counts = InventoryTransaction::with('ingredient', 'user', 'stockCount')
            ->stockCounts()
            ->whereBetween('created_at', [$from, $to])
            ->get();

        return $this->buildStockVariance($counts, $from, $to, $period);
    }

    public function buildStockVariance(Collection $counts, Carbon $from, Carbon $to, string $period): array
    {
        $withMeta = $counts->map(function ($t) {
            $system = (float) $t->stockCount->system_est_quantity;
            $counted = (float) $t->stockCount->counted_quantity;
            $variance = abs((float) $t->stockCount->variance);

            $percent = $system > 0
                ? round(($variance / $system) * 100, 1)
                : null;

            return [
                'transaction' => $t,
                'ingredient' => $t->ingredient,
                'when' => $t->created_at,
                'by' => $t->user?->name ?? '—',
                'unit' => $t->unit,
                'system' => $system,
                'counted' => $counted,
                'variance' => $variance,
                'percent' => $percent,
                'remarks' => $t->stockCount->remarks,
            ];
        });

        $sorted = $withMeta->sortByDesc(fn ($row) => $row['variance'])->values();

        $withVariance = $withMeta->filter(fn ($row) => $row['variance'] != 0);

        $ingredientsWithVariance = $withVariance->pluck('ingredient.ingredient_name')->unique()->count();

        $totalAbsVariance = (float) $withVariance->sum(fn ($row) => $row['variance']);

        $countRows = $sorted->map(fn ($row) => [
            $row['when']->format('M j, g:i A'),
            $row['ingredient']->ingredient_name,
            $row['by'],
            $row['system'],
            $row['counted'],
            $row['variance'],
            $row['percent'] === null ? '—' : $row['percent'].'%',
            $row['remarks'] ?? '',
        ])->all();

        $perIngredient = $withMeta->groupBy('ingredient.ingredient_name')
            ->map(fn ($group) => [
                'name' => $group->first()['ingredient']->ingredient_name,
                'unit' => $group->first()['unit'],
                'counts' => $group->count(),
                'with_variance' => $group->filter(fn ($r) => $r['variance'] != 0)->count(),
                'total_abs_variance' => (float) $group->sum(fn ($r) => $r['variance']),
            ])
            ->sortByDesc('total_abs_variance')
            ->values();

        $ingredientRows = $perIngredient->map(fn ($r) => [
            $r['name'],
            $r['counts'],
            $r['with_variance'],
            $r['total_abs_variance'],
            $r['unit'],
        ])->all();

        return [
            'title' => 'Stock Variance',
            'subtitle' => ($period === 'month' ? 'Monthly' : 'Weekly').' · '.$this->rangeLabel($from, $to),
            'summary' => [
                ['Total Counts', $withMeta->count(), 'int'],
                ['Counts With Variance', $withVariance->count(), 'int'],
                ['Ingredients Affected', $ingredientsWithVariance, 'int'],
                ['Total Absolute Variance', $totalAbsVariance, 'qty'],
            ],
            'tables' => [
                [
                    'title' => 'Counts by Ingredient',
                    'columns' => [
                        ['Ingredient', 'text'],
                        ['Counts', 'int'],
                        ['With Variance', 'int'],
                        ['Abs Variance', 'qty'],
                        ['Unit', 'text'],
                    ],
                    'rows' => $ingredientRows,
                    'footer' => null,
                ],
                [
                    'title' => 'Every Count (largest variance first)',
                    'columns' => [
                        ['When', 'text'],
                        ['Ingredient', 'text'],
                        ['By', 'text'],
                        ['System Est.', 'qty'],
                        ['Counted', 'qty'],
                        ['Variance', 'qty'],
                        ['%', 'text'],
                        ['Remark', 'text'],
                    ],
                    'rows' => $countRows,
                    'footer' => null,
                ],
            ],
        ];
    }

    // ------------------------------------------------------------------
    // Inventory — per-day movement + consolidated cost
    // ------------------------------------------------------------------

    /**
     * The Inventory report shows, for every day in the range, one table
     * with all categories running through it: a heading row splits Raw
     * from Condiments from Beverages from Disposables, and the data rows
     * follow underneath each heading. It ends with the weekly
     * consolidated cost tables (formerly the Inventory Cost report).
     *
     * Beginning Balance for day D is derived from the ledger:
     *
     *   Beginning(D) = current_stock
     *                − (sum of stock_in rows from D..today)
     *                + (sum of stock_out rows from D..today)
     *
     * Voided orders' stock_out rows are excluded from both the movement
     * tables and the derivation, because the sale didn't actually happen.
     * The stock_in reversal rows that voids write for canned drinks ARE
     * counted, because the can did go back on the shelf.
     */
    public function inventory(Carbon $from, Carbon $to, string $period): array
    {
        $fromDate = $from->copy()->startOfDay();
        $toDate = $to->copy()->endOfDay();

        // Rows in the range, ordered oldest first so tables stack in order.
        $movements = InventoryTransaction::with('ingredient')
            ->whereIn('transaction_type', ['stock_in', 'stock_out'])
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->orderBy('created_at')
            ->get();

        // Reversal stock_in rows from voids have no child stock_ins row.
        // Purchase rows always do. Split them so cost tables only see
        // purchases, and movement tables see everything.
        $purchaseRows = $movements->filter(fn ($t) => $t->transaction_type === 'stock_in' && $t->stockIn()->exists());

        // Exclude stock_out rows that belong to voided orders — the sale
        // didn't actually happen, so the consumption isn't real.
        $voidedOrderIds = Order::voided()->pluck('order_id')->all();
        $movementRows = $movements->filter(function ($t) use ($voidedOrderIds) {
            if ($t->transaction_type === 'stock_out' && in_array($t->order_id, $voidedOrderIds, true)) {
                return false;
            }
            return true;
        });

        // Ingredients involved in the range.
        $ingredientIds = $movementRows->pluck('ingredient_id')->unique()->values();

        // Beginning Balance reconstruction. For each ingredient in the
        // set, walk the ledger from D..today and subtract.
        $currentStock = \App\Models\Ingredient::whereIn('ingredient_id', $ingredientIds)
            ->pluck('current_stock', 'ingredient_id');

        $futureIns = InventoryTransaction::stockIns()
            ->whereIn('ingredient_id', $ingredientIds)
            ->where('created_at', '>=', $fromDate)
            ->selectRaw('ingredient_id, SUM(quantity) as total')
            ->groupBy('ingredient_id')
            ->pluck('total', 'ingredient_id');

        $futureOuts = InventoryTransaction::stockOuts()
            ->whereIn('ingredient_id', $ingredientIds)
            ->where('created_at', '>=', $fromDate)
            ->when(! empty($voidedOrderIds), function ($q) use ($voidedOrderIds) {
                // Ignore stock_out rows for voided orders, same rule as above.
                $q->where(function ($inner) use ($voidedOrderIds) {
                    $inner->whereNull('order_id')
                          ->orWhereNotIn('order_id', $voidedOrderIds);
                });
            })
            ->selectRaw('ingredient_id, SUM(quantity) as total')
            ->groupBy('ingredient_id')
            ->pluck('total', 'ingredient_id');

        $beginningByIngredient = [];
        foreach ($ingredientIds as $id) {
            $current = (float) ($currentStock[$id] ?? 0);
            $ins = (float) ($futureIns[$id] ?? 0);
            $outs = (float) ($futureOuts[$id] ?? 0);
            $beginningByIngredient[$id] = round($current - $ins + $outs, 2);
        }

        // ------------------------------------------------------------------
        // Build one table per day. Each day's table has category heading
        // rows running through it, so a reader scrolls the whole day in
        // one pass rather than jumping between cards.
        //
        // A heading row starts with the sentinel prefix '__heading__'. The
        // renderers treat it as a full-width row that spans every column,
        // so the category name sits alone on the row with no stray empty
        // cells beside it.
        // ------------------------------------------------------------------
        $tables = [];

        for ($day = $fromDate->copy(); $day->lte($toDate); $day->addDay()) {
            $dayStart = $day->copy()->startOfDay();
            $dayEnd = $day->copy()->endOfDay();

            $daysRows = $movementRows->filter(function ($t) use ($dayStart, $dayEnd) {
                return $t->created_at->between($dayStart, $dayEnd);
            });

            // Group the day's rows by ingredient category.
            $byCategory = $daysRows->groupBy(fn ($t) => $t->ingredient->category);

            $tableRows = [];
            $hasAnyRows = false;

            foreach (self::INGREDIENT_CATEGORIES as $categoryKey => $categoryLabel) {
                $categoryRows = $byCategory->get($categoryKey, collect());

                if ($categoryRows->isEmpty()) {
                    continue;
                }

                // Aggregate the category's rows into per-ingredient totals.
                $perIngredient = [];
                foreach ($categoryRows as $row) {
                    $id = $row->ingredient_id;
                    if (! isset($perIngredient[$id])) {
                        $perIngredient[$id] = [
                            'name' => $row->ingredient->ingredient_name,
                            'unit' => $row->ingredient->unit,
                            'in' => 0.0,
                            'out' => 0.0,
                        ];
                    }

                    if ($row->transaction_type === 'stock_in') {
                        $perIngredient[$id]['in'] += (float) $row->quantity;
                    } else {
                        $perIngredient[$id]['out'] += (float) $row->quantity;
                    }
                }

                // Sort ingredients alphabetically within the category so
                // the layout is stable across days.
                uasort($perIngredient, fn ($a, $b) => strcmp($a['name'], $b['name']));

                // Heading row for this category. The sentinel prefix tells
                // the renderers to draw a full-width banner instead of a
                // data row. The remaining cells are empty strings so the
                // column count still matches the table's columns.
                $tableRows[] = [
                    '__heading__'.$categoryLabel,
                    '',
                    '',
                    '',
                    '',
                ];

                foreach ($perIngredient as $id => $data) {
                    // Beginning on this day = range beginning + movements
                    // strictly before this day.
                    $beginning = $beginningByIngredient[$id] ?? 0.0;

                    $priorMovements = $movementRows->filter(function ($t) use ($id, $dayStart) {
                        return $t->ingredient_id === $id && $t->created_at->lt($dayStart);
                    });

                    $priorIn = (float) $priorMovements->where('transaction_type', 'stock_in')->sum('quantity');
                    $priorOut = (float) $priorMovements->where('transaction_type', 'stock_out')->sum('quantity');

                    $dayBeginning = round($beginning + $priorIn - $priorOut, 2);
                    $remaining = round($dayBeginning + $data['in'] - $data['out'], 2);

                    $tableRows[] = [
                        $data['name'].' ('.$data['unit'].')',
                        $dayBeginning,
                        $data['in'],
                        $data['out'],
                        $remaining,
                    ];
                }

                $hasAnyRows = true;
            }

            // Skip a day entirely if nothing moved.
            if (! $hasAnyRows) {
                continue;
            }

            $tables[] = [
                'title' => $day->format('l, M j, Y'),
                'columns' => [
                    ['Item', 'text'],
                    ['Beginning', 'qty'],
                    ['Stock In', 'qty'],
                    ['Stock Out', 'qty'],
                    ['Remaining', 'qty'],
                ],
                'rows' => $tableRows,
                'footer' => null,
            ];
        }

        // Consolidated weekly cost section — same shape as the old
        // Inventory Cost report, appended as the final tables.
        $costTables = $this->buildInventoryCostTables($purchaseRows, $from, $to);

        return [
            'title' => 'Inventory Report',
            'subtitle' => ($period === 'month' ? 'Monthly' : 'Weekly').' · '.$this->rangeLabel($from, $to),
            'summary' => array_merge(
                [
                    ['Total Purchases', (float) $purchaseRows->sum(fn ($t) => (float) ($t->stockIn->cost ?? 0)), 'money'],
                ],
                $this->summarizeByUnit($movementRows, 'stock_in', 'Stock In'),
                $this->summarizeByUnit($movementRows, 'stock_out', 'Stock Out'),
            ),
            'tables' => array_merge($tables, $costTables),
        ];
    }

    /**
     * Builds just the cost tables (Purchases by Category and Purchases
     * by Item) from a set of stock_in rows that have a child stock_ins
     * row. Returns the same table array shape the report renderer
     * expects.
     */
    private function buildInventoryCostTables(Collection $purchaseRows, Carbon $from, Carbon $to): array
    {
        $purchases = $purchaseRows->map(fn ($t) => [
            'key' => $t->ingredient_id,
            'name' => $t->ingredient->ingredient_name,
            'category' => self::INGREDIENT_CATEGORIES[$t->ingredient->category] ?? $t->ingredient->category,
            'unit' => $t->unit,
            'qty' => (float) $t->quantity,
            'cost' => (float) ($t->stockIn->cost ?? 0),
        ]);

        $total = (float) $purchases->sum('cost');

        $categoryRows = [];
        foreach (self::INGREDIENT_CATEGORIES as $label) {
            $group = $purchases->where('category', $label);
            if ($group->isEmpty()) {
                continue;
            }
            $categoryRows[] = [$label, $group->count(), (float) $group->sum('cost')];
        }

        $itemRows = $purchases->groupBy('key')
            ->map(fn ($group) => [
                'name' => $group->first()['name'],
                'category' => $group->first()['category'],
                'unit' => $group->first()['unit'],
                'qty' => (float) $group->sum('qty'),
                'cost' => (float) $group->sum('cost'),
            ])
            ->sortBy([['cost', 'desc'], ['name', 'asc']])
            ->map(fn ($row) => [$row['name'], $row['category'], $row['unit'], $row['qty'], $row['cost']])
            ->values()
            ->all();

        $tables = [];

        if (! empty($categoryRows)) {
            $tables[] = [
                'title' => 'Purchases by Category (Weekly Total)',
                'columns' => [['Category', 'text'], ['Entries', 'int'], ['Total Cost', 'money']],
                'rows' => $categoryRows,
                'footer' => ['Total', $purchases->count(), $total],
            ];
        }

        if (! empty($itemRows)) {
            $tables[] = [
                'title' => 'Purchases by Item (Weekly Total)',
                'columns' => [['Item', 'text'], ['Category', 'text'], ['Unit', 'text'], ['Qty Added', 'qty'], ['Total Cost', 'money']],
                'rows' => $itemRows,
                'footer' => null,
            ];
        }

        return $tables;
    }

    /**
     * Produces one summary tile per unit present in a set of movement
     * rows. A week's restocks might include 500 g of black pepper, 20 pc
     * of ham, and 1000 ml of cooking oil — summing those into one number
     * would be meaningless, so each unit gets its own tile.
     *
     * Tiles are sorted alphabetically by unit so the layout is stable
     * across periods. Units with zero quantity are omitted entirely.
     *
     * @param  Collection  $movements  InventoryTransaction rows already filtered to the range
     * @param  string      $type       'stock_in' or 'stock_out'
     * @param  string      $label      Prefix for the tile label — "Stock In" or "Stock Out"
     * @return array<int, array{0: string, 1: float, 2: string}>
     */
    private function summarizeByUnit(Collection $movements, string $type, string $label): array
    {
        $byUnit = $movements
            ->where('transaction_type', $type)
            ->groupBy('unit')
            ->map(fn ($group) => (float) $group->sum('quantity'))
            ->filter(fn ($qty) => $qty != 0.0)
            ->sortKeys();

        $tiles = [];
        foreach ($byUnit as $unit => $qty) {
            $tiles[] = [$label.' ('.strtoupper($unit).')', $qty, 'qty'];
        }

        return $tiles;
    }

    // ------------------------------------------------------------------
    // End-of-shift
    // ------------------------------------------------------------------

    public function shift(Carbon $date, ?int $cashierId): array
    {
        $from = $date->copy()->startOfDay();
        $to = $date->copy()->endOfDay();

        $orders = Order::with('items.menuItem', 'items.toppings', 'cashier')
            ->completed()
            ->whereBetween('created_at', [$from, $to])
            ->when($cashierId, fn ($query) => $query->where('cashier_id', $cashierId))
            ->orderBy('created_at')
            ->get();

        $voided = Order::voided()
            ->whereBetween('created_at', [$from, $to])
            ->when($cashierId, fn ($query) => $query->where('cashier_id', $cashierId))
            ->count();

        $cashierName = $cashierId ? (User::find($cashierId)?->name ?? 'Unknown') : 'All cashiers';

        return $this->buildShift($orders, $date, $cashierName, $voided);
    }

    public function buildShift(Collection $orders, Carbon $date, string $cashierName, int $voided): array
    {
        $items = fn (Collection $group): int => (int) $group->sum(fn ($order) => $order->items->sum('quantity'));

        $orderRows = $orders->map(fn ($order) => [
            $order->order_number,
            $order->created_at->format('g:i A'),
            (int) $order->items->sum('quantity'),
            self::PAYMENT_METHODS[$order->payment_method] ?? $order->payment_method,
            self::DISCOUNTS[$order->discount_type] ?? '—',
            (float) $order->total,
        ])->values()->all();

        $allItems = $orders->flatMap(fn ($order) => $order->items);

        $grouped = $allItems->groupBy(function ($item) {
            $toppingIds = $item->toppings->pluck('topping_id')->sort()->values()->all();
            return $item->menu_item_id . '|' . implode(',', $toppingIds);
        });

        $itemRows = $grouped->map(function ($group) {
            $first = $group->first();
            $menuName = $first->menuItem->menu_name ?? '—';

            $toppingNames = $first->toppings
                ->pluck('topping_name')
                ->sort()
                ->values()
                ->all();

            $label = $menuName;
            if (! empty($toppingNames)) {
                $label .= ' + ' . implode(' + ', $toppingNames);
            }

            return [
                'name' => $label,
                'quantity' => (int) $group->sum('quantity'),
                'revenue' => (float) $group->sum('line_total'),
            ];
        })
        ->sortBy([['quantity', 'desc'], ['name', 'asc']])
        ->map(fn ($row) => [$row['name'], $row['quantity'], $row['revenue']])
        ->values()
        ->all();

        $net = (float) $orders->sum('total');

        return [
            'title' => 'End-of-Shift Report',
            'subtitle' => $date->format('l, F j, Y').' · '.$cashierName,
            'summary' => [
                ['Orders', $orders->count(), 'int'],
                ['Items Sold', $items($orders), 'int'],
                ['Gross Sales', (float) $orders->sum('subtotal'), 'money'],
                ['Discounts', (float) $orders->sum('discount_amount'), 'money'],
                ['Net Sales', $net, 'money'],
                ['Cash Sales', (float) $orders->where('payment_method', 'cash')->sum('total'), 'money'],
                ['GCash Sales', (float) $orders->where('payment_method', 'gcash')->sum('total'), 'money'],
                ['Voided Orders', $voided, 'int'],
                ['First Order', $orders->first()?->created_at->format('g:i A') ?? '—', 'text'],
                ['Last Order', $orders->last()?->created_at->format('g:i A') ?? '—', 'text'],
            ],
            'tables' => [
                [
                    'title' => 'Items Sold',
                    'columns' => [['Item', 'text'], ['Items', 'int'], ['Revenue', 'money']],
                    'rows' => $itemRows,
                    'footer' => null,
                ],
                [
                    'title' => 'Orders',
                    'columns' => [['Order No.', 'text'], ['Time', 'text'], ['Items', 'int'], ['Payment', 'text'], ['Discount', 'text'], ['Total', 'money']],
                    'rows' => $orderRows,
                    'footer' => ['Total', '', $items($orders), '', '', $net],
                ],
            ],
        ];
    }

    private function rangeLabel(Carbon $from, Carbon $to): string
    {
        return $from->format('M j').' – '.$to->format('M j, Y');
    }
}