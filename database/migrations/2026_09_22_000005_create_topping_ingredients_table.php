<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topping_ingredients', function (Blueprint $table) {
            $table->id('topping_ingredient_id');
            $table->foreignId('topping_id')->constrained('toppings', 'topping_id')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients', 'ingredient_id')->cascadeOnDelete();
            $table->decimal('estimate_portion', 8, 2);

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();

            $table->unique(['topping_id', 'ingredient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topping_ingredients');
    }
};