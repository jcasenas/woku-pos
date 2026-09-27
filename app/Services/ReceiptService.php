<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns an order into a plain-array receipt (printed through the browser,
 * so any printer installed on the computer works) and finds orders for the
 * Receipts list.
 *
 * Each block (totals, payment, discount) carries a `type` for each value
 * so the view knows whether to format it as money, text, or nothing at all.
 * Without that, the GCash reference number was getting a ₱ prefix because
 * the view formatted every payment value as currency.
 */
class ReceiptService
{
    private const DISCOUNTS = ['senior' => 'Senior Citizen', 'pwd' => 'PWD'];

    /**
     * Orders for the Receipts list. Both filters apply together: the date
     * restricts to that day, and a search narrows by order number within it.
     * Because order numbers are date-prefixed (YYYYMMDD-####), a search is
     * only meaningful inside a date, so both are always in play.
     * Cashiers only ever see their own (enforced by the caller).
     */
    public function orders(?string $date, ?string $search, ?int $cashierId): Builder
    {
        return Order::with('cashier')
            ->withSum('items', 'quantity')
            ->when($cashierId, fn ($query) => $query->where('cashier_id', $cashierId))
            ->when(filled($search), fn ($query) => $query->where('order_number', 'like', '%'.trim($search).'%'))
            ->when(filled($date), fn ($query) => $query->whereDate('created_at', $date))
            ->latest('order_id');
    }

    public function build(Order $order): array
    {
        $order->loadMissing('items.menuItem', 'items.toppings', 'cashier');

        $lines = $order->items->map(fn ($item) => [
            'qty' => (int) $item->quantity,
            'name' => $item->menuItem->menu_name,
            'toppings' => $item->toppings->isEmpty() ? null : $item->toppings->pluck('topping_name')->implode(' + '),
            'unit_price' => (float) $item->unit_price,
            'total' => (float) $item->line_total,
        ])->all();

        $totals = [
            ['Subtotal', (float) $order->subtotal, 'money'],
        ];

        if ($order->hasDiscount()) {
            $label = (self::DISCOUNTS[$order->discount_type] ?? 'Discount') . ' Discount';
            $totals[] = [$label, -(float) $order->discount_amount, 'money'];
        }

        $totals[] = ['TOTAL', (float) $order->total, 'money'];

        $payment = $order->isCash()
            ? [
                ['Cash', (float) $order->amount_tendered, 'money'],
                ['Change', (float) $order->change_due, 'money'],
            ]
            : [
                ['GCash', (float) $order->total, 'money'],
                ['Ref. No.', $order->gcash_trans_no, 'text'],
            ];

        $discount = $order->hasDiscount()
            ? [
                ['Discount', self::DISCOUNTS[$order->discount_type] ?? 'Discount', 'text'],
                ['Cardholder', $order->dc_name ?: '—', 'text'],
                ['ID Number', $order->dc_id_number ?: '—', 'text'],
            ]
            : [];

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
            ],
            'discount' => $discount,
            'lines' => $lines,
            'totals' => $totals,
            'payment' => $payment,
            'footer' => config('receipt.footer'),
            'width' => config('receipt.width') >= 70 ? 80 : 58,
        ];
    }
}