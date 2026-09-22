<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class TestStockSeeder extends Seeder
{
    /**
     * TEST DATA ONLY. Fills every ingredient and every canned drink with starting
     * stock so the POS stops showing "OUT OF STOCK".
     *
     * Quantities are in each ingredient's own unit (see IngredientSeeder). Enough for
     * roughly 200 Woku Fan cups. Costs are rough PHP placeholders; replace with real ones.
     *
     * Safe to run again: it only updates existing rows and resets them to these values.
     * It does not touch users, recipes, or orders.
     *
     * Run it with:  php artisan db:seed --class=TestStockSeeder
     */
    public function run(): void
    {
        // name => [quantity_on_hand, min_stock_threshold, cost_per_unit]
        $ingredients = [
            // BASE (in every Woku Fan cup)
            'Rice' => [50000, 10000, 0.06],          // g   (250 g per cup = 200 cups)
            'Garlic' => [300, 60, 1.00],             // pc
            'Carrots' => [500, 100, 0.50],           // tbsp
            'Spring Onion' => [500, 100, 0.30],      // tbsp
            'Cabbage' => [1000, 200, 0.30],          // tbsp
            'Black Pepper' => [200, 40, 1.00],       // tbsp
            'Vetsin' => [100, 20, 0.80],             // tbsp
            'White Pepper' => [100, 20, 1.00],       // tbsp
            'Salt' => [100, 20, 0.20],               // tbsp
            'Chicken Seasoning' => [200, 40, 1.50],  // tsp
            'Egg' => [300, 60, 8.00],                // pc  (also used by the Egg topping)

            // PROTEIN
            'Chicken' => [8000, 1600, 0.20],         // g
            'Beef' => [8000, 1600, 0.40],            // g
            'Ham' => [4000, 800, 2.00],              // pc
            'Salted Fish' => [200, 40, 3.00],        // tbsp

            // TOPPINGS
            'Siomai' => [400, 80, 4.00],             // pc
            'Lumpia' => [500, 100, 3.00],            // pc

            // FRUIT SODA SYRUPS (the inactive flavors get less)
            'Orange Syrup' => [200, 40, 3.00],       // tbsp
            'Blueberry Syrup' => [200, 40, 3.00],    // tbsp
            'Lychee Syrup' => [100, 20, 3.00],       // tbsp
            'Honey Peach Syrup' => [100, 20, 3.00],  // tbsp
            'Green Apple Syrup' => [100, 20, 3.00],  // tbsp
            'Mango Syrup' => [100, 20, 3.00],        // tbsp

            // BULK (not linked to any recipe)
            'Cooking Oil' => [10, 2, 120.00],        // kg
            'Soy Sauce' => [5000, 1000, 0.05],       // ml
            'Calamansi' => [200, 40, 1.00],          // pc
            'Sweet Chili' => [3000, 600, 0.10],      // ml
            'Vinegar' => [3000, 600, 0.04],          // ml
            'Sugar' => [10, 2, 70.00],               // kg

            // DISPOSABLES (1 per order)
            'Spork' => [1000, 200, 1.00],            // pc
            'Packaging' => [1000, 200, 5.00],        // pc
            'Tissue' => [50, 10, 20.00],             // pack
        ];

        // Only the meats carry an expiration date, per the ingredients table.
        $expiring = ['Chicken', 'Beef', 'Ham'];

        foreach ($ingredients as $name => [$quantity, $threshold, $cost]) {
            $values = [
                'quantity_on_hand' => $quantity,
                'min_stock_threshold' => $threshold,
                'cost_per_unit' => $cost,
            ];

            if (in_array($name, $expiring, true)) {
                $values['expiration_date'] = now()->addDays(14)->toDateString();
            }

            Ingredient::where('name', $name)->update($values);
        }

        // CANNED DRINKS are counted in cans on the menu item itself, not from ingredients.
        // 48 cans each (two cases of 24), low-stock warning at 12.
        MenuItem::where('category', 'canned_drink')->update([
            'quantity_on_hand' => 48,
            'min_stock_threshold' => 12,
        ]);
    }
}
