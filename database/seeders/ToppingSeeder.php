<?php

namespace Database\Seeders;

use App\Models\Topping;
use Illuminate\Database\Seeder;

class ToppingSeeder extends Seeder
{
    /**
     * Real topping prices from the menu board:
     *   Siomai = ₱30 (base), Lumpia = ₱30 (base), Egg = ₱15 (extra).
     *
     * Combination rule (enforced in OrderService, not schema):
     *   - at most one 'base' + at most one 'extra' per cup
     */
    public function run(): void
    {
        $toppings = [
            ['topping_name' => 'Siomai', 'price' => 30, 'topping_type' => 'base'],
            ['topping_name' => 'Lumpia', 'price' => 30, 'topping_type' => 'base'],
            ['topping_name' => 'Egg',    'price' => 15, 'topping_type' => 'extra'],
        ];

        foreach ($toppings as $topping) {
            Topping::updateOrCreate(
                ['topping_name' => $topping['topping_name']],
                array_merge($topping, ['is_active' => true])
            );
        }
    }
}