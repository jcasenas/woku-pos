<?php

namespace Tests\Unit;

use App\Services\DisposalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MakesTestData;
use Tests\TestCase;

// UT-08
class DisposalServiceTest extends TestCase
{
    use RefreshDatabase, MakesTestData;

    /** UT-08: disposing more than is on hand is rejected. */
    public function test_disposal_above_stock_on_hand_is_rejected(): void
    {
        $cashier    = $this->makeUser('cashier');
        $ingredient = $this->makeIngredient(5);              // 5 on hand

        try {
            app(DisposalService::class)->dispose(
                $ingredient->ingredient_id, 6, 'spill', null, $cashier   // dispose 6
            );
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }

        $this->assertEquals(5, $ingredient->fresh()->current_stock);
        $this->assertSame(0, DB::table('inventory_transactions')->count());
    }
}