<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Base-recipe seed data for auto-decrement: how much of each ingredient
     * a menu item's base cup uses. Cooking oil and customer-preference
     * condiments (soy sauce, calamansi, sweet chili) are intentionally
     * never linked here — out of decrement scope per the proportioning report.
     *
     * No timestamps: this is a pivot table, per the final ERD and the PM's
     * confirmation ("they are pivot tables, no need for timestamps").
     *
     * Cloud sync columns still added — the cloud needs recipe data too.
     */
    public function up(): void
    {
        Schema::create('menu_item_ingredients', function (Blueprint $table) {
            $table->id('menu_item_ingredient_id');
            $table->foreignId('menu_item_id')->constrained('menu_items', 'menu_item_id')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients', 'ingredient_id')->cascadeOnDelete();
            $table->decimal('estimate_portion', 8, 2);

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();

            $table->unique(['menu_item_id', 'ingredient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_item_ingredients');
    }
};