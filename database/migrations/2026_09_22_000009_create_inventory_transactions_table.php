<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row for every stock movement — a purchase (stock_in) or a shift-end
     * count (stock_count) — replacing the old `replenishments` and
     * `stock_adjustments` tables. `transaction_type` says which subtype table
     * (stock_ins or stock_counts) has the rest of that row's detail.
     *
     * `quantity` is stored in the ingredient's own unit, and `unit` records
     * which unit that was (matches the ERD; useful for auditing if an
     * ingredient's canonical unit ever changes).
     *
     * `unit` includes 'bundle' — the ingredient table already allows it
     * (Spring Onion is seeded with stock_unit = 'bundle'), so the ledger
     * has to allow it too or restocking/counting Spring Onion throws an
     * enum violation on MySQL/MariaDB.
     *
     * No updated_at: append-only log, same pattern as audit_logs.
     */
    public function up(): void
    {
        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id('transaction_id');
            // restrictOnDelete: never lose stock history if an ingredient or user is removed
            $table->foreignId('ingredient_id')->constrained('ingredients', 'ingredient_id')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->date('transaction_date');
            $table->decimal('quantity', 10, 2);
            $table->enum('unit', ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack', 'bundle']);
            $table->enum('transaction_type', ['stock_in', 'stock_count']);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
    }
};