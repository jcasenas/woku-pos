<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->enum('category', ['woku_fan', 'fruit_soda', 'canned_drink']);
            $table->decimal('base_price', 8, 2);
            // Nullable: canned drinks / fruit sodas don't have a toppings tier
            $table->decimal('price_with_toppings', 8, 2)->nullable();
            $table->boolean('has_toppings')->default(false);
            // Lets the 4 dormant fruit soda flavors exist without appearing on the POS screen
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
