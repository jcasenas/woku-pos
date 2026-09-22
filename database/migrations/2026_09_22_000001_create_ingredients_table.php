<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `cost_per_unit` from the old schema is dropped: nothing in the app read
     * it (the Inventory Cost report is built from `stock_ins.cost`, not this
     * column), and it's not on the final ERD.
     *
     * `expiration_date` is also dropped from here: expiry is now tracked per
     * batch on `stock_ins.expiry_date` instead of a single value per ingredient.
     */
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id('ingredient_id');
            $table->string('ingredient_name', 100);
            $table->enum('category', ['raw', 'condiments', 'disposables']);
            $table->enum('unit', ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack']);
            $table->decimal('stock_threshold', 10, 2)->default(0);
            $table->decimal('current_stock', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};
