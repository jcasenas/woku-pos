<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns an order into a receipt (plain arrays, like the reports) and finds
 * orders for the Receipts list. The receipt page prints it through the browser,
 * so any printer installed on the computer works. Direct thermal (ESC/POS)
 * printing can be added later without changing this data.
 */
class ReceiptService
{
    private const DISCOUNTS = ['senior' => 'Senior Citizen Discount', 'pwd' => 'PWD Discount'];

    /**
     * Orders for the Receipts list: one day, or every day when searching by number.
     * Cashiers only ever see their own.
     */
    public function orders(?string $date, ?string $search, ?int $cashierId): Builder
    {
        return Order::with('cashier')
            ->withSum('orderItems', 'quantity')
            ->when($cashierId, fn ($query) => $query->where('cashier_id', $cashierId))
            ->when(filled($search), fn ($query) => $query->where('order_number', 'like', '%'.trim($search).'%'))
            ->when(blank($search) && filled($date), fn ($query) => $query->whereDate('created_at', $date))
            ->latest('order_id');
    }

    public function build(Order $order): array
    {
        $order->loadMissing('orderItems.menuItem', 'orderItems.toppings', 'cashier');

        $lines = $order->orderItems->map(fn ($item) => [
            'qty' => (int) $item->quantity,
            'name' => $item->menuItem->menu_name,
            // A cup can have a base topping, an extra, both, or neither
            'topping' => $item->toppings->isEmpty() ? null : $item->toppings->pluck('topping_name')->implode(' + '),
            'unit_price' => (float) $item->unit_price,
            'total' => (float) $item->line_total,
        ])->all();

        $totals = [['Subtotal', (float) $order->subtotal]];
        if ($order->discount_type !== 'none') {
            $totals[] = [self::DISCOUNTS[$order->discount_type] ?? 'Discount', -(float) $order->discount_amount];
        }
        $totals[] = ['TOTAL', (float) $order->total];

        $payment = $order->payment_method === 'cash'
            ? [['Cash', (float) $order->amount_tendered], ['Change', (float) $order->change_amount]]
            : [['GCash', (float) $order->total]];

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
                'voided' => $order->status !== 'completed',
            ],
            'lines' => $lines,
            'totals' => $totals,
            'payment' => $payment,
            'footer' => config('receipt.footer'),
            'width' => config('receipt.width') >= 70 ? 80 : 58,
        ];
    }
}
