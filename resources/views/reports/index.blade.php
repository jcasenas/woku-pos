<x-app-layout>
    <x-slot name="header">{{ auth()->user()->isCashier() ? 'End-of-Shift Report' : 'Reports' }}</x-slot>

    @php
        $isCashier = auth()->user()->isCashier();

        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
                . 'text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm '
                . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-black '
                . 'text-woku-ink dark:text-woku-cream text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';
        $button = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                . 'border border-black/25 dark:border-white/30 text-woku-muted dark:text-woku-cream/70 hover:text-woku-red transition';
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

        $reportKey = $filters['report'];
        $exportQuery = array_filter([
            'report' => $filters['report'],
            'period' => $filters['period'],
            'date' => $filters['date']->toDateString(),
            'cashier_id' => $filters['cashier_id'],
        ]);
    @endphp

    {{-- ============================================================
         FILTERS
         ============================================================ --}}
    <div class="{{ $card }} mb-5 overflow-hidden">

        {{-- Header strip --}}
        <div class="px-5 py-3 border-b border-black/10 dark:border-white/10 bg-woku-sand-dark dark:bg-white/5">
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Report Filters</p>
        </div>

        {{-- Filter row: all inputs and buttons in one line --}}
        <form method="GET" action="{{ route('reports.index') }}" x-data="{ report: '{{ $reportKey }}' }"
              class="p-5 flex flex-nowrap items-end gap-3 overflow-x-auto">

            @unless ($isCashier)
                <div class="min-w-[10rem] shrink-0">
                    <label class="{{ $label }}">Report</label>
                    <select name="report" x-model="report" class="{{ $select }}">
                        @foreach ($reportOptions as $value => $text)
                            <option value="{{ $value }}" class="{{ $option }}">{{ $text }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="report !== 'shift'" class="min-w-[8rem] shrink-0">
                    <label class="{{ $label }}">Period</label>
                    <select name="period" class="{{ $select }}">
                        <option value="week" class="{{ $option }}" {{ $filters['period'] === 'week' ? 'selected' : '' }}>Weekly</option>
                        <option value="month" class="{{ $option }}" {{ $filters['period'] === 'month' ? 'selected' : '' }}>Monthly</option>
                    </select>
                </div>
            @endunless

            <div class="shrink-0">
                <label class="{{ $label }}" x-text="report === 'shift' ? 'Date' : 'Any Date in the Period'"></label>
                <input type="date" name="date" value="{{ $filters['date']->toDateString() }}" class="{{ $input }}">
            </div>

            @unless ($isCashier)
                <div x-show="report === 'shift'" class="min-w-[10rem] shrink-0">
                    <label class="{{ $label }}">Cashier</label>
                    <select name="cashier_id" class="{{ $select }}">
                        <option value="" class="{{ $option }}">All Staff</option>
                        @foreach ($staff as $person)
                            <option value="{{ $person->user_id }}" class="{{ $option }}" {{ (int) $filters['cashier_id'] === $person->user_id ? 'selected' : '' }}>{{ $person->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endunless

            {{-- Spacer: pushes the button group to the right --}}
            <div class="flex-1 min-w-[1rem]"></div>

            {{-- Buttons: all on the same row, right-aligned --}}
            <a href="{{ route('reports.export', ['format' => 'pdf'] + $exportQuery) }}" class="{{ $button }} shrink-0">Export PDF</a>
            @unless ($isCashier)
                <a href="{{ route('reports.export', ['format' => 'xlsx'] + $exportQuery) }}" class="{{ $button }} shrink-0">Export Excel</a>
            @endunless
            <button type="submit" class="{{ $primary }} shrink-0">Run Report</button>
        </form>
    </div>

    @if ($errors->any())
        <div class="mb-4 text-sm text-woku-red bg-red-50 dark:bg-red-500/10 rounded-lg px-4 py-2.5 border border-red-200 dark:border-red-500/20">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- ============================================================
         REPORT CONTENT
         ============================================================ --}}
    @include('reports._report')

    {{-- ============================================================
         RECENT EXPORTS
         ============================================================ --}}
    <div class="{{ $card }} mt-5 overflow-hidden">

        {{-- Header strip --}}
        <div class="px-5 py-3 border-b border-black/10 dark:border-white/10 bg-woku-sand-dark dark:bg-white/5 flex items-center justify-between">
            <p class="text-xs font-medium text-woku-muted uppercase tracking-wide">Recent Exports</p>
            <p class="text-xs text-woku-muted">{{ $history->count() }} {{ \Illuminate\Support\Str::plural('entry', $history->count()) }}</p>
        </div>

        {{-- Rows --}}
        <div class="divide-y divide-black/10 dark:divide-white/10">
            @forelse ($history as $item)
                <div class="px-5 py-3 flex items-center justify-between gap-4 hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition">
                    <div class="min-w-0">
                        <p class="text-sm font-medium truncate">
                            {{ \App\Services\ReportService::TYPE_LABELS[$item->report_type] }}
                        </p>
                        <p class="text-xs text-woku-muted">
                            {{ $item->period_start->isSameDay($item->period_end)
                                ? $item->period_start->format('M j, Y')
                                : $item->period_start->format('M j').' – '.$item->period_end->format('M j, Y') }}
                            &middot; {{ $item->generated_at->format('M j, g:i A') }}
                            &middot; {{ $item->generatedBy->name }}
                        </p>
                    </div>
                    <a href="{{ route('reports.download', $item) }}"
                       class="shrink-0 text-xs font-medium text-woku-muted dark:text-woku-cream/70 hover:text-woku-red transition">
                        Download &rarr;
                    </a>
                </div>
            @empty
                <div class="px-5 py-8 text-center text-sm text-woku-muted">
                    Nothing exported yet.
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>