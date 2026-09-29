<x-app-layout>
    <x-slot name="header">Home</x-slot>

    @php
        $card = 'bg-woku-surface dark:bg-woku-surface-dark rounded-2xl border border-woku-border dark:border-woku-border-dark';
        $kpiLink = $card.' block p-5 transition hover:border-woku-red';
        $pillOn = 'bg-woku-red text-white';
        $pillOff = 'bg-woku-surface dark:bg-woku-surface-dark text-woku-muted border border-woku-border dark:border-woku-border-dark';
        $today = today()->toDateString();
    @endphp

    {{-- KPIs — label block left, big number right-aligned --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <a href="{{ route('reports.index', ['report' => 'sales', 'period' => 'week', 'date' => $today]) }}" class="{{ $kpiLink }}">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Today's Revenue</p>
                    <p class="text-xs text-woku-muted mt-1">
                        @if ($kpis['revenue_change'] === null)
                            No sales yesterday to compare
                        @else
                            {{ $kpis['revenue_change'] >= 0 ? '▲' : '▼' }} {{ abs($kpis['revenue_change']) }}% vs yesterday
                        @endif
                    </p>
                </div>
                <p class="text-2xl font-semibold tabular-nums text-right shrink-0">
                    ₱{{ number_format($kpis['revenue'], 2) }}
                </p>
            </div>
        </a>

        <a href="{{ route('audit.index', ['tab' => 'orders', 'from' => $today, 'to' => $today]) }}" class="{{ $kpiLink }}">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Orders Today</p>
                    <p class="text-xs text-woku-muted mt-1">See who handled them</p>
                </div>
                <p class="text-2xl font-semibold tabular-nums text-right shrink-0">
                    {{ number_format($kpis['orders']) }}
                </p>
            </div>
        </a>

        <a href="{{ route('reports.index', ['report' => 'best_sellers', 'period' => 'week', 'date' => $today]) }}" class="{{ $kpiLink }}">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Cups Sold Today</p>
                    <p class="text-xs text-woku-muted mt-1">See the best sellers</p>
                </div>
                <p class="text-2xl font-semibold tabular-nums text-right shrink-0">
                    {{ number_format($kpis['cups']) }}
                </p>
            </div>
        </a>

        <a href="{{ route('inventory.index', ['stock' => 'low']) }}" class="{{ $kpiLink }}">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Low Stock Items</p>
                    <p class="text-xs text-woku-muted mt-1">
                        {{ $low['ingredients'] }} {{ $low['ingredients'] === 1 ? 'ingredient' : 'ingredients' }},
                        {{ $low['drinks'] }} {{ $low['drinks'] === 1 ? 'drink' : 'drinks' }}
                    </p>
                </div>
                <p class="text-2xl font-semibold tabular-nums text-right shrink-0 {{ $low['total'] > 0 ? 'text-woku-red' : '' }}">
                    {{ number_format($low['total']) }}
                </p>
            </div>
        </a>
    </div>

    {{-- Sales & revenue chart --}}
    <div class="{{ $card }} p-5 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-4">
                <h2 class="font-semibold">Sales &amp; Revenue</h2>

                <div class="hidden sm:flex items-center gap-4 text-xs text-woku-muted">
                    <span class="flex items-center gap-1.5">
                        <span class="inline-block w-3 h-3 rounded-sm" style="background-color: rgba(225, 56, 45, 0.85);"></span>
                        Revenue
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="inline-block w-3 h-1 rounded-full bg-woku-ink dark:bg-white"></span>
                        Orders
                    </span>
                </div>
            </div>
            <div class="flex gap-2">
                @foreach ([7 => 'Last 7 Days', 30 => 'Last 30 Days'] as $days => $rangeLabel)
                    <a href="{{ route('dashboard', ['range' => $days]) }}"
                       class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition {{ $range === $days ? $pillOn : $pillOff }}">{{ $rangeLabel }}</a>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between text-[10px] uppercase tracking-wide text-woku-muted mb-1 px-[3.5rem]">
            <span>Revenue (₱)</span>
            <span>Orders</span>
        </div>

        <div class="text-woku-muted">
            <svg viewBox="0 0 {{ $chart['width'] }} {{ $chart['height'] }}" class="w-full h-auto" role="img"
                 aria-label="Revenue per day as bars and orders per day as a line">

                @foreach ($chart['ticks'] as $tick)
                    <line x1="{{ $chart['left'] }}" x2="{{ $chart['right'] }}" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}"
                          stroke="currentColor" stroke-opacity="0.15"/>
                    <text x="{{ $chart['left'] - 8 }}" y="{{ $tick['y'] + 4 }}" text-anchor="end" font-size="11" fill="currentColor">{{ $tick['revenue'] }}</text>
                    <text x="{{ $chart['right'] + 8 }}" y="{{ $tick['y'] + 4 }}" text-anchor="start" font-size="11" fill="currentColor">{{ $tick['orders'] }}</text>
                @endforeach

                <line x1="{{ $chart['left'] }}" x2="{{ $chart['right'] }}"
                      y1="{{ $chart['baseline'] }}" y2="{{ $chart['baseline'] }}"
                      stroke="currentColor" stroke-opacity="0.35"/>

                @foreach ($chart['bars'] as $bar)
                    <rect x="{{ $bar['x'] }}" y="{{ $bar['y'] }}" width="{{ $bar['w'] }}" height="{{ $bar['h'] }}" rx="2" fill="#E1382D" fill-opacity="0.85">
                        <title>{{ $bar['tip'] }}</title>
                    </rect>
                @endforeach

                <g class="text-woku-ink dark:text-white">
                    <polyline points="{{ $chart['line'] }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                    @foreach ($chart['dots'] as $dot)
                        <circle cx="{{ $dot['x'] }}" cy="{{ $dot['y'] }}" r="3" fill="currentColor"/>
                    @endforeach
                </g>

                @foreach ($chart['x_labels'] as $xLabel)
                    <text x="{{ $xLabel['x'] }}" y="{{ $chart['baseline'] + 20 }}" text-anchor="middle" font-size="11" fill="currentColor">{{ $xLabel['text'] }}</text>
                @endforeach
            </svg>
        </div>

        <div class="grid grid-cols-3 gap-3 mt-4">
            <div class="rounded-xl bg-woku-bg dark:bg-white/5 px-4 py-3">
                <div class="flex items-baseline justify-between gap-3">
                    <p class="text-xs text-woku-muted uppercase tracking-wide">Revenue</p>
                    <p class="text-lg font-semibold tabular-nums text-right">₱{{ number_format($chart['totals']['revenue'], 2) }}</p>
                </div>
            </div>
            <div class="rounded-xl bg-woku-bg dark:bg-white/5 px-4 py-3">
                <div class="flex items-baseline justify-between gap-3">
                    <p class="text-xs text-woku-muted uppercase tracking-wide">Orders</p>
                    <p class="text-lg font-semibold tabular-nums text-right">{{ number_format($chart['totals']['orders']) }}</p>
                </div>
            </div>
            <div class="rounded-xl bg-woku-bg dark:bg-white/5 px-4 py-3">
                <div class="flex items-baseline justify-between gap-3">
                    <p class="text-xs text-woku-muted uppercase tracking-wide">Average Per Day</p>
                    <p class="text-lg font-semibold tabular-nums text-right">₱{{ number_format($chart['totals']['average'], 2) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Below the chart: four cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">

        {{-- Expiring soon (raw ingredients only) --}}
        <div class="{{ $card }} p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Expiring Soon</p>
                <a href="{{ route('inventory.index', ['category' => 'raw']) }}" class="text-xs text-woku-muted hover:text-woku-red">View all</a>
            </div>
            <div class="space-y-2 text-sm">
                @forelse ($nearExpiry['items'] as $row)
                    <div class="flex justify-between gap-3">
                        <span class="font-medium">{{ $row['ingredient']->ingredient_name }}</span>
                        <span class="text-right whitespace-nowrap tabular-nums">
                            @if ($row['expired'])
                                <span class="text-woku-red">Expired</span>
                            @elseif ($row['days_left'] === 0)
                                <span class="text-amber-600">Today</span>
                            @else
                                <span class="text-amber-600">{{ $row['days_left'] }} {{ $row['days_left'] === 1 ? 'day' : 'days' }}</span>
                            @endif
                            <span class="text-xs text-woku-muted block">
                                {{ rtrim(rtrim(number_format($row['quantity'], 2), '0'), '.') }} {{ $row['unit'] }}
                            </span>
                        </span>
                    </div>
                @empty
                    <p class="text-woku-muted">Nothing expiring soon.</p>
                @endforelse
            </div>
        </div>

        {{-- Low stock --}}
        <div class="{{ $card }} p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Low Stock</p>
                <a href="{{ route('inventory.index', ['stock' => 'low']) }}" class="text-xs text-woku-muted hover:text-woku-red">View all</a>
            </div>
            <div class="space-y-2 text-sm">
                @forelse ($low['items'] as $ingredient)
                    <div class="flex justify-between gap-3">
                        <span class="font-medium">{{ $ingredient->ingredient_name }}</span>
                        <span class="tabular-nums {{ $ingredient->current_stock <= 0 ? 'text-woku-red' : 'text-amber-600' }}">
                            {{ rtrim(rtrim(number_format($ingredient->current_stock, 2), '0'), '.') }} {{ $ingredient->unit }}
                        </span>
                    </div>
                @empty
                    <p class="text-woku-muted">Everything is stocked.</p>
                @endforelse
            </div>
        </div>

        {{-- Recent orders --}}
        <div class="{{ $card }} p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Recent Orders</p>
                <a href="{{ route('audit.index', ['tab' => 'orders']) }}" class="text-xs text-woku-muted hover:text-woku-red">View all</a>
            </div>
            <div class="space-y-2 text-sm">
                @forelse ($recentOrders as $order)
                    <a href="{{ route('receipts.show', $order) }}" class="flex justify-between gap-3 hover:text-woku-red">
                        <span>
                            <span class="font-medium">#{{ $order->order_number }}</span>
                            <span class="text-woku-muted"> · {{ $order->cashier?->name ?? '—' }}</span>
                        </span>
                        <span class="text-right whitespace-nowrap tabular-nums">
                            ₱{{ number_format($order->total, 2) }}
                            <span class="text-xs text-woku-muted block">{{ $order->items_sum_quantity }} cups</span>
                        </span>
                    </a>
                @empty
                    <p class="text-woku-muted">No orders yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Top sellers --}}
        <div class="{{ $card }} p-5">
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Top Sellers Today</p>
                <a href="{{ route('reports.index', ['report' => 'best_sellers']) }}" class="text-xs text-woku-muted hover:text-woku-red">Report</a>
            </div>
            <div class="space-y-2 text-sm">
                @forelse ($topSellers as $seller)
                    <div class="flex justify-between gap-3">
                        <span class="font-medium">{{ $seller['menu_name'] }}</span>
                        <span class="text-right whitespace-nowrap tabular-nums">
                            {{ $seller['cups'] }} {{ $seller['cups'] === 1 ? 'cup' : 'cups' }}
                            <span class="text-xs text-woku-muted block">₱{{ number_format($seller['revenue'], 2) }}</span>
                        </span>
                    </div>
                @empty
                    <p class="text-woku-muted">No sales today.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>