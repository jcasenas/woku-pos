<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row for every stock movement. The `transaction_type` column
     * tells you which subtype table (stock_ins or stock_counts) has the
     * rest of that row's detail, if any.
     *
     *   stock_in    — a purchase. Child row lives in `stock_ins`.
     *   stock_count — a physical count. Child row lives in `stock_counts`.
     *                 Observation only; does NOT change current_stock.
     *   stock_out   — consumption from a sale, a disposal (waste / spill /
     *                 expired), or an admin correction. No child row.
     *
     * `stock_out_reason` distinguishes what kind of stock_out this is:
     *   sale       — consumed by a customer order
     *   waste      — discarded, dropped, contaminated
     *   spill      — spilled during prep or service
     *   expired    — passed its expiry date
     *   other      — anything else, with notes
     *   correction — admin fixed a wrong stock number (usually a restock
     *                that was entered incorrectly)
     * Null for stock_in and stock_count rows.
     *
     * `quantity` is stored in the ingredient's own unit, and `unit`
     * records which unit that was.
     *
     * `unit` includes 'bundle' — the ingredient table already allows it
     * (Spring Onion is seeded with stock_unit = 'bundle'), so the ledger
     * has to allow it too.
     *
     * `order_id` is nullable and nullOnDelete: corrections and manual
     * adjustments have no order, and if an order is ever hard-deleted the
     * movement record survives with a null link. Stock-out rows point at
     * the sale that consumed them, which lets the Inventory Report exclude
     * voided orders cleanly.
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

            // nullOnDelete: preserves the movement record if an order is ever removed
            $table->foreignId('order_id')->nullable()->constrained('orders', 'order_id')->nullOnDelete();

            $table->date('transaction_date');
            $table->decimal('quantity', 10, 2);
            $table->enum('unit', ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack', 'bundle']);
            $table->enum('transaction_type', ['stock_in', 'stock_count', 'stock_out']);

            // Distinguishes sale-driven stock_outs from disposals and
            // admin corrections. Null on stock_in and stock_count rows.
            // Placed here, after transaction_type, because column order
            // in a fresh CREATE TABLE is determined by call order — the
            // ->after() modifier only works in ALTER TABLE, not CREATE.
            $table->enum('stock_out_reason', ['sale', 'waste', 'spill', 'expired', 'other', 'correction'])
                ->nullable();

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();

            $table->timestamp('created_at')->useCurrent();

            // Report/audit queries hit this pair often
            $table->index(['transaction_type', 'stock_out_reason']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
    }
};