<?php

namespace Database\Seeders;

use App\Models\Topping;
use Illuminate\Database\Seeder;

class ToppingSeeder extends Seeder
{
    public function run(): void
    {
        // NOTE: Siomai/Lumpia priced at 0 — their cost is already baked into
        // menu_items.price_with_toppings. Only Egg has a standalone price per
        // the menu board. Flag this for confirmation before going live.
        Topping::create(['name' => 'Siomai', 'price' => 0, 'is_active' => true]);
        Topping::create(['name' => 'Lumpia', 'price' => 0, 'is_active' => true]);
        Topping::create(['name' => 'Egg', 'price' => 15, 'is_active' => true]);
    }
}
