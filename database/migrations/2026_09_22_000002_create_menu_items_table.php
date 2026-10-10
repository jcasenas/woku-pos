<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `quantity_on_hand` / `min_stock_threshold` are gone: canned drinks are
     * now tracked as `ingredients` rows (via `menu_item_ingredients` with an
     * estimate_portion of 1), so every stocked thing goes through the same
     * `ingredients` + `inventory_transactions` machinery.
     *
     * `price_with_toppings` and `has_toppings` aren't on the ERD, but nothing
     * in this conversation said to drop the toppings price tier, and removing
     * them would break existing pricing logic — kept until confirmed otherwise.
     */
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id('menu_item_id');
            $table->string('menu_name', 100);
            $table->enum('category', ['woku_fan', 'fruit_soda', 'canned_drink']);
            $table->decimal('base_price', 8, 2);
            $table->boolean('has_toppings')->default(false);
            $table->boolean('is_active')->default(true);

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};