<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Topping;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Disposables consumed automatically for every cup sold — these are
     * fixed per sale, not customer discretion. Tissue, Soy Sauce, Calamansi,
     * Sweet Chili, etc. are deliberately NOT here: those are customer-choice
     * condiments, tracked in `ingredients` for restocking purposes only, and
     * never auto-decremented against an order.
     */
    public const DISPOSABLES_PER_CUP = ['Spork', 'Packaging'];

    /**
     * @param  array{
     *     discount_type: string,
     *     payment_method: string,
     *     amount_tendered?: float|null,
     *     items: array<int, array{menu_item_id:int, topping_id:?int, quantity:int}>
     * }  $data
     */
    public function createOrder(array $data, int $cashierId): Order
    {
        return DB::transaction(function () use ($data, $cashierId) {
            $menuItemIds = collect($data['items'])->pluck('menu_item_id')->unique();

            $menuItems = MenuItem::with('menuItemIngredients')
                ->whereIn('id', $menuItemIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            $toppingIds = collect($data['items'])->pluck('topping_id')->filter()->unique();

            $toppings = Topping::with('toppingIngredients')
                ->whereIn('id', $toppingIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            $lineItems = [];
            $subtotal = 0.0;
            $ingredientUsage = []; // ingredient_id => quantity to decrement
            $countedUsage = []; // counted product (menu_item_id) => units to decrement
            $madeToOrderCups = 0; // cups that get a Spork and Packaging

            foreach ($data['items'] as $line) {
                $menuItem = $menuItems->get($line['menu_item_id']);
                if (! $menuItem) {
                    throw ValidationException::withMessages(['items' => "Menu item #{$line['menu_item_id']} is unavailable."]);
                }

                $quantity = (int) $line['quantity'];

                $topping = null;
                if (! empty($line['topping_id'])) {
                    if (! $menuItem->has_toppings) {
                        throw ValidationException::withMessages(['items' => "{$menuItem->name} does not take toppings."]);
                    }
                    $topping = $toppings->get($line['topping_id']);
                    if (! $topping) {
                        throw ValidationException::withMessages(['items' => 'Selected topping is unavailable.']);
                    }
                }

                // Any topping bumps price to the flat "w/ toppings" tier —
                // the topping's own `price` column is not added on top here.
                // (It exists for a possible future standalone topping sale,
                // which the current schema doesn't support.)
                $unitPrice = (float) ($topping
                    ? ($menuItem->price_with_toppings ?? $menuItem->base_price)
                    : $menuItem->base_price);

                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;

                $lineItems[] = [
                    'menu_item_id' => $menuItem->id,
                    'topping_id' => $topping?->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];

                if ($menuItem->isCounted()) {
                    // Bought ready-made (canned drinks): just count the units down.
                    // No recipe, no Spork, no Packaging.
                    $countedUsage[$menuItem->id] = ($countedUsage[$menuItem->id] ?? 0) + $quantity;
                    continue;
                }

                $madeToOrderCups += $quantity;

                foreach ($menuItem->menuItemIngredients as $recipeLine) {
                    $ingredientUsage[$recipeLine->ingredient_id] =
                        ($ingredientUsage[$recipeLine->ingredient_id] ?? 0)
                        + $recipeLine->quantity_per_cup * $quantity;
                }

                if ($topping) {
                    foreach ($topping->toppingIngredients as $recipeLine) {
                        $ingredientUsage[$recipeLine->ingredient_id] =
                            ($ingredientUsage[$recipeLine->ingredient_id] ?? 0)
                            + $recipeLine->quantity_per_serving * $quantity;
                    }
                }
            }

            $this->addDisposables($ingredientUsage, $madeToOrderCups);

            [$discountAmount, $total] = $this->applyDiscount($subtotal, $data['discount_type']);

            $amountTendered = null;
            $changeAmount = null;

            if ($data['payment_method'] === 'cash') {
                $amountTendered = (float) ($data['amount_tendered'] ?? 0);
                if ($amountTendered < $total) {
                    throw ValidationException::withMessages([
                        'amount_tendered' => 'Amount tendered (₱'.number_format($amountTendered, 2).') is less than the total due (₱'.number_format($total, 2).').',
                    ]);
                }
                $changeAmount = round($amountTendered - $total, 2);
            }

            // Throws InsufficientStockException before anything is written
            // if any ingredient would go negative.
            $this->decrementIngredients($ingredientUsage);
            $this->decrementProducts($countedUsage);

            $order = Order::create([
                'order_number' => Order::nextOrderNumber(),
                'cashier_id' => $cashierId,
                'discount_type' => $data['discount_type'],
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $discountAmount,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'amount_tendered' => $amountTendered,
                'change_amount' => $changeAmount,
                'status' => 'completed',
            ]);

            foreach ($lineItems as $item) {
                $order->orderItems()->create($item);
            }

            AuditLog::record($cashierId, 'order.created', "Order #{$order->order_number}, ₱".number_format($total, 2).' ('.$data['payment_method'].')');

            return $order->load('orderItems.menuItem', 'orderItems.topping');
        });
    }

    /**
     * @return array{0: float, 1: float} [discount_amount, total]
     */
    private function applyDiscount(float $subtotal, string $discountType): array
    {
        if ($discountType === 'none') {
            return [0.0, round($subtotal, 2)];
        }

        // Senior Citizen / PWD discount per RA 9994 & RA 10754: strip the
        // 12% VAT already included in the price, then take 20% off the
        // VAT-exempt amount.
        $vatExemptSale = round($subtotal / 1.12, 2);
        $discount = round($vatExemptSale * 0.20, 2);
        $total = round($vatExemptSale - $discount, 2);
        $totalSavings = round($subtotal - $total, 2);

        return [$totalSavings, $total];
    }

    private function addDisposables(array &$usage, int $totalCups): void
    {
        if ($totalCups < 1) {
            return;
        }

        $disposables = Ingredient::whereIn('name', self::DISPOSABLES_PER_CUP)->get()->keyBy('name');

        foreach (self::DISPOSABLES_PER_CUP as $name) {
            if ($ingredient = $disposables->get($name)) {
                $usage[$ingredient->id] = ($usage[$ingredient->id] ?? 0) + $totalCups;
            }
        }
    }

    /**
     * @param  array<int, int>  $usage  counted menu_item_id => units to decrement
     */
    private function decrementProducts(array $usage): void
    {
        if (empty($usage)) {
            return;
        }

        $products = MenuItem::whereIn('id', array_keys($usage))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($usage as $menuItemId => $units) {
            $product = $products->get($menuItemId);

            if ($product && $product->quantity_on_hand < $units) {
                throw new InsufficientStockException(
                    "Not enough {$product->name} in stock to complete this order."
                );
            }
        }

        foreach ($usage as $menuItemId => $units) {
            MenuItem::where('id', $menuItemId)->decrement('quantity_on_hand', $units);
        }
    }

    /**
     * @param  array<int, float>  $usage  ingredient_id => quantity to decrement
     */
    private function decrementIngredients(array $usage): void
    {
        if (empty($usage)) {
            return;
        }

        $ingredients = Ingredient::whereIn('id', array_keys($usage))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($usage as $ingredientId => $qty) {
            $ingredient = $ingredients->get($ingredientId);

            if ($ingredient && (float) $ingredient->quantity_on_hand < $qty) {
                throw new InsufficientStockException(
                    "Not enough {$ingredient->name} in stock to complete this order."
                );
            }
        }

        foreach ($usage as $ingredientId => $qty) {
            Ingredient::where('id', $ingredientId)->decrement('quantity_on_hand', $qty);
        }
    }
}