<x-app-layout>
    <x-slot name="header">{{ auth()->user()->isCashier() ? 'End-of-Shift Report' : 'Reports' }}</x-slot>

    @php
        $isCashier = auth()->user()->isCashier();

        $input = 'w-full h-10 rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black/60 '
                . 'text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm '
                . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/10 dark:border-white/10 bg-white dark:bg-woku-black '
                . 'text-woku-ink dark:text-woku-cream text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $button = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                . 'border border-black/10 dark:border-white/10 text-woku-muted hover:text-woku-red';
        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                . 'bg-woku-red hover:bg-woku-red-dark text-woku-cream transition';
        $option = 'dark:bg-woku-black dark:text-woku-cream';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';

        $reportOptions = [
            'sales' => 'Sales',
            'best_sellers' => 'Best Sellers',
            'inventory_cost' => 'Inventory Cost',
            'shift' => 'End-of-Shift',
        ];

        // Exports use the filters that are on screen right now
        $reportKey = $filters['report'];
        $exportQuery = array_filter([
            'report' => $filters['report'],
            'period' => $filters['period'],
            'date' => $filters['date']->toDateString(),
            'cashier_id' => $filters['cashier_id'],
        ]);
    @endphp

    {{-- Filters --}}
    <form method="GET" action="{{ route('reports.index') }}" x-data="{ report: '{{ $reportKey }}' }"
        style="align-items: flex-end;"
        class="{{ $card }} p-4 mb-5 flex flex-wrap items-end gap-3">

        @unless ($isCashier)
            <div class="min-w-[10rem]">
                <label class="{{ $label }}">Report</label>
                <select name="report" x-model="report" class="{{ $select }}">
                    @foreach ($reportOptions as $value => $text)
                        <option value="{{ $value }}" class="{{ $option }}">{{ $text }}</option>
                    @endforeach
                </select>
            </div>

            <div x-show="report !== 'shift'" class="min-w-[8rem]">
                <label class="{{ $label }}">Period</label>
                <select name="period" class="{{ $select }}">
                    <option value="week" class="{{ $option }}" {{ $filters['period'] === 'week' ? 'selected' : '' }}>Weekly</option>
                    <option value="month" class="{{ $option }}" {{ $filters['period'] === 'month' ? 'selected' : '' }}>Monthly</option>
                </select>
            </div>
        @endunless

        <div>
            <label class="{{ $label }}" x-text="report === 'shift' ? 'Date' : 'Any Date in the Period'"></label>
            <input type="date" name="date" value="{{ $filters['date']->toDateString() }}" class="{{ $input }}">
        </div>

        @unless ($isCashier)
            <div x-show="report === 'shift'" class="min-w-[10rem]">
                <label class="{{ $label }}">Cashier</label>
                <select name="cashier_id" class="{{ $select }}">
                    <option value="" class="{{ $option }}">All Staff</option>
                    @foreach ($staff as $person)
                        <option value="{{ $person->id }}" class="{{ $option }}" {{ (int) $filters['cashier_id'] === $person->id ? 'selected' : '' }}>{{ $person->name }}</option>
                    @endforeach
                </select>
            </div>
        @endunless

        <button type="submit" class="{{ $primary }}">Run Report</button>

        <div class="ml-auto flex gap-2">
            <a href="{{ route('reports.export', ['format' => 'pdf'] + $exportQuery) }}" class="{{ $button }}">Export PDF</a>
            @unless ($isCashier)
                <a href="{{ route('reports.export', ['format' => 'xlsx'] + $exportQuery) }}" class="{{ $button }}">Export Excel</a>
            @endunless
        </div>
    </form>

    @if ($errors->any())
        <div class="mb-4 text-sm text-woku-red bg-red-50 rounded-lg px-4 py-2.5">
            {{ $errors->first() }}
        </div>
    @endif

    @include('reports._report')

    {{-- Recent exports --}}
    <div class="{{ $card }} p-5 mt-5">
        <p class="text-xs font-medium text-woku-muted uppercase tracking-wide mb-3">Recent Exports</p>
        <div class="space-y-2 text-sm">
            @forelse ($history as $item)
                <div class="flex items-center justify-between gap-3">
                    <span>
                        {{ \App\Services\ReportService::TYPE_LABELS[$item->report_type] }}
                        <span class="text-woku-muted">
                            {{ $item->period_start->isSameDay($item->period_end)
                                ? $item->period_start->format('M j, Y')
                                : $item->period_start->format('M j').' – '.$item->period_end->format('M j, Y') }}
                        </span>
                    </span>
                    <span class="flex items-center gap-4">
                        <span class="text-xs text-woku-muted whitespace-nowrap">{{ $item->generated_at->format('M j, g:i A') }} &middot; {{ $item->generatedBy->name }}</span>
                        <a href="{{ route('reports.download', $item) }}" class="text-xs text-woku-muted hover:text-woku-red">Download</a>
                    </span>
                </div>
            @empty
                <p class="text-woku-muted">Nothing exported yet.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
