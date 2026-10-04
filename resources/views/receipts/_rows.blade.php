@php
    $isCashier = auth()->user()->isCashier();

    // Text pills for all three row actions. Grey for the safe pair
    // (View, Print), red for Void. Matches the woku-btn-* classes used
    // elsewhere in the app so a "Void" here looks like a "Void" on the
    // Audit page.
    $btn = 'woku-btn-neutral';
    $void = 'woku-btn-danger';

    $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];
@endphp

<tbody id="receipts-rows">
    @forelse ($orders as $order)
        <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
            <td class="px-4 py-3 font-medium">
                #{{ $order->order_number }}
                @if ($order->order_status !== 'completed')
                    <span class="ml-1.5 woku-badge-danger">Voided</span>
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
                <div class="inline-flex items-center gap-1.5">
                    <a href="{{ route('receipts.show', $order) }}" class="{{ $btn }}">View</a>

                    {{-- Print is only offered on completed orders. Voided receipts
                         can still be viewed by admins (for reconciliation) but
                         should not be reprinted accidentally. --}}
                    @if ($order->order_status === 'completed')
                        <a href="{{ route('receipts.show', ['order' => $order, 'print' => 1]) }}" class="{{ $btn }}">Print</a>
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
                                class="{{ $void }}">
                            Void
                        </button>
                    @endif
                </div>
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