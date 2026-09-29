<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `ingredients.unit` and `ingredients.stock_unit` both allow `bundle`,
     * and Spring Onion is seeded with stock_unit = 'bundle'. The ledger
     * table's unit enum was missed when that value was introduced —
     * without this, restocking or counting Spring Onion throws an enum
     * violation on MySQL/MariaDB (and silently writes garbage on SQLite
     * because SQLite doesn't enforce CHECK constraints by default).
     */
    public function up(): void
    {
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->enum('unit', ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack', 'bundle'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->enum('unit', ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack'])->change();
        });
    }
};