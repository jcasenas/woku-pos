<?php

namespace Database\Seeders;

use App\Models\Topping;
use Illuminate\Database\Seeder;

class ToppingSeeder extends Seeder
{
    public function run(): void
    {
        $toppings = [
            // 'base' toppings can't be combined with each other on the same cup
            ['topping_name' => 'Siomai', 'price' => 15, 'topping_type' => 'base'],
            ['topping_name' => 'Lumpia', 'price' => 15, 'topping_type' => 'base'],
            // 'extra' can be added alongside either base topping
            ['topping_name' => 'Egg', 'price' => 10, 'topping_type' => 'extra'],
        ];

        foreach ($toppings as $topping) {
            Topping::firstOrCreate(
                ['topping_name' => $topping['topping_name']],
                array_merge($topping, ['is_active' => true])
            );
        }
    }
}