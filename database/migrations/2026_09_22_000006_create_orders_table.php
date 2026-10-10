<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aligned to the final ERD:
     *   - `status` renamed to `order_status`
     *   - `change_amount` renamed to `change_due`
     *   - `dc_name`, `dc_id_number` added (discount cardholder info)
     *   - `gcash_trans_no` added (GCash reference number)
     *
     * `subtotal` and `discount_amount` are kept even though the ERD doesn't
     * list them — a POS receipt needs subtotal → discount → total, and
     * reports read `subtotal` directly rather than recomputing from items.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id('order_id');
            $table->string('order_number', 20)->unique();
            // restrictOnDelete: never lose sales history if a user account is removed
            $table->foreignId('cashier_id')->constrained('users', 'user_id')->restrictOnDelete();

            $table->enum('discount_type', ['none', 'senior', 'pwd'])->default('none');
            $table->string('dc_name', 100)->nullable();
            $table->string('dc_id_number', 50)->nullable();

            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total', 10, 2);

            $table->enum('payment_method', ['cash', 'gcash']);
            $table->string('gcash_trans_no', 50)->nullable();

            $table->decimal('amount_tendered', 10, 2)->nullable();
            $table->decimal('change_due', 10, 2)->nullable();

            $table->enum('order_status', ['completed', 'voided'])->default('completed');

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};