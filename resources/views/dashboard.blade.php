<x-app-layout>
    <x-slot name="header">Home</x-slot>

    @php
        $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';
        $kpiLink = $card.' block p-5 transition hover:border-woku-red';
        $pillOn = 'bg-woku-red text-woku-cream';
        $pillOff = 'bg-white dark:bg-woku-black/40 text-woku-muted border border-black/5 dark:border-white/5';
        $today = today()->toDateString();
    @endphp

    {{-- KPIs: each card opens the screen behind the number --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <a href="{{ route('reports.index', ['report' => 'sales', 'period' => 'week', 'date' => $today]) }}" class="{{ $kpiLink }}">
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Today's Revenue</p>
            <p class="text-2xl font-semibold mt-1">₱{{ number_format($kpis['revenue'], 2) }}</p>
            <p class="text-xs text-woku-muted mt-1">
                @if ($kpis['revenue_change'] === null)
                    No sales yesterday to compare
                @else
                    {{ $kpis['revenue_change'] >= 0 ? '▲' : '▼' }} {{ abs($kpis['revenue_change']) }}% vs yesterday
                @endif
            </p>
        </a>

        <a href="{{ route('audit.index', ['tab' => 'orders', 'from' => $today, 'to' => $today]) }}" class="{{ $kpiLink }}">
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Orders Today</p>
            <p class="text-2xl font-semibold mt-1">{{ number_format($kpis['orders']) }}</p>
            <p class="text-xs text-woku-muted mt-1">See who handled them</p>
        </a>

        <a href="{{ route('reports.index', ['report' => 'best_sellers', 'period' => 'week', 'date' => $today]) }}" class="{{ $kpiLink }}">
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Cups Sold Today</p>
            <p class="text-2xl font-semibold mt-1">{{ number_format($kpis['cups']) }}</p>
            <p class="text-xs text-woku-muted mt-1">See the best sellers</p>
        </a>

        <a href="{{ route('inventory.index', ['stock' => 'low']) }}" class="{{ $kpiLink }}">
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Low Stock Items</p>
            <p class="text-2xl font-semibold mt-1 {{ $kpis['low']['total'] > 0 ? 'text-woku-red' : '' }}">{{ number_format($kpis['low']['total']) }}</p>
            <p class="text-xs text-woku-muted mt-1">
                {{ $kpis['low']['ingredients'] }} {{ $kpis['low']['ingredients'] === 1 ? 'ingredient' : 'ingredients' }},
                {{ $kpis['low']['drinks'] }} {{ $kpis['low']['drinks'] === 1 ? 'drink' : 'drinks' }}
            </p>
        </a>
    </div>

    {{-- Sales & revenue --}}
    <div class="{{ $card }} p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="font-semibold">Sales &amp; Revenue</h2>
            </div>
            <div class="flex gap-2">
                @foreach ([7 => 'Last 7 Days', 30 => 'Last 30 Days'] as $days => $rangeLabel)
                    <a href="{{ route('dashboard', ['range' => $days]) }}"
                       class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition {{ $range === $days ? $pillOn : $pillOff }}">{{ $rangeLabel }}</a>
                @endforeach
            </div>
        </div>

        <div class="text-woku-muted">
            <svg viewBox="0 0 {{ $chart['width'] }} {{ $chart['height'] }}" class="w-full h-auto" role="img"
                 aria-label="Revenue per day as bars and orders per day as a line">
                {{-- gridlines and both axes --}}
                @foreach ($chart['ticks'] as $tick)
                    <line x1="{{ $chart['left'] }}" x2="{{ $chart['right'] }}" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}"
                          stroke="currentColor" stroke-opacity="0.15"/>
                    <text x="{{ $chart['left'] - 8 }}" y="{{ $tick['y'] + 4 }}" text-anchor="end" font-size="11" fill="currentColor">{{ $tick['revenue'] }}</text>
                    <text x="{{ $chart['right'] + 8 }}" y="{{ $tick['y'] + 4 }}" text-anchor="start" font-size="11" fill="currentColor">{{ $tick['orders'] }}</text>
                @endforeach

                {{-- revenue bars (hover for the day's numbers) --}}
                @foreach ($chart['bars'] as $bar)
                    <rect x="{{ $bar['x'] }}" y="{{ $bar['y'] }}" width="{{ $bar['w'] }}" height="{{ $bar['h'] }}" rx="2" fill="#E1382D" fill-opacity="0.85">
                        <title>{{ $bar['tip'] }}</title>
                    </rect>
                @endforeach

                {{-- orders line --}}
                <g class="text-woku-ink dark:text-woku-cream">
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
            <div class="rounded-xl bg-woku-sand dark:bg-white/5 px-4 py-3">
                <p class="text-xs text-woku-muted uppercase tracking-wide">Revenue</p>
                <p class="text-lg font-semibold mt-0.5">₱{{ number_format($chart['totals']['revenue'], 2) }}</p>
            </div>
            <div class="rounded-xl bg-woku-sand dark:bg-white/5 px-4 py-3">
                <p class="text-xs text-woku-muted uppercase tracking-wide">Orders</p>
                <p class="text-lg font-semibold mt-0.5">{{ number_format($chart['totals']['orders']) }}</p>
            </div>
            <div class="rounded-xl bg-woku-sand dark:bg-white/5 px-4 py-3">
                <p class="text-xs text-woku-muted uppercase tracking-wide">Average Per Day</p>
                <p class="text-lg font-semibold mt-0.5">₱{{ number_format($chart['totals']['average'], 2) }}</p>
            </div>
        </div>
    </div>
</x-app-layout>
