<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `category` includes 'beverages' — canned drinks live here, not under
     * `raw`, so category-based checks (low stock, out of stock, product
     * listings) can tell drinks apart from ingredients without matching
     * on ingredient_name.
     *
     * `stock_unit` / `stock_unit_factor` are the shelf-count override.
     * When set, the cashier counts in stock_unit and the service
     * multiplies by the factor to get the recipe unit. When null, the
     * cashier counts in the recipe unit as before.
     *
     * Factor rule: "one [stock_unit] = N [recipe unit]." For shelf items
     * where the recipe unit is a volume (tbsp/tsp/ml) and the count unit
     * is a weight (g), N is the per-gram volume — e.g. 1 g of Black
     * Pepper ≈ 0.142857 tbsp. The column is decimal(14,6) so those
     * fractional factors round-trip without losing precision.
     */
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id('ingredient_id');
            $table->string('ingredient_name', 100);
            $table->enum('category', ['raw', 'condiments', 'beverages', 'disposables']);
            $table->enum('unit', ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack', 'bundle']);
            $table->enum('stock_unit', ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack', 'bundle'])->nullable();
            $table->decimal('stock_unit_factor', 14, 6)->default(1);
            $table->decimal('stock_threshold', 10, 2)->default(0);
            $table->decimal('current_stock', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};