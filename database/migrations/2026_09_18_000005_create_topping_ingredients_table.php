<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topping_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topping_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity_per_serving', 8, 2);
            $table->timestamps();

            $table->unique(['topping_id', 'ingredient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topping_ingredients');
    }
};
