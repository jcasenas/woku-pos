<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            IngredientSeeder::class,
            MenuItemSeeder::class,
            ToppingSeeder::class,
            MenuItemIngredientSeeder::class,
            ToppingIngredientSeeder::class,
            TestStockSeeder::class,
        ]);

        // CloudDeviceSeeder creates the sync-device row that the CLOUD
        // uses to authenticate incoming tablet requests. It has no
        // business running on the tablet — the tablet doesn't need a
        // devices row, and it definitely shouldn't generate a token for
        // itself that no cloud knows about.
        //
        // Guarded by an explicit env flag rather than `environment(
        // 'production')`, because the tablet's APP_ENV is also
        // 'production' and would otherwise trip this. The cloud's
        // CC_POST_BUILD_HOOK invokes this seeder directly with
        // `--class=CloudDeviceSeeder`, so the cloud doesn't need to set
        // this flag either — leaving it unset everywhere is fine unless
        // you ever want to run the full DatabaseSeeder on the cloud.
        if (filter_var(env('SEED_CLOUD_DEVICE', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->call([
                CloudDeviceSeeder::class,
            ]);
        }
    }
}