<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientStockException;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MakesTestData;
use Tests\TestCase;

// UT-03, UT-04, UT-05
class OrderServiceTest extends TestCase
{
    use RefreshDatabase, MakesTestData;

    private function orderData(int $menuItemId, int $qty, array $extra = []): array
    {
        return array_merge([
            'discount_type'   => 'none',
            'payment_method'  => 'cash',
            'amount_tendered' => 1000,
            'items'           => [['menu_item_id' => $menuItemId, 'quantity' => $qty]],
        ], $extra);
    }

    /** UT-03: Senior/PWD discount is a flat 20% of the subtotal. */
    public function test_senior_discount_is_twenty_percent_of_the_subtotal(): void
    {
        $cashier = $this->makeUser('cashier');
        $item    = $this->makeMenuItem(100.00, $this->makeIngredient(100));

        $order = app(OrderService::class)->createOrder(
            $this->orderData($item->menu_item_id, 2, [   // 2 × ₱100 = ₱200
                'discount_type'   => 'senior',
                'dc_name'         => 'Juan Dela Cruz',
                'dc_id_number'    => 'SC-12345',
                'amount_tendered' => 200,
            ]),
            $cashier
        );

        $this->assertSame(200.0, (float) $order->subtotal);
        $this->assertSame(40.0, (float) $order->discount_amount);
        $this->assertSame(160.0, (float) $order->total);
    }

    /** UT-04: change is computed, and a short payment is rejected. */
    public function test_cash_change_is_computed_and_short_payment_is_rejected(): void
    {
        $cashier = $this->makeUser('cashier');
        $item    = $this->makeMenuItem(80.00, $this->makeIngredient(100));
        $service = app(OrderService::class);

        // Total ₱160, tendered ₱200 → change ₱40
        $order = $service->createOrder(
            $this->orderData($item->menu_item_id, 2, ['amount_tendered' => 200]),
            $cashier
        );
        $this->assertSame(40.0, (float) $order->change_due);

        // Tendered ₱159.99 is below the ₱160 total
        $this->expectException(ValidationException::class);
        $service->createOrder(
            $this->orderData($item->menu_item_id, 2, ['amount_tendered' => 159.99]),
            $cashier
        );
    }

    /** UT-05: not enough stock refuses the order and saves nothing. */
    public function test_insufficient_stock_rolls_the_whole_sale_back(): void
    {
        $cashier    = $this->makeUser('cashier');
        $ingredient = $this->makeIngredient(1);              // only 1 on hand
        $item       = $this->makeMenuItem(50.00, $ingredient, 1);

        try {
            app(OrderService::class)->createOrder(
                $this->orderData($item->menu_item_id, 2),    // needs 2
                $cashier
            );
            $this->fail('Expected InsufficientStockException was not thrown.');
        } catch (InsufficientStockException $e) {
            // expected
        }

        $this->assertSame(0, DB::table('orders')->count());
        $this->assertSame(0, DB::table('order_items')->count());
        $this->assertSame(0, DB::table('inventory_transactions')->count());
        $this->assertEquals(1, $ingredient->fresh()->current_stock);
    }
}