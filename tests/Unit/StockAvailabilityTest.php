<?php

namespace Tests\Unit;

use App\Services\StockAvailability;
use PHPUnit\Framework\TestCase;

// UT-01 and UT-02. Pure logic, no database needed.
class StockAvailabilityTest extends TestCase
{
    /** UT-01 */
    public function test_cups_are_limited_by_the_scarcest_ingredient(): void
    {
        // recipe line = [ingredient_id, portion per cup, is_active]
        $recipe = [[1, 2.0, true], [2, 1.0, true]];
        $stock  = [1 => 10.0, 2 => 3.0];

        $result = (new StockAvailability())->maxCups($recipe, $stock);

        $this->assertSame(3, $result['cups']);
        $this->assertSame(2, $result['limiting']);
        $this->assertFalse($result['unavailable']);
    }

    /** UT-02 */
    public function test_an_archived_ingredient_makes_the_product_unavailable(): void
    {
        $recipe = [[1, 2.0, false]];
        $stock  = [1 => 100.0];

        $result = (new StockAvailability())->maxCups($recipe, $stock);

        $this->assertSame(0, $result['cups']);
        $this->assertTrue($result['unavailable']);
    }
}