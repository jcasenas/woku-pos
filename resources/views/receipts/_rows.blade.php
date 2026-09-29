@php
    $isCashier = auth()->user()->isCashier();
    $iconLink = 'inline-flex items-center justify-center w-8 h-8 rounded-lg text-woku-muted dark:text-white/70 hover:text-woku-red hover:bg-black/5 dark:hover:bg-white/5 transition';
    $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];
@endphp

<tbody id="receipts-rows">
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
                {{-- Print is only offered on completed orders. Voided receipts
                     can still be viewed by admins (for reconciliation) but
                     should not be reprinted accidentally. --}}
                @if ($order->order_status === 'completed')
                    <a href="{{ route('receipts.show', ['order' => $order, 'print' => 1]) }}" class="{{ $iconLink }}" title="Print" aria-label="Print receipt">
                        <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                            <path d="M6 14h12v8H6z"/>
                        </svg>
                    </a>
                @endif

                {{-- Void: cashiers see this on their own completed orders.
                     Requires admin credentials to actually go through. --}}
                @if ($order->order_status === 'completed' && auth()->id() === $order->cashier_id)
                    <button type="button"
                            @click="$dispatch('open-void', {
                                id: {{ $order->order_id }},
                                number: '{{ $order->order_number }}',
                                total: '₱{{ number_format((float) $order->total, 2) }}',
                            })"
                            class="{{ $iconLink }} ml-1"
                            title="Void order" aria-label="Void order">
                        <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M9 9l6 6M15 9l-6 6"/>
                        </svg>
                    </button>
                @endif
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="{{ $isCashier ? 6 : 7 }}" class="px-4 py-8 text-center text-woku-muted">
                @if (filled($search))
                    No receipts on this date match &ldquo;{{ $search }}&rdquo;.
                @else
                    No receipts found on this date.
                @endif
            </td>
        </tr>
    @endforelse
</tbody>