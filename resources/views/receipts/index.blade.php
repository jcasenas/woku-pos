<x-app-layout>
    <x-slot name="header">Receipts</x-slot>

    @php
        $isCashier = auth()->user()->isCashier();
        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';
        $primary = 'inline-flex h-10 shrink-0 items-center gap-1.5 whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-woku-cream transition';
        $iconLink = 'inline-flex items-center justify-center w-8 h-8 rounded-lg text-woku-muted dark:text-woku-cream/70 hover:text-woku-red hover:bg-black/5 dark:hover:bg-white/5 transition';
        $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];
    @endphp

    {{-- Filters: both fields auto-submit --}}
    <form method="GET" action="{{ route('receipts.index') }}"
          class="{{ $card }} p-4 mb-5 flex flex-wrap items-end gap-3" x-data>
        <div>
            <label class="{{ $label }}">Date</label>
            <input type="date" name="date" value="{{ $date }}" class="{{ $input }}"
                   @change="$el.form.submit()">
        </div>
        <div>
            <label class="{{ $label }}">Order No.</label>
            <input type="text" name="q" value="{{ $search }}" placeholder="Search order number"
                   class="{{ $input }}"
                   @input.debounce.500ms="$el.form.submit()">
        </div>
        <a href="{{ route('receipts.print', array_filter(['date' => $date, 'q' => $search])) }}"
           class="{{ $primary }}">
            <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                <path d="M6 14h12v8H6z"/>
            </svg>
            Print Receipts
        </a>
    </form>

    <div class="{{ $card }} overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-woku-muted border-b border-black/5 dark:border-white/5">
                    <th class="px-4 py-3 font-medium">Order No.</th>
                    <th class="px-4 py-3 font-medium">Date &amp; Time</th>
                    @unless ($isCashier)
                        <th class="px-4 py-3 font-medium">Cashier</th>
                    @endunless
                    <th class="px-4 py-3 font-medium text-right">Cups</th>
                    <th class="px-4 py-3 font-medium">Payment</th>
                    <th class="px-4 py-3 font-medium text-right">Total</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
                        <td class="px-4 py-3 font-medium">
                            #{{ $order->order_number }}
                            @if ($order->order_status !== 'completed')
                                <span class="ml-1.5 text-[10px] uppercase tracking-wide px-1.5 py-0.5 rounded bg-red-50 text-woku-red">Voided</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-woku-muted">{{ $order->created_at->format('M j, g:i A') }}</td>
                        @unless ($isCashier)
                            <td class="px-4 py-3 text-woku-muted">{{ $order->cashier->name ?? '—' }}</td>
                        @endunless
                        <td class="px-4 py-3 text-right">{{ (int) $order->items_sum_quantity }}</td>
                        <td class="px-4 py-3 text-woku-muted">{{ $methods[$order->payment_method] ?? $order->payment_method }}</td>
                        <td class="px-4 py-3 text-right font-medium">₱{{ number_format($order->total, 2) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('receipts.show', $order) }}" class="{{ $iconLink }} mr-1" title="View" aria-label="View receipt">
                                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </a>
                            <a href="{{ route('receipts.show', ['order' => $order, 'print' => 1]) }}" class="{{ $iconLink }}" title="Print" aria-label="Print receipt">
                                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                                    <path d="M6 14h12v8H6z"/>
                                </svg>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $isCashier ? 6 : 7 }}" class="px-4 py-8 text-center text-woku-muted">No receipts found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $orders->links() }}</div>
</x-app-layout>