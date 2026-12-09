<?php

namespace Tests\Unit;

use App\Services\RestockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesTestData;
use Tests\TestCase;

// UT-06
class RestockServiceTest extends TestCase
{
    use RefreshDatabase, MakesTestData;

    /** UT-06: a quantity entered in the count unit is converted to the recipe unit. */
    public function test_count_unit_quantity_is_converted_to_the_recipe_unit(): void
    {
        $admin = $this->makeUser('admin');
        // Recipe unit = g; counted in packs; 1 pack = 10 g
        $ingredient = $this->makeIngredient(0, [
            'unit'              => 'g',
            'stock_unit'        => 'pack',
            'stock_unit_factor' => 10,
        ]);

        app(RestockService::class)->stockIn($ingredient->ingredient_id, [
            'quantity_added' => 2,                  // 2 packs
            'unit_cost'      => 50,                 // ₱50 per pack
            'entry_date'     => today()->toDateString(),
        ], $admin);

        $this->assertEquals(20, $ingredient->fresh()->current_stock);

        $transaction = DB::table('inventory_transactions')->where('transaction_type', 'stock_in')->first();
        $this->assertEquals(20, (float) $transaction->quantity);

        $stockIn = DB::table('stock_ins')->first();
        $this->assertEquals(100.00, (float) $stockIn->cost);
    }
}