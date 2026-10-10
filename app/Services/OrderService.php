<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Topping;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The full sale flow: price it, validate the topping combo rule, decrement
 * stock, and write the order.
 *
 * Ingredient decrement note: disposables (cup, lid, spoon, bag) are NOT
 * handled specially here — they're seeded as ordinary rows in
 * menu_item_ingredients (see MenuItemIngredientSeeder), so decrementing a
 * menu item's linked ingredients covers them automatically. Only cooking
 * oil, soy sauce, calamansi, and sweet chili are deliberately left
 * unlinked (customer-preference condiments, out of decrement scope).
 *
 * Discount note: the stall is not VAT-registered and prices do not include
 * VAT. Senior and PWD discounts are therefore a flat 20% off the subtotal —
 * no VAT stripping, no VAT-exempt sale line on the receipt.
 *
 * Ledger note: every decrement writes a stock_out row into
 * inventory_transactions with order_id pointing at the sale. This is what
 * the Inventory Report reads to compute daily movement, and it's what
 * NativePHP/cloud sync will eventually reconcile against.
 *
 * Availability note: an archived ingredient anywhere in a product's
 * recipe makes the product unorderable. The POS filters those products
 * out of the UI, but this service re-checks before writing anything —
 * defense in depth against a crafted request.
 */
class OrderService
{
    /**
     * @param  array{
     *     discount_type: string,
     *     dc_name?: ?string,
     *     dc_id_number?: ?string,
     *     payment_method: string,
     *     amount_tendered?: float|null,
     *     gcash_trans_no?: ?string,
     *     items: array<int, array{menu_item_id:int, topping_ids?:array<int,int>, quantity:int}>
     * }  $data
     */
    public function createOrder(array $data, User $cashier): Order
    {
        return DB::transaction(function () use ($data, $cashier) {
            $menuItemIds = collect($data['items'])->pluck('menu_item_id')->unique();

            $menuItems = MenuItem::with('ingredients')
                ->whereIn('menu_item_id', $menuItemIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('menu_item_id');

            $toppingIds = collect($data['items'])->pluck('topping_ids')->flatten()->filter()->unique();

            $toppings = Topping::with('ingredients')
                ->whereIn('topping_id', $toppingIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('topping_id');

            $lineItems = [];
            $subtotal = 0.0;
            $ingredientUsage = [];

            foreach ($data['items'] as $line) {
                $menuItem = $menuItems->get($line['menu_item_id']);
                if (! $menuItem) {
                    throw ValidationException::withMessages(['items' => "Menu item #{$line['menu_item_id']} is unavailable."]);
                }

                // Defense in depth: the POS hides products whose recipe
                // contains an archived ingredient, but re-check here so a
                // crafted POST can't slip one through.
                if ($menuItem->ingredients->contains(fn ($ing) => ! $ing->is_active)) {
                    throw ValidationException::withMessages([
                        'items' => "{$menuItem->menu_name} uses an ingredient that is no longer stocked and cannot be ordered.",
                    ]);
                }

                $quantity = (int) $line['quantity'];

                $selected = collect($line['topping_ids'] ?? [])->filter()->map(fn ($id) => $toppings->get($id));

                if ($selected->contains(null)) {
                    throw ValidationException::withMessages(['items' => 'Selected topping is unavailable.']);
                }

                // Same check for toppings — a topping whose ingredient
                // was archived can't be added.
                foreach ($selected as $topping) {
                    if ($topping->ingredients->contains(fn ($ing) => ! $ing->is_active)) {
                        throw ValidationException::withMessages([
                            'items' => "The {$topping->topping_name} topping uses an ingredient that is no longer stocked and cannot be added.",
                        ]);
                    }
                }

                if ($selected->isNotEmpty() && ! $menuItem->has_toppings) {
                    throw ValidationException::withMessages(['items' => "{$menuItem->menu_name} does not take toppings."]);
                }

                if ($selected->where('topping_type', 'base')->count() > 1) {
                    throw ValidationException::withMessages(['items' => 'Only one base topping per cup.']);
                }
                if ($selected->where('topping_type', 'extra')->count() > 1) {
                    throw ValidationException::withMessages(['items' => 'Only one extra topping per cup.']);
                }

                $unitPrice = (float) $menuItem->base_price + (float) $selected->sum('price');
                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;

                $lineItems[] = [
                    'menu_item_id' => $menuItem->menu_item_id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'toppings' => $selected->map(fn ($t) => ['topping_id' => $t->topping_id, 'price' => (float) $t->price])->values()->all(),
                ];

                foreach ($menuItem->ingredients as $ingredient) {
                    $portion = (float) $ingredient->pivot->estimate_portion;
                    $ingredientUsage[$ingredient->ingredient_id] = ($ingredientUsage[$ingredient->ingredient_id] ?? 0) + $portion * $quantity;
                }

                foreach ($selected as $topping) {
                    foreach ($topping->ingredients as $ingredient) {
                        $portion = (float) $ingredient->pivot->estimate_portion;
                        $ingredientUsage[$ingredient->ingredient_id] = ($ingredientUsage[$ingredient->ingredient_id] ?? 0) + $portion * $quantity;
                    }
                }
            }

            [$discountAmount, $total] = $this->applyDiscount($subtotal, $data['discount_type']);

            if ($data['discount_type'] !== 'none' && (blank($data['dc_name'] ?? null) || blank($data['dc_id_number'] ?? null))) {
                throw ValidationException::withMessages(['dc_name' => 'Enter the cardholder\'s name and ID number for this discount.']);
            }

            $amountTendered = null;
            $changeDue = null;
            $gcashTransNo = null;

            if ($data['payment_method'] === 'cash') {
                $amountTendered = (float) ($data['amount_tendered'] ?? 0);
                if ($amountTendered < $total) {
                    throw ValidationException::withMessages([
                        'amount_tendered' => 'Amount tendered (₱'.number_format($amountTendered, 2).') is less than the total due (₱'.number_format($total, 2).').',
                    ]);
                }
                $changeDue = round($amountTendered - $total, 2);
            } else {
                if (blank($data['gcash_trans_no'] ?? null)) {
                    throw ValidationException::withMessages(['gcash_trans_no' => 'Enter the GCash reference number.']);
                }
                $gcashTransNo = $data['gcash_trans_no'];
            }

            $order = Order::create([
                'order_number' => Order::nextOrderNumber(),
                'cashier_id' => $cashier->user_id,
                'discount_type' => $data['discount_type'],
                'dc_name' => $data['discount_type'] !== 'none' ? $data['dc_name'] : null,
                'dc_id_number' => $data['discount_type'] !== 'none' ? $data['dc_id_number'] : null,
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $discountAmount,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'gcash_trans_no' => $gcashTransNo,
                'amount_tendered' => $amountTendered,
                'change_due' => $changeDue,
                'order_status' => 'completed',
            ]);

            $this->decrementIngredients($ingredientUsage, $order, $cashier);

            foreach ($lineItems as $item) {
                $orderItem = $order->items()->create([
                    'menu_item_id' => $item['menu_item_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ]);

                foreach ($item['toppings'] as $topping) {
                    $orderItem->orderItemToppings()->create($topping);
                }
            }

            if (! $cashier->isSuperAdmin()) {
                AuditLog::record($cashier->user_id, 'order.created', "Order #{$order->order_number}, ₱".number_format($total, 2).' ('.$data['payment_method'].')');
            }

            return $order->load('items.menuItem', 'items.toppings');
        });
    }

    /**
     * Senior and PWD discounts are a flat 20% off the subtotal.
     *
     * The stall is not VAT-registered and prices do not include VAT, so
     * there is no VAT to strip and no VAT-exempt sale to compute.
     *
     * @return array{0: float, 1: float} [discount_amount, total]
     */
    private function applyDiscount(float $subtotal, string $discountType): array
    {
        if ($discountType === 'none') {
            return [0.0, round($subtotal, 2)];
        }

        $discount = round($subtotal * 0.20, 2);
        $total = round($subtotal - $discount, 2);

        return [$discount, $total];
    }

    /**
     * Decrement stock and write the matching stock_out ledger rows.
     *
     * The validation pass locks the ingredient rows and checks that each
     * one has enough on hand before any writes happen, so a partially
     * fulfilled order can't happen. The decrement and the ledger write
     * then happen in the same loop, in the same transaction. If anything
     * throws, the whole sale rolls back.
     *
     * @param  array<int, float>  $usage   ingredient_id => quantity to decrement
     * @param  Order              $order   the sale that caused the usage
     * @param  User               $cashier the account ringing the sale
     */
    private function decrementIngredients(array $usage, Order $order, User $cashier): void
    {
        if (empty($usage)) {
            return;
        }

        $ingredients = Ingredient::whereIn('ingredient_id', array_keys($usage))
            ->lockForUpdate()
            ->get()
            ->keyBy('ingredient_id');

        foreach ($usage as $ingredientId => $qty) {
            $ingredient = $ingredients->get($ingredientId);

            if ($ingredient && (float) $ingredient->current_stock < $qty) {
                throw new InsufficientStockException(
                    "Not enough {$ingredient->ingredient_name} in stock to complete this order."
                );
            }
        }

        foreach ($usage as $ingredientId => $qty) {
            $ingredient = $ingredients->get($ingredientId);
            if (! $ingredient) {
                continue;
            }

            Ingredient::where('ingredient_id', $ingredientId)->decrement('current_stock', $qty);

            InventoryTransaction::create([
                'ingredient_id'    => $ingredientId,
                'user_id'          => $cashier->user_id,
                'order_id'         => $order->order_id,
                'transaction_date' => today(),
                'quantity'         => $qty,
                'unit'             => $ingredient->unit,
                'transaction_type' => 'stock_out',
                'stock_out_reason' => 'sale',
            ]);
        }
    }
}