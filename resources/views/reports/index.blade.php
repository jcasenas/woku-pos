<x-app-layout>
    <x-slot name="header">{{ auth()->user()->isCashier() ? 'End-of-Shift Report' : 'Reports' }}</x-slot>

    @php
        $isCashier = auth()->user()->isCashier();

        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
                . 'text-woku-ink dark:text-white placeholder:text-woku-muted text-sm '
                . 'focus:border-woku-red focus:ring-woku-red';
        $select = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-woku-surface-dark '
                . 'text-woku-ink dark:text-white text-sm focus:border-woku-red focus:ring-woku-red '
                . 'dark:[color-scheme:dark]';

        // Primary export buttons — solid red, matching the app's
        // main-action treatment (Confirm Order, Apply, Save).
        $button = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                . 'bg-woku-red hover:bg-woku-red-dark text-white transition';

        $option = 'dark:bg-woku-surface-dark dark:text-white';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-surface-dark rounded-2xl border border-black/5 dark:border-white/5';

        $reportOptions = [
            'sales' => 'Sales',
            'best_sellers' => 'Best Sellers',
            'inventory_cost' => 'Inventory Cost',
            'stock_variance' => 'Stock Variance',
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
         FILTERS — inline, matching the receipts/inventory/audit style.
         Cashiers only see the export buttons; the report is locked to
         their own end-of-shift for today (enforced server-side in
         ReportRequest::prepareForValidation).
         ============================================================ --}}
    <form method="GET" action="{{ route('reports.index') }}"
          x-data="{
              report: '{{ $reportKey }}',
              period: '{{ $filters['period'] }}',
              pickedDate: '{{ $filters['date']->toDateString() }}',

              get resolvedRangeLabel() {
                  if (! this.pickedDate) return '';
                  const d = new Date(this.pickedDate + 'T00:00:00');
                  const fmt = (date) => date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

                  if (this.period === 'month') {
                      const start = new Date(d.getFullYear(), d.getMonth(), 1);
                      const end = new Date(d.getFullYear(), d.getMonth() + 1, 0);
                      return 'Month of ' + start.toLocaleDateString('en-US', { month: 'long', year: 'numeric' }) +
                             ' (' + fmt(start) + ' – ' + fmt(end) + ')';
                  }

                  const day = d.getDay() === 0 ? 7 : d.getDay();
                  const start = new Date(d);
                  start.setDate(d.getDate() - day + 1);
                  const end = new Date(start);
                  end.setDate(start.getDate() + 6);

                  return 'Week of ' + start.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) +
                         ' – ' + fmt(end);
              },
          }"
          class="mb-5">

        {{-- Flex row: all inputs and buttons on one line --}}
        <div class="flex flex-nowrap items-end gap-3 overflow-x-auto pb-1">

            @unless ($isCashier)
                <div class="min-w-[10rem] shrink-0">
                    <label class="{{ $label }}">Report</label>
                    <select name="report" x-model="report" @change="$el.form.submit()" class="{{ $select }}">
                        @foreach ($reportOptions as $value => $text)
                            <option value="{{ $value }}" class="{{ $option }}">{{ $text }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="report !== 'shift'" class="min-w-[8rem] shrink-0">
                    <label class="{{ $label }}">Period</label>
                    <select name="period" x-model="period" @change="$el.form.submit()" class="{{ $select }}">
                        <option value="week" class="{{ $option }}">Weekly</option>
                        <option value="month" class="{{ $option }}">Monthly</option>
                    </select>
                </div>
            @endunless

            {{-- Date is admin-only. A cashier's report is always their
                 own shift for today — the server enforces this, and
                 hiding the input keeps the intent obvious. --}}
            @unless ($isCashier)
                <div class="shrink-0">
                    <label class="{{ $label }}">Date</label>
                    <input type="date" name="date" x-model="pickedDate" @change="$el.form.submit()" class="{{ $input }}">
                </div>
            @endunless

            @unless ($isCashier)
                <div x-show="report === 'shift'" class="min-w-[10rem] shrink-0">
                    <label class="{{ $label }}">Cashier</label>
                    <select name="cashier_id" @change="$el.form.submit()" class="{{ $select }}">
                        <option value="" class="{{ $option }}">All Staff</option>
                        @foreach ($staff as $person)
                            <option value="{{ $person->user_id }}" class="{{ $option }}" {{ (int) $filters['cashier_id'] === $person->user_id ? 'selected' : '' }}>{{ $person->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endunless

            {{-- Spacer pushes exports to the far right --}}
            <div class="flex-1 min-w-[1rem]"></div>

            {{-- Exports --}}
            <a href="{{ route('reports.export', ['format' => 'pdf'] + $exportQuery) }}" class="{{ $button }} shrink-0">Export PDF</a>
            @unless ($isCashier)
                <a href="{{ route('reports.export', ['format' => 'xlsx'] + $exportQuery) }}" class="{{ $button }} shrink-0">Export Excel</a>
            @endunless
        </div>

        {{-- Resolved range caption below the row. Hidden for shift
             reports (the date is self-evident from the header) and
             hidden entirely for cashiers, whose report is always
             today. --}}
        <p x-show="report !== 'shift'" x-cloak
           class="text-xs text-woku-muted mt-2"
           x-text="resolvedRangeLabel"></p>
    </form>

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
        <div class="px-5 py-3 border-b border-black/10 dark:border-white/10 bg-woku-bg dark:bg-white/5 flex items-center justify-between">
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
                       class="shrink-0 text-xs font-medium text-woku-muted dark:text-white/70 hover:text-woku-red transition">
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