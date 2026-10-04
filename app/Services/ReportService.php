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
 *   notes   => [string, ...]
 * Column/summary types: text, int, money, qty.
 */
class ReportService
{
    /** Labels for the `reports.report_type` audit column */
    public const TYPE_LABELS = [
        'shift_report' => 'End-of-Shift',
        'sales_weekly' => 'Weekly Sales',
        'sales_monthly' => 'Monthly Sales',
        'inventory_cost' => 'Inventory Cost',
        'best_seller' => 'Best Sellers',
        'stock_variance' => 'Stock Variance',
    ];

    private const MENU_CATEGORIES = [
        'woku_fan' => 'Woku Fans',
        'fruit_soda' => 'Fruit Soda',
        'canned_drink' => 'Drinks',
    ];

    private const INGREDIENT_CATEGORIES = [
        'raw' => 'Raw',
        'condiments' => 'Condiments',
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
            'best_sellers' => $this->bestSellers($from, $to, $filters['period']),
            'inventory_cost' => $this->inventoryCost($from, $to, $filters['period']),
            'stock_variance' => $this->stockVariance($from, $to, $filters['period']),
            'shift' => $this->shift($filters['date'], $filters['cashier_id']),
            default => $this->sales($from, $to, $filters['period']),
        };
    }

    /** The value stored in reports.report_type for the audit log. */
    public function logType(array $filters): string
    {
        return match ($filters['report']) {
            'best_sellers' => 'best_seller',
            'inventory_cost' => 'inventory_cost',
            'stock_variance' => 'stock_variance',
            'shift' => 'shift_report',
            default => $filters['period'] === 'month' ? 'sales_monthly' : 'sales_weekly',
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

    public static function formatValue(mixed $value, string $type): string
    {
        return match ($type) {
            'money' => '₱'.number_format((float) $value, 2),
            'int' => number_format((float) $value),
            'qty' => rtrim(rtrim(number_format((float) $value, 2), '0'), '.'),
            'signed_qty' => ((float) $value > 0 ? '+' : '').rtrim(rtrim(number_format((float) $value, 2), '0'), '.'),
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
        $cups = fn (Collection $group): int => (int) $group->sum(fn ($order) => $order->items->sum('quantity'));

        $gross = (float) $orders->sum('subtotal');
        $discounts = (float) $orders->sum('discount_amount');
        $net = (float) $orders->sum('total');

        // One row per calendar day so quiet days show up as zeros
        $byDay = $orders->groupBy(fn ($order) => $order->created_at->toDateString());
        $daily = [];
        for ($day = $from->copy()->startOfDay(); $day->lte($to); $day->addDay()) {
            $group = $byDay->get($day->toDateString(), collect());
            $daily[] = [
                $day->format('D, M j'),
                $group->count(),
                $cups($group),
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
                ['Orders', $orders->count(), 'int'],
                ['Items Sold', $cups($orders), 'int'],
                ['Gross Sales', $gross, 'money'],
                ['Discounts', $discounts, 'money'],
                ['Net Sales', $net, 'money'],
                ['Average Order', $orders->count() ? $net / $orders->count() : 0, 'money'],
                ['Voided Orders', $voided, 'int'],
            ],
            'tables' => [
                [
                    'title' => 'Daily Sales',
                    'columns' => [['Date', 'text'], ['Orders', 'int'], ['Items', 'int'], ['Gross Sales', 'money'], ['Discounts', 'money'], ['Net Sales', 'money']],
                    'rows' => $daily,
                    'footer' => ['Total', $orders->count(), $cups($orders), $gross, $discounts, $net],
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
            'notes' => [
                'Gross Sales are before discounts. Net Sales are what was actually collected.',
                'Voided orders are not included in any total.',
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

        $items = $lines->groupBy('menu_item_id')
            ->map(fn ($group) => [
                'name' => $group->first()->menuItem->menu_name,
                'category' => $group->first()->menuItem->category,
                'cups' => (int) $group->sum('quantity'),
                'revenue' => (float) $group->sum('line_total'),
            ])
            ->sortBy([['cups', 'desc'], ['name', 'asc']])
            ->values();

        $itemRows = $items
            ->map(fn ($item, $index) => [$index + 1, $item['name'], self::MENU_CATEGORIES[$item['category']] ?? $item['category'], $item['cups'], $item['revenue']])
            ->all();

        $toppingRows = $lines->flatMap(fn ($line) => $line->toppings->map(fn ($topping) => ['name' => $topping->topping_name, 'quantity' => $line->quantity]))
            ->groupBy('name')
            ->map(fn ($group) => [$group->first()['name'], (int) $group->sum('quantity')])
            ->sortByDesc(fn ($row) => $row[1])
            ->values()
            ->all();

        $categoryRows = [];
        foreach (self::MENU_CATEGORIES as $key => $label) {
            $group = $items->where('category', $key);
            $categoryRows[] = [$label, (int) $group->sum('cups'), (float) $group->sum('revenue')];
        }

        return [
            'title' => 'Best Sellers',
            'subtitle' => ($period === 'month' ? 'Monthly' : 'Weekly').' · '.$this->rangeLabel($from, $to),
            'summary' => [
                ['Items Sold', (int) $items->sum('cups'), 'int'],
                ['Menu Items Sold', $items->count(), 'int'],
                ['Top Seller', $items->first()['name'] ?? 'None', 'text'],
            ],
            'tables' => [
                [
                    'title' => 'Menu Items Ranked',
                    'columns' => [['#', 'int'], ['Item', 'text'], ['Category', 'text'], ['Items Sold', 'int'], ['Revenue', 'money']],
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
            'notes' => ['Revenue is the item price before any Senior / PWD discount.'],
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
            $variance = (float) $t->stockCount->variance;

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

        $sorted = $withMeta->sortByDesc(fn ($row) => abs($row['variance']))->values();

        $withVariance = $withMeta->filter(fn ($row) => $row['variance'] != 0);

        $ingredientsWithVariance = $withVariance->pluck('ingredient.ingredient_name')->unique()->count();

        $totalAbsVariance = (float) $withVariance->sum(fn ($row) => abs($row['variance']));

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
                'total_variance' => (float) $group->sum('variance'),
                'total_abs_variance' => (float) $group->sum(fn ($r) => abs($r['variance'])),
            ])
            ->sortByDesc('total_abs_variance')
            ->values();

        $ingredientRows = $perIngredient->map(fn ($r) => [
            $r['name'],
            $r['counts'],
            $r['with_variance'],
            $r['total_variance'],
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
                        ['Net Variance', 'signed_qty'],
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
                        ['Variance', 'signed_qty'],
                        ['%', 'text'],
                        ['Remark', 'text'],
                    ],
                    'rows' => $countRows,
                    'footer' => null,
                ],
            ],
            'notes' => [
                'The system estimate is what the app thought was on hand at the moment the count was submitted.',
                'Variance is Counted minus System Estimate. Positive means more was found than expected.',
                'Percentage is only shown when the system estimate was not zero.',
                'Admin corrections from the Inventory or Products pages appear here alongside cashier counts — the "By" column shows who submitted each.',
            ],
        ];
    }

    // ------------------------------------------------------------------
    // Inventory cost
    // ------------------------------------------------------------------

    public function inventoryCost(Carbon $from, Carbon $to, string $period): array
    {
        $dates = [$from->toDateString(), $to->toDateString()];

        $stockIns = InventoryTransaction::with('ingredient', 'stockIn')->stockIns()->whereBetween('transaction_date', $dates)->get();

        $stockCounts = InventoryTransaction::with('ingredient', 'user', 'stockCount')
            ->stockCounts()
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at')
            ->get();

        return $this->buildInventoryCost($stockIns, $stockCounts, $from, $to, $period);
    }

    public function buildInventoryCost(Collection $stockIns, Collection $stockCounts, Carbon $from, Carbon $to, string $period): array
    {
        $purchases = $stockIns->map(fn ($t) => [
            'key' => $t->ingredient_id,
            'name' => $t->ingredient->ingredient_name,
            'category' => self::INGREDIENT_CATEGORIES[$t->ingredient->category] ?? $t->ingredient->category,
            'unit' => $t->unit,
            'qty' => (float) $t->quantity,
            'cost' => (float) $t->stockIn->cost,
        ]);

        $total = (float) $purchases->sum('cost');

        $categoryRows = [];
        foreach (self::INGREDIENT_CATEGORIES as $label) {
            $group = $purchases->where('category', $label);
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

        $countRows = $stockCounts
            ->map(fn ($t) => [
                $t->created_at->format('M j, g:i A'),
                $t->ingredient->ingredient_name.' ('.$t->unit.')',
                (float) $t->stockCount->system_est_quantity,
                (float) $t->stockCount->counted_quantity,
                (float) $t->stockCount->variance,
                $t->user->name ?? '—',
            ])
            ->values()
            ->all();

        return [
            'title' => 'Inventory Cost Breakdown',
            'subtitle' => ($period === 'month' ? 'Monthly' : 'Weekly').' · '.$this->rangeLabel($from, $to),
            'summary' => [
                ['Total Purchases', $total, 'money'],
                ['Restock Entries', $purchases->count(), 'int'],
                ['Items Restocked', $purchases->pluck('key')->unique()->count(), 'int'],
                ['Entries Without a Cost', $purchases->filter(fn ($p) => $p['cost'] <= 0)->count(), 'int'],
                ['Stock Counts', $stockCounts->count(), 'int'],
            ],
            'tables' => [
                [
                    'title' => 'Purchases by Category',
                    'columns' => [['Category', 'text'], ['Entries', 'int'], ['Total Cost', 'money']],
                    'rows' => $categoryRows,
                    'footer' => ['Total', $purchases->count(), $total],
                ],
                [
                    'title' => 'Purchases by Item',
                    'columns' => [['Item', 'text'], ['Category', 'text'], ['Unit', 'text'], ['Qty Added', 'qty'], ['Total Cost', 'money']],
                    'rows' => $itemRows,
                    'footer' => null,
                ],
                [
                    'title' => 'Stock Counts (Audit Only)',
                    'columns' => [['When', 'text'], ['Item', 'text'], ['System Est.', 'qty'], ['Counted', 'qty'], ['Variance', 'qty'], ['By', 'text']],
                    'rows' => $countRows,
                    'footer' => null,
                ],
            ],
            'notes' => [
                'Restock entries recorded without a cost count as ₱0.00.',
                'Stock counts are listed for audit only and never change the purchase totals.',
            ],
        ];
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
        $cups = fn (Collection $group): int => (int) $group->sum(fn ($order) => $order->items->sum('quantity'));

        $orderRows = $orders->map(fn ($order) => [
            $order->order_number,
            $order->created_at->format('g:i A'),
            $order->cashier->name ?? '—',
            (int) $order->items->sum('quantity'),
            self::PAYMENT_METHODS[$order->payment_method] ?? $order->payment_method,
            self::DISCOUNTS[$order->discount_type] ?? '—',
            (float) $order->total,
        ])->values()->all();

        $allItems = $orders->flatMap(fn ($order) => $order->items);

        // -----------------------------------------------------------------
        // Items Sold — grouped by menu item + topping combination.
        // Each distinct combination (e.g. "Chicken Woku Fan + Siomai") is
        // one row. Cups with no toppings get their own "(no toppings)" row.
        // -----------------------------------------------------------------
        $grouped = $allItems->groupBy(function ($item) {
            $toppingIds = $item->toppings->pluck('topping_id')->sort()->values()->all();
            return $item->menu_item_id . '|' . implode(',', $toppingIds);
        });

        $itemRows = $grouped->map(function ($group) {
            $first = $group->first();
            $menuName = $first->menuItem->menu_name ?? '—';

            // Topping names sorted alphabetically for a stable label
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
                'cups' => (int) $group->sum('quantity'),
                'revenue' => (float) $group->sum('line_total'),
            ];
        })
        ->sortBy([['cups', 'desc'], ['name', 'asc']])
        ->map(fn ($row) => [$row['name'], $row['cups'], $row['revenue']])
        ->values()
        ->all();

        $net = (float) $orders->sum('total');

        return [
            'title' => 'End-of-Shift Report',
            'subtitle' => $date->format('l, F j, Y').' · '.$cashierName,
            'summary' => [
                ['Orders', $orders->count(), 'int'],
                ['Items Sold', $cups($orders), 'int'],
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
                    'title' => 'Orders',
                    'columns' => [['Order No.', 'text'], ['Time', 'text'], ['Cashier', 'text'], ['Items', 'int'], ['Payment', 'text'], ['Discount', 'text'], ['Total', 'money']],
                    'rows' => $orderRows,
                    'footer' => ['Total', '', '', $cups($orders), '', '', $net],
                ],
                [
                    'title' => 'Items Sold',
                    'columns' => [['Item', 'text'], ['Items', 'int'], ['Revenue', 'money']],
                    'rows' => $itemRows,
                    'footer' => null,
                ],
            ],
            'notes' => [
                'Cash Sales is the cash to expect from sales. Add your opening cash float when counting the drawer.',
                'Voided orders are not included in any total.',
                'Items with toppings are listed as one line per combination (e.g. "Chicken Woku Fan + Siomai").',
            ],
        ];
    }

    private function rangeLabel(Carbon $from, Carbon $to): string
    {
        return $from->format('M j').' – '.$to->format('M j, Y');
    }
}