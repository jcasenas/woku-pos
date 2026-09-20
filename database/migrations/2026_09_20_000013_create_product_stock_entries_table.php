<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stock movements for counted products (canned drinks): purchases and admin
     * corrections. The ingredient equivalents are `replenishments` and
     * `stock_adjustments`.
     */
    public function up(): void
    {
        Schema::create('product_stock_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 20); // 'restock' or 'correction'
            $table->unsignedInteger('quantity_before');
            $table->unsignedInteger('quantity_after');
            $table->decimal('cost', 10, 2)->default(0); // total paid, restocks only
            $table->date('entry_date');
            $table->string('notes', 255)->nullable(); // restock note, or the reason for a correction
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_stock_entries');
    }
};
