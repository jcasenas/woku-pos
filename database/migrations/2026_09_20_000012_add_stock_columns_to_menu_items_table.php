<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Canned drinks are bought ready-made, so they are counted in cans on the
     * menu item itself instead of being made from ingredients. Both columns
     * are only used for canned_drink items and stay 0 for everything else.
     */
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->unsignedInteger('quantity_on_hand')->default(0);
            $table->unsignedInteger('min_stock_threshold')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['quantity_on_hand', 'min_stock_threshold']);
        });
    }
};
