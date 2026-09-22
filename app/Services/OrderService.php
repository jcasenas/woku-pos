<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Topping;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Disposables consumed automatically for every made-to-order cup sold —
     * these are fixed per sale, not customer discretion. Tissue, Soy Sauce,
     * Calamansi, Sweet Chili, etc. are deliberately NOT here: those are
     * customer-choice condiments, tracked in `ingredients` for restocking
     * purposes only, and never auto-decremented against an order. Canned
     * drinks don't get these either — see StockAvailability::buildMenuRecipes().
     */
    public const DISPOSABLES_PER_CUP = ['Spork', 'Packaging'];

    /**
     * @param  array{
     *     discount_type: string,
     *     payment_method: string,
     *     amount_tendered?: float|null,
     *     items: array<int, array{menu_item_id:int, topping_ids?:array<int,int>, quantity:int}>
     * }  $data
     */
    public function createOrder(array $data, int $cashierId): Order
    {
        return DB::transaction(function () use ($data, $cashierId) {
            $menuItemIds = collect($data['items'])->pluck('menu_item_id')->unique();

            $menuItems = MenuItem::with('menuItemIngredients')
                ->whereIn('menu_item_id', $menuItemIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('menu_item_id');

            $toppingIds = collect($data['items'])->pluck('topping_ids')->flatten()->filter()->unique();

            $toppings = Topping::with('toppingIngredients')
                ->whereIn('topping_id', $toppingIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('topping_id');

            $lineItems = [];
            $subtotal = 0.0;
            $ingredientUsage = []; // ingredient_id => quantity to decrement
            $madeToOrderCups = 0; // cups that get a Spork and Packaging

            foreach ($data['items'] as $line) {
                $menuItem = $menuItems->get($line['menu_item_id']);
                if (! $menuItem) {
                    throw ValidationException::withMessages(['items' => "Menu item #{$line['menu_item_id']} is unavailable."]);
                }

                $quantity = (int) $line['quantity'];

                // At most one 'base' topping (Siomai or Lumpia) and one 'extra' (Egg) per cup.
                $selected = collect($line['topping_ids'] ?? [])->filter()->map(fn ($id) => $toppings->get($id));

                if ($selected->contains(null)) {
                    throw ValidationException::withMessages(['items' => 'Selected topping is unavailable.']);
                }

                if ($selected->isNotEmpty() && ! $menuItem->has_toppings) {
                    throw ValidationException::withMessages(['items' => "{$menuItem->menu_name} does not take toppings."]);
                }

                if ($selected->where('topping_type', 'base')->count() > 1) {
                    throw ValidationException::withMessages(['items' => 'Only one base topping (Siomai or Lumpia) per cup.']);
                }
                if ($selected->where('topping_type', 'extra')->count() > 1) {
                    throw ValidationException::withMessages(['items' => 'Only one extra topping per cup.']);
                }

                $base = $selected->first(fn ($t) => $t->isBase());
                $extra = $selected->first(fn ($t) => $t->isExtra());

                // A base topping bumps the price to the flat "w/ toppings" tier (its own
                // `price` column is baked into that tier, per the seed data — 0.00). An
                // extra topping (Egg) is added on top at its own price.
                $unitPrice = (float) ($base ? ($menuItem->price_with_toppings ?? $menuItem->base_price) : $menuItem->base_price);
                $unitPrice += $extra ? (float) $extra->price : 0.0;

                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;

                $lineItems[] = [
                    'menu_item_id' => $menuItem->menu_item_id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'toppings' => array_values(array_filter([
                        $base ? ['topping_id' => $base->topping_id, 'price' => 0] : null,
                        $extra ? ['topping_id' => $extra->topping_id, 'price' => (float) $extra->price] : null,
                    ])),
                ];

                $madeToOrderCups += $quantity;

                foreach ($menuItem->menuItemIngredients as $recipeLine) {
                    $ingredientUsage[$recipeLine->ingredient_id] =
                        ($ingredientUsage[$recipeLine->ingredient_id] ?? 0)
                        + $recipeLine->estimate_portion * $quantity;
                }

                foreach ($selected as $topping) {
                    foreach ($topping->toppingIngredients as $recipeLine) {
                        $ingredientUsage[$recipeLine->ingredient_id] =
                            ($ingredientUsage[$recipeLine->ingredient_id] ?? 0)
                            + $recipeLine->estimate_portion * $quantity;
                    }
                }
            }

            $this->addDisposables($ingredientUsage, $menuItems, $data['items']);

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
                $orderItem = $order->orderItems()->create([
                    'menu_item_id' => $item['menu_item_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ]);

                foreach ($item['toppings'] as $topping) {
                    $orderItem->orderItemToppings()->create($topping);
                }
            }

            AuditLog::record($cashierId, 'order.created', "Order #{$order->order_number}, ₱".number_format($total, 2).' ('.$data['payment_method'].')');

            return $order->load('orderItems.menuItem', 'orderItems.toppings');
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

    /**
     * Adds Spork + Packaging for every made-to-order cup. Canned drinks don't
     * get one — same rule as StockAvailability::buildMenuRecipes().
     *
     * @param  Collection<int, MenuItem>  $menuItems
     * @param  array<int, array{menu_item_id:int, quantity:int}>  $items
     */
    private function addDisposables(array &$usage, Collection $menuItems, array $items): void
    {
        $cups = 0;
        foreach ($items as $line) {
            $menuItem = $menuItems->get($line['menu_item_id']);
            if ($menuItem && $menuItem->category !== 'canned_drink') {
                $cups += (int) $line['quantity'];
            }
        }

        if ($cups < 1) {
            return;
        }

        $disposables = Ingredient::whereIn('ingredient_name', self::DISPOSABLES_PER_CUP)->get()->keyBy('ingredient_name');

        foreach (self::DISPOSABLES_PER_CUP as $name) {
            if ($ingredient = $disposables->get($name)) {
                $usage[$ingredient->ingredient_id] = ($usage[$ingredient->ingredient_id] ?? 0) + $cups;
            }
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
            Ingredient::where('ingredient_id', $ingredientId)->decrement('current_stock', $qty);
        }
    }
}
