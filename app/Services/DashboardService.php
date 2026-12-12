<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    /** Days before expiry an ingredient is considered "near expiry" */
    public const EXPIRY_WARNING_DAYS = 5;

    public function __construct(
        private StockAvailability $availability
    ) {}

    public function todaysSummary(Carbon $today): array
    {
        $cacheKey = 'dashboard.summary.' . $today->toDateString();

        return Cache::remember($cacheKey, 60, function () use ($today) {
            $orders = Order::completed()->forDate($today)->withSum('items', 'quantity')->get();
            $yesterday = Order::completed()->forDate($today->copy()->subDay())->get();

            $revenue = (float) $orders->sum('total');
            $yesterdayRevenue = (float) $yesterday->sum('total');

            $change = $yesterdayRevenue > 0
                ? round((($revenue - $yesterdayRevenue) / $yesterdayRevenue) * 100, 1)
                : null;

            return [
                'revenue' => $revenue,
                'revenue_change' => $change,
                'orders' => $orders->count(),
                'items' => (int) $orders->sum('items_sum_quantity'),
            ];
        });
    }

    public function lowStock(): array
    {
        return Cache::remember('dashboard.lowStock', 60, function () {
            $low = Ingredient::where('is_active', true)
                ->where('current_stock', '>', 0)
                ->whereColumn('current_stock', '<=', 'stock_threshold')
                ->orderByRaw('current_stock - stock_threshold ASC')
                ->get();

            $drinks = $low->where('category', 'beverages');
            $ingredients = $low->where('category', '!=', 'beverages');

            return [
                'total' => $low->count(),
                'ingredients' => $ingredients->count(),
                'drinks' => $drinks->count(),
                'items' => $low->take(10),
            ];
        });
    }

    public function outOfStock(): array
    {
        return Cache::remember('dashboard.outOfStock', 60, function () {
            $out = Ingredient::where('is_active', true)
                ->where('current_stock', '<=', 0)
                ->orderBy('ingredient_name')
                ->get();

            $drinks = $out->where('category', 'beverages');
            $ingredients = $out->where('category', '!=', 'beverages');

            return [
                'total' => $out->count(),
                'ingredients' => $ingredients->count(),
                'drinks' => $drinks->count(),
                'items' => $out->take(10),
            ];
        });
    }

    /**
     * Kept for future use.
     */
    public function nearExpiry(): array
    {
        $raw = Ingredient::where('is_active', true)
            ->where('category', 'raw')
            ->get();

        $rows = $raw
            ->map(function (Ingredient $ingredient) {
                $batch = $ingredient->nextExpiringBatch();
                $expiry = $batch?->stockIn?->expiry_date;

                if (! $expiry) {
                    return null;
                }

                $daysLeft = (int) today()->diffInDays($expiry, false);

                if ($daysLeft > self::EXPIRY_WARNING_DAYS) {
                    return null;
                }

                return [
                    'ingredient' => $ingredient,
                    'expiry_date' => $expiry,
                    'days_left' => $daysLeft,
                    'expired' => $daysLeft < 0,
                    'quantity' => (float) $batch->quantity,
                    'unit' => $batch->unit,
                ];
            })
            ->filter()
            ->sortBy('expiry_date')
            ->values();

        return [
            'total' => $rows->count(),
            'items' => $rows->take(10),
        ];
    }

    /**
     * Kept for future use.
     */
    public function recentOrders(int $limit = 10): Collection
    {
        return Order::completed()
            ->with('cashier')
            ->withSum('items', 'quantity')
            ->latest('order_id')
            ->limit($limit)
            ->get();
    }

    /**
     * Kept for future use.
     */
    public function topSellers(Carbon $from, Carbon $to, int $limit = 5): array
    {
        return Order::completed()
            ->whereBetween('created_at', [$from, $to])
            ->with('items.menuItem')
            ->get()
            ->flatMap(fn ($order) => $order->items)
            ->groupBy('menu_item_id')
            ->map(fn ($group) => [
                'menu_name' => $group->first()->menuItem->menu_name,
                'cups' => (int) $group->sum('quantity'),
                'revenue' => (float) $group->sum('line_total'),
            ])
            ->sortByDesc('cups')
            ->take($limit)
            ->values()
            ->all();
    }

    public function chart(int $range, Carbon $today): array
    {
        $cacheKey = 'dashboard.chart.' . $range . '.' . $today->toDateString();

        return Cache::remember($cacheKey, 60, function () use ($range, $today) {
            $start = $today->copy()->subDays($range - 1)->startOfDay();
            $end = $today->copy()->endOfDay();

            $orders = Order::completed()
                ->whereBetween('created_at', [$start, $end])
                ->withSum('items', 'quantity')
                ->get()
                ->groupBy(fn ($o) => $o->created_at->toDateString());

            $days = [];
            for ($i = 0; $i < $range; $i++) {
                $date = $start->copy()->addDays($i);
                $key = $date->toDateString();
                $group = $orders->get($key, collect());

                $days[] = [
                    'date' => $date,
                    'revenue' => (float) $group->sum('total'),
                    'orders' => $group->count(),
                ];
            }

            $maxRevenue = max(array_column($days, 'revenue')) ?: 1;
            $maxOrders = max(array_column($days, 'orders')) ?: 1;

            $width = 720;
            $height = 240;
            $left = 56;
            $right = $width - 56;
            $top = 16;
            $baseline = $height - 28;
            $plotWidth = $right - $left;
            $plotHeight = $baseline - $top;

            $ticks = [];
            for ($i = 0; $i <= 4; $i++) {
                $y = $baseline - ($plotHeight * $i / 4);
                $ticks[] = [
                    'y' => round($y, 1),
                    'revenue' => '₱'.number_format($maxRevenue * $i / 4, 0),
                    'orders' => (string) (int) round($maxOrders * $i / 4),
                ];
            }

            $barSlot = $plotWidth / $range;
            $barWidth = max(4, $barSlot * 0.6);

            $bars = [];
            $dots = [];
            $linePoints = [];
            $xLabels = [];

            foreach ($days as $i => $day) {
                $centerX = $left + $barSlot * $i + $barSlot / 2;
                $barH = $maxRevenue > 0 ? ($day['revenue'] / $maxRevenue) * $plotHeight : 0;
                $barY = $baseline - $barH;
                $lineY = $baseline - ($maxOrders > 0 ? ($day['orders'] / $maxOrders) * $plotHeight : 0);

                $bars[] = [
                    'x' => round($centerX - $barWidth / 2, 1),
                    'y' => round($barY, 1),
                    'w' => round($barWidth, 1),
                    'h' => round($barH, 1),
                    'tip' => $day['date']->format('M j').' — ₱'.number_format($day['revenue'], 2).' / '.$day['orders'].' orders',
                ];

                $dots[] = ['x' => round($centerX, 1), 'y' => round($lineY, 1)];
                $linePoints[] = round($centerX, 1).','.round($lineY, 1);

                $step = $range <= 7 ? 1 : 5;
                if ($i % $step === 0) {
                    $xLabels[] = [
                        'x' => round($centerX, 1),
                        'text' => $day['date']->format('M j'),
                    ];
                }
            }

            return [
                'width' => $width,
                'height' => $height,
                'left' => $left,
                'right' => $right,
                'baseline' => $baseline,
                'ticks' => $ticks,
                'bars' => $bars,
                'line' => implode(' ', $linePoints),
                'dots' => $dots,
                'x_labels' => $xLabels,
                'totals' => [
                    'revenue' => array_sum(array_column($days, 'revenue')),
                    'orders' => array_sum(array_column($days, 'orders')),
                    'average' => $range > 0 ? array_sum(array_column($days, 'revenue')) / $range : 0,
                ],
            ];
        });
    }
}