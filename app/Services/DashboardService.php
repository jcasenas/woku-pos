<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Numbers for the admin dashboard: today's KPIs and the sales-and-revenue chart.
 * "Revenue" is money collected (net sales, ₱); "Orders" is how many orders were rung up.
 * Voided orders are left out of everything.
 */
class DashboardService
{
    // Chart size in SVG units (the page scales it to fit)
    private const WIDTH = 720;
    private const HEIGHT = 260;
    private const LEFT = 58;
    private const RIGHT = 40;
    private const TOP = 16;
    private const BOTTOM = 34;

    public function kpis(Carbon $today): array
    {
        $todays = $this->completed($today->copy()->startOfDay(), $today->copy()->endOfDay());
        $yesterdays = $this->completed($today->copy()->subDay()->startOfDay(), $today->copy()->subDay()->endOfDay());

        $revenue = (float) $todays->sum('total');
        $before = (float) $yesterdays->sum('total');

        return [
            'revenue' => $revenue,
            // null when there is nothing from yesterday to compare with
            'revenue_change' => $before > 0 ? round(($revenue - $before) / $before * 100) : null,
            'orders' => $todays->count(),
            'cups' => (int) $todays->sum('order_items_sum_quantity'),
            'low' => $this->lowStock(),
        ];
    }

    /**
     * Ingredients and canned drinks at or under their low-stock threshold (this includes anything out of stock).
     *
     * @return array{ingredients: int, drinks: int, total: int}
     */
    public function lowStock(): array
    {
        $ingredients = Ingredient::where('is_active', true)->whereColumn('quantity_on_hand', '<=', 'min_stock_threshold')->count();
        $drinks = MenuItem::where('category', 'canned_drink')->where('is_active', true)->whereColumn('quantity_on_hand', '<=', 'min_stock_threshold')->count();

        return ['ingredients' => $ingredients, 'drinks' => $drinks, 'total' => $ingredients + $drinks];
    }

    /**
     * One entry per day ending on $to, oldest first. Quiet days are zeros.
     *
     * @return array<int, array{date: Carbon, revenue: float, orders: int}>
     */
    public function dailySeries(Carbon $to, int $days): array
    {
        $from = $to->copy()->subDays($days - 1)->startOfDay();

        $byDay = $this->completed($from, $to->copy()->endOfDay())
            ->groupBy(fn ($order) => $order->created_at->toDateString());

        $series = [];
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $group = $byDay->get($day->toDateString(), collect());
            $series[] = ['date' => $day->copy(), 'revenue' => (float) $group->sum('total'), 'orders' => $group->count()];
        }

        return $series;
    }

    /**
     * Bars (revenue) and a line (orders) laid out in SVG coordinates.
     *
     * @param  array<int, array{date: Carbon, revenue: float, orders: int}>  $series
     */
    public function chart(array $series): array
    {
        $plotW = self::WIDTH - self::LEFT - self::RIGHT;
        $plotH = self::HEIGHT - self::TOP - self::BOTTOM;
        $baseline = self::TOP + $plotH;
        $count = max(count($series), 1);
        $slot = $plotW / $count;

        // Both scales end on a round number divisible by 4, so the four gridlines get clean labels
        $revenueTop = $this->niceTop(max(array_column($series, 'revenue') ?: [0]));
        $ordersTop = (int) (ceil($this->niceTop(max(array_column($series, 'orders') ?: [0])) / 4) * 4);

        $bars = [];
        $dots = [];
        $labelEvery = $count > 10 ? 5 : 1;
        $xLabels = [];

        foreach ($series as $i => $point) {
            $centre = self::LEFT + $slot * ($i + 0.5);
            $barH = $revenueTop > 0 ? $plotH * $point['revenue'] / $revenueTop : 0;
            $dotY = $baseline - ($ordersTop > 0 ? $plotH * $point['orders'] / $ordersTop : 0);

            $bars[] = [
                'x' => round($centre - $slot * 0.3, 1), 'y' => round($baseline - $barH, 1),
                'w' => round($slot * 0.6, 1), 'h' => round($barH, 1),
                'tip' => $point['date']->format('D, M j').': ₱'.number_format($point['revenue'], 2).', '.$point['orders'].' '.($point['orders'] === 1 ? 'order' : 'orders'),
            ];
            $dots[] = ['x' => round($centre, 1), 'y' => round($dotY, 1)];

            if ($i % $labelEvery === 0 || $i === $count - 1) {
                $xLabels[] = ['x' => round($centre, 1), 'text' => $count > 10 ? $point['date']->format('M j') : $point['date']->format('D j')];
            }
        }

        $ticks = [];
        foreach (range(0, 4) as $step) {
            $ticks[] = [
                'y' => round($baseline - $plotH * $step / 4, 1),
                'revenue' => '₱'.number_format($revenueTop * $step / 4),
                'orders' => number_format($ordersTop * $step / 4),
            ];
        }

        return [
            'width' => self::WIDTH, 'height' => self::HEIGHT,
            'left' => self::LEFT, 'right' => self::WIDTH - self::RIGHT, 'baseline' => $baseline,
            'bars' => $bars,
            'dots' => $dots,
            'line' => implode(' ', array_map(fn ($d) => $d['x'].','.$d['y'], $dots)),
            'ticks' => $ticks,
            'x_labels' => $xLabels,
            'totals' => [
                'revenue' => array_sum(array_column($series, 'revenue')),
                'orders' => array_sum(array_column($series, 'orders')),
                'average' => count($series) ? array_sum(array_column($series, 'revenue')) / count($series) : 0,
            ],
        ];
    }

    /** Rounds a maximum up to 1, 2, 5 or 10 times a power of ten (never zero). */
    private function niceTop(float|int $max): float
    {
        if ($max <= 0) {
            return 4;
        }

        $power = 10 ** floor(log10($max));
        $n = $max / $power;

        return ($n <= 1 ? 1 : ($n <= 2 ? 2 : ($n <= 5 ? 5 : 10))) * $power;
    }

    private function completed(Carbon $from, Carbon $to): Collection
    {
        return Order::where('status', 'completed')
            ->whereBetween('created_at', [$from, $to])
            ->withSum('orderItems', 'quantity')
            ->get();
    }
}
