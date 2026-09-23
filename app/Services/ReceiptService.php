<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns an order into a plain-array receipt (printed through the browser,
 * so any printer installed on the computer works) and finds orders for the
 * Receipts list.
 */
class ReceiptService
{
    private const DISCOUNTS = ['senior' => 'Senior Citizen Discount', 'pwd' => 'PWD Discount'];

    /**
     * Orders for the Receipts list: one day, or every day when searching by
     * number. Cashiers only ever see their own (enforced by the caller).
     */
    public function orders(?string $date, ?string $search, ?int $cashierId): Builder
    {
        return Order::with('cashier')
            ->withSum('items', 'quantity')
            ->when($cashierId, fn ($query) => $query->where('cashier_id', $cashierId))
            ->when(filled($search), fn ($query) => $query->where('order_number', 'like', '%'.trim($search).'%'))
            ->when(blank($search) && filled($date), fn ($query) => $query->whereDate('created_at', $date))
            ->latest('order_id');
    }

    public function build(Order $order): array
    {
        $order->loadMissing('items.menuItem', 'items.toppings', 'cashier');

        $lines = $order->items->map(fn ($item) => [
            'qty' => (int) $item->quantity,
            'name' => $item->menuItem->menu_name,
            // A cup can carry a base topping, an extra, both, or neither
            'toppings' => $item->toppings->isEmpty() ? null : $item->toppings->pluck('topping_name')->implode(' + '),
            'unit_price' => (float) $item->unit_price,
            'total' => (float) $item->line_total,
        ])->all();

        $totals = [['Subtotal', (float) $order->subtotal]];
        if ($order->hasDiscount()) {
            $totals[] = [self::DISCOUNTS[$order->discount_type] ?? 'Discount', -(float) $order->discount_amount];
        }
        $totals[] = ['TOTAL', (float) $order->total];

        $payment = $order->isCash()
            ? [['Cash', (float) $order->amount_tendered], ['Change', (float) $order->change_due]]
            : [['GCash', (float) $order->total], ['Ref. No.', $order->gcash_trans_no]];

        return [
            'business' => [
                'name' => config('receipt.name'),
                'lines' => array_values(array_filter([config('receipt.address'), config('receipt.contact')])),
            ],
            'order' => [
                'id' => $order->order_id,
                'number' => $order->order_number,
                'date' => $order->created_at->format('M j, Y'),
                'time' => $order->created_at->format('g:i A'),
                'cashier' => $order->cashier->name ?? '—',
                'voided' => $order->isVoided(),
                'discount_holder' => $order->hasDiscount() ? "{$order->dc_name} ({$order->dc_id_number})" : null,
            ],
            'lines' => $lines,
            'totals' => $totals,
            'payment' => $payment,
            'footer' => config('receipt.footer'),
            'width' => config('receipt.width') >= 70 ? 80 : 58,
        ];
    }
}
