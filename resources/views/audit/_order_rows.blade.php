@php
    $methods = ['cash' => 'Cash', 'gcash' => 'GCash'];
@endphp

<tbody id="audit-orders-rows">
    @forelse ($rows as $order)
        <tr class="border-b border-black/5 dark:border-white/5 last:border-0">
            <td class="px-4 py-3 font-medium">
                #{{ $order->order_number }}
                @if ($order->order_status !== 'completed')
                    <span class="ml-1.5 woku-badge-danger">Voided</span>
                @endif
            </td>
            <td class="px-4 py-3 text-woku-muted">{{ $order->created_at->format('M j, g:i A') }}</td>
            <td class="px-4 py-3 text-right">{{ (int) $order->items_sum_quantity }}</td>
            <td class="px-4 py-3 text-woku-muted">{{ $methods[$order->payment_method] ?? $order->payment_method }}</td>
            <td class="px-4 py-3 text-right font-medium">₱{{ number_format($order->total, 2) }}</td>
            <td class="px-4 py-3 text-right whitespace-nowrap">
                <div class="inline-flex items-center gap-1.5">
                    <a href="{{ route('receipts.show', $order) }}" class="woku-btn-neutral">View Receipt</a>
                    @if ($order->order_status === 'completed')
                        <button type="button"
                                @click="$dispatch('open-void', {
                                    id: {{ $order->order_id }},
                                    number: '{{ $order->order_number }}',
                                    total: '₱{{ number_format((float) $order->total, 2) }}',
                                })"
                                class="woku-btn-danger">
                            Void
                        </button>
                    @endif
                </div>
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="6" class="px-4 py-8 text-center text-woku-muted">
                @if (filled($search ?? null))
                    No orders on this date match &ldquo;{{ $search }}&rdquo;.
                @else
                    No orders on this date.
                @endif
            </td>
        </tr>
    @endforelse
</tbody>