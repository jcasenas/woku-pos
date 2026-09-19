<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->enum('category', ['condiment', 'raw', 'disposable']);
            $table->enum('unit', ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack']);
            $table->decimal('quantity_on_hand', 10, 2)->default(0);
            $table->decimal('min_stock_threshold', 10, 2)->default(0);
            // Only ever populated for category = raw (meat, per the spec)
            $table->date('expiration_date')->nullable();
            $table->decimal('cost_per_unit', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};
