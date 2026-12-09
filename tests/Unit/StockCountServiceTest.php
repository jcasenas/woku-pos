<?php

namespace Tests\Unit;

use App\Services\StockCountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesTestData;
use Tests\TestCase;

// UT-07
class StockCountServiceTest extends TestCase
{
    use RefreshDatabase, MakesTestData;

    /** UT-07: a cashier count records the variance but does not change stock. */
    public function test_cashier_count_records_variance_but_does_not_change_stock(): void
    {
        $cashier    = $this->makeUser('cashier');
        $ingredient = $this->makeIngredient(5);              // system stock 5

        $result = app(StockCountService::class)->submit(
            [$ingredient->ingredient_id => 4],               // cashier counts 4
            [],
            $cashier
        );

        $this->assertSame(1, $result['variances']);

        $count = DB::table('stock_counts')->first();
        $this->assertEquals(5, (float) $count->system_est_quantity);
        $this->assertEquals(4, (float) $count->counted_quantity);
        $this->assertEquals(-1, (float) $count->variance);

        $this->assertEquals(5, $ingredient->fresh()->current_stock);   // unchanged
    }
}