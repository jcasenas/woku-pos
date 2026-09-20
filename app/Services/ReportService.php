<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductStockEntry;
use App\Models\Replenishment;
use App\Models\StockAdjustment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds report data as plain arrays. The same array is rendered on screen
 * (reports/_report.blade.php), in the PDF (reports/pdf.blade.php) and in the
 * Excel file (ReportXlsx), so a report is defined in exactly one place.
 *
 * Shape of a report:
 *   title, subtitle,
 *   summary => [[label, value, type], ...]
 *   tables  => [['title', 'columns' => [[label, type], ...], 'rows' => [[...], ...], 'footer' => [...]|null], ...]
 *   notes   => [string, ...]
 * Column/summary types: text, int, money, qty.
 *
 * Each report has a small fetch method (flat queries) and a build method that
 * only groups and totals collections, so nothing here depends on the database
 * flavour (XAMPP MySQL in dev, SQLite in the NativePHP build).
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
    ];

    private const MENU_CATEGORIES = [
        'woku_fan' => 'Woku Fans',
        'fruit_soda' => 'Fruit Soda',
        'canned_drink' => 'Drinks',
    ];

    private const INGREDIENT_CATEGORIES = [
        'condiment' => 'Condiments',
        'raw' => 'Raw',
        'disposable' => 'Disposables',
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
            'shift' => $this->shift($filters['date'], $filters['cashier_id']),
            default => $this->sales($from, $to, $filters['period']),
        };
    }

    /**
     * The value stored in reports.report_type for the audit log.
     */
    public function logType(array $filters): string
    {
        return match ($filters['report']) {
            'best_sellers' => 'best_seller',
            'inventory_cost' => 'inventory_cost',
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
            default => (string) $value,
        };
    }

    // ------------------------------------------------------------------
    // Sales (weekly / monthly)
    // ------------------------------------------------------------------

    public function sales(Carbon $from, Carbon $to, string $period): array
    {
        $orders = Order::with('orderItems')
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $voided = Order::where('status', 'voided')
            ->whereBetween('created_at', [$from, $to])
            ->count();

        return $this->buildSales($orders, $from, $to, $period, $voided);
    }

    public function buildSales(Collection $orders, Carbon $from, Carbon $to, string $period, int $voided): array
    {
        $cups = fn (Collection $group): int => (int) $group->sum(fn ($order) => $order->orderItems->sum('quantity'));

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
                ['Cups Sold', $cups($orders), 'int'],
                ['Gross Sales', $gross, 'money'],
                ['Discounts', $discounts, 'money'],
                ['Net Sales', $net, 'money'],
                ['Average Order', $orders->count() ? $net / $orders->count() : 0, 'money'],
                ['Voided Orders', $voided, 'int'],
            ],
            'tables' => [
                [
                    'title' => 'Daily Sales',
                    'columns' => [['Date', 'text'], ['Orders', 'int'], ['Cups', 'int'], ['Gross Sales', 'money'], ['Discounts', 'money'], ['Net Sales', 'money']],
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
        $orders = Order::with('orderItems.menuItem', 'orderItems.topping')
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to])
            ->get();

        return $this->buildBestSellers($orders, $from, $to, $period);
    }

    public function buildBestSellers(Collection $orders, Carbon $from, Carbon $to, string $period): array
    {
        $lines = $orders->flatMap(fn ($order) => $order->orderItems);

        $items = $lines->groupBy('menu_item_id')
            ->map(fn ($group) => [
                'name' => $group->first()->menuItem->name,
                'category' => $group->first()->menuItem->category,
                'cups' => (int) $group->sum('quantity'),
                'revenue' => (float) $group->sum('line_total'),
            ])
            ->sortBy([['cups', 'desc'], ['name', 'asc']])
            ->values();

        $itemRows = $items
            ->map(fn ($item, $index) => [$index + 1, $item['name'], self::MENU_CATEGORIES[$item['category']] ?? $item['category'], $item['cups'], $item['revenue']])
            ->all();

        $toppingRows = $lines->filter(fn ($line) => $line->topping_id)
            ->groupBy('topping_id')
            ->map(fn ($group) => [
                'name' => $group->first()->topping?->name ?? 'Unknown',
                'cups' => (int) $group->sum('quantity'),
            ])
            ->sortBy([['cups', 'desc'], ['name', 'asc']])
            ->map(fn ($topping) => [$topping['name'], $topping['cups']])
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
                ['Cups Sold', (int) $items->sum('cups'), 'int'],
                ['Menu Items Sold', $items->count(), 'int'],
                ['Top Seller', $items->first()['name'] ?? 'None', 'text'],
            ],
            'tables' => [
                [
                    'title' => 'Menu Items Ranked',
                    'columns' => [['#', 'int'], ['Item', 'text'], ['Category', 'text'], ['Cups Sold', 'int'], ['Revenue', 'money']],
                    'rows' => $itemRows,
                    'footer' => null,
                ],
                [
                    'title' => 'Toppings Chosen',
                    'columns' => [['Topping', 'text'], ['Cups', 'int']],
                    'rows' => $toppingRows,
                    'footer' => null,
                ],
                [
                    'title' => 'By Category',
                    'columns' => [['Category', 'text'], ['Cups Sold', 'int'], ['Revenue', 'money']],
                    'rows' => $categoryRows,
                    'footer' => null,
                ],
            ],
            'notes' => ['Revenue is the item price before any Senior / PWD discount.'],
        ];
    }

    // ------------------------------------------------------------------
    // Inventory cost
    // ------------------------------------------------------------------

    public function inventoryCost(Carbon $from, Carbon $to, string $period): array
    {
        $dates = [$from->toDateString(), $to->toDateString()];

        // Ingredients (replenishments) and canned drinks (product_stock_entries)
        $replenishments = Replenishment::with('ingredient')->whereBetween('entry_date', $dates)->get();
        $adjustments = StockAdjustment::with('ingredient', 'staff')->whereBetween('created_at', [$from, $to])->orderBy('created_at')->get();

        $productRestocks = ProductStockEntry::with('menuItem')
            ->where('type', 'restock')
            ->whereBetween('entry_date', $dates)
            ->get();
        $productCorrections = ProductStockEntry::with('menuItem', 'staff')
            ->where('type', 'correction')
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at')
            ->get();

        return $this->buildInventoryCost($replenishments, $adjustments, $productRestocks, $productCorrections, $from, $to, $period);
    }

    public function buildInventoryCost(
        Collection $replenishments,
        Collection $adjustments,
        Collection $productRestocks,
        Collection $productCorrections,
        Carbon $from,
        Carbon $to,
        string $period,
    ): array {
        // Every purchase, whether ingredient or canned drink, in one shape
        $purchases = $replenishments
            ->map(fn ($r) => [
                'key' => 'ingredient'.$r->ingredient_id,
                'name' => $r->ingredient->name,
                'category' => self::INGREDIENT_CATEGORIES[$r->ingredient->category] ?? $r->ingredient->category,
                'unit' => $r->ingredient->unit,
                'qty' => (float) $r->quantity_added,
                'cost' => (float) $r->cost,
            ])
            ->concat($productRestocks->map(fn ($e) => [
                'key' => 'product'.$e->menu_item_id,
                'name' => $e->menuItem->name,
                'category' => 'Canned Drinks',
                'unit' => 'can',
                'qty' => (float) ($e->quantity_after - $e->quantity_before),
                'cost' => (float) $e->cost,
            ]));

        $total = (float) $purchases->sum('cost');

        $categoryRows = [];
        foreach ([...array_values(self::INGREDIENT_CATEGORIES), 'Canned Drinks'] as $label) {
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

        $corrections = $adjustments
            ->map(fn ($a) => [
                'at' => $a->created_at,
                'name' => $a->ingredient->name.' ('.$a->ingredient->unit.')',
                'before' => (float) $a->quantity_before,
                'after' => (float) $a->quantity_after,
                'reason' => $a->reason,
                'by' => $a->staff->name ?? '—',
            ])
            ->concat($productCorrections->map(fn ($e) => [
                'at' => $e->created_at,
                'name' => $e->menuItem->name.' (cans)',
                'before' => (float) $e->quantity_before,
                'after' => (float) $e->quantity_after,
                'reason' => $e->notes,
                'by' => $e->staff->name ?? '—',
            ]))
            ->sortBy('at');

        $correctionRows = $corrections
            ->map(fn ($c) => [$c['at']->format('M j, g:i A'), $c['name'], $c['before'], $c['after'], $c['reason'], $c['by']])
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
                ['Stock Corrections', $corrections->count(), 'int'],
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
                    'title' => 'Stock Corrections (Audit Only)',
                    'columns' => [['When', 'text'], ['Item', 'text'], ['Before', 'qty'], ['After', 'qty'], ['Reason', 'text'], ['By', 'text']],
                    'rows' => $correctionRows,
                    'footer' => null,
                ],
            ],
            'notes' => [
                'Restock entries recorded without a cost count as ₱0.00.',
                'Stock corrections are listed for audit only and never change the purchase totals.',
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

        $orders = Order::with('orderItems.menuItem', 'cashier')
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to])
            ->when($cashierId, fn ($query) => $query->where('cashier_id', $cashierId))
            ->orderBy('created_at')
            ->get();

        $voided = Order::where('status', 'voided')
            ->whereBetween('created_at', [$from, $to])
            ->when($cashierId, fn ($query) => $query->where('cashier_id', $cashierId))
            ->count();

        $cashierName = $cashierId ? (User::find($cashierId)?->name ?? 'Unknown') : 'All cashiers';

        return $this->buildShift($orders, $date, $cashierName, $voided);
    }

    public function buildShift(Collection $orders, Carbon $date, string $cashierName, int $voided): array
    {
        $cups = fn (Collection $group): int => (int) $group->sum(fn ($order) => $order->orderItems->sum('quantity'));

        $orderRows = $orders->map(fn ($order) => [
            $order->order_number,
            $order->created_at->format('g:i A'),
            $order->cashier->name ?? '—',
            (int) $order->orderItems->sum('quantity'),
            self::PAYMENT_METHODS[$order->payment_method] ?? $order->payment_method,
            self::DISCOUNTS[$order->discount_type] ?? '—',
            (float) $order->total,
        ])->values()->all();

        $itemRows = $orders->flatMap(fn ($order) => $order->orderItems)
            ->groupBy('menu_item_id')
            ->map(fn ($group) => [
                'name' => $group->first()->menuItem->name,
                'cups' => (int) $group->sum('quantity'),
                'revenue' => (float) $group->sum('line_total'),
            ])
            ->sortBy([['cups', 'desc'], ['name', 'asc']])
            ->map(fn ($item) => [$item['name'], $item['cups'], $item['revenue']])
            ->values()
            ->all();

        $net = (float) $orders->sum('total');

        return [
            'title' => 'End-of-Shift Report',
            'subtitle' => $date->format('l, F j, Y').' · '.$cashierName,
            'summary' => [
                ['Orders', $orders->count(), 'int'],
                ['Cups Sold', $cups($orders), 'int'],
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
                    'columns' => [['Order No.', 'text'], ['Time', 'text'], ['Cashier', 'text'], ['Cups', 'int'], ['Payment', 'text'], ['Discount', 'text'], ['Total', 'money']],
                    'rows' => $orderRows,
                    'footer' => ['Total', '', '', $cups($orders), '', '', $net],
                ],
                [
                    'title' => 'Items Sold',
                    'columns' => [['Item', 'text'], ['Cups', 'int'], ['Revenue', 'money']],
                    'rows' => $itemRows,
                    'footer' => null,
                ],
            ],
            'notes' => [
                'Cash Sales is the cash to expect from sales. Add your opening cash float when counting the drawer.',
                'Voided orders are not included in any total.',
            ],
        ];
    }

    private function rangeLabel(Carbon $from, Carbon $to): string
    {
        return $from->format('M j').' – '.$to->format('M j, Y');
    }
}
