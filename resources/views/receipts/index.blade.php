<x-app-layout>
    <x-slot name="header">Receipts</x-slot>

    @php
        $isCashier = auth()->user()->isCashier();
        $input = 'w-full h-10 rounded-lg border border-black/25 dark:border-white/30 bg-white dark:bg-white/5 '
               . 'text-woku-ink dark:text-woku-cream placeholder:text-woku-muted text-sm '
               . 'focus:border-woku-red focus:ring-woku-red';
        $label = 'block text-xs font-medium text-woku-muted uppercase tracking-wide mb-1.5';
        $card = 'bg-white dark:bg-woku-black/40 rounded-2xl border border-black/5 dark:border-white/5';
        $primary = 'inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium '
                 . 'bg-woku-red hover:bg-woku-red-dark text-woku-cream transition';
        $link = 'text-xs text-woku-muted dark:text-woku-cream/70 hover:text-woku-red';
        $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];
    @endphp

    {{-- Filters --}}
    <form method="GET" action="{{ route('receipts.index') }}" class="{{ $card }} p-4 mb-5 flex flex-wrap items-end gap-3"
          style="align-items: flex-end;">
        <div>
            <label class="{{ $label }}">Date</label>
            <input type="date" name="date" value="{{ $date }}" class="{{ $input }}">
        </div>
        <div>
            <label class="{{ $label }}">Order No.</label>
            <input type="text" name="q" value="{{ $search }}" placeholder="Search any date" class="{{ $input }}">
        </div>
        <button type="submit" class="{{ $primary }}">Find Receipts</button>
        <a href="{{ route('receipts.print', array_filter(['date' => $date, 'q' => $search])) }}"
           class="inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 rounded-lg text-sm font-medium border border-black/25 dark:border-white/30 text-woku-muted dark:text-woku-cream/70 hover:text-woku-red">Print Receipts</a>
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
                            <a href="{{ route('receipts.show', $order) }}" class="{{ $link }} mr-3">View</a>
                            <a href="{{ route('receipts.show', ['order' => $order, 'print' => 1]) }}" class="{{ $link }}">Print</a>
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