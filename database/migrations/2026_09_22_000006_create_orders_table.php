<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PK renamed from `id` to `order_id` for consistency with the rest of
     * the final ERD. Everything else here is untouched — the ERD also shows
     * order_status/dc_name/dc_id_number/gcash_trans_no/change_due, which
     * look like a separate, already-tracked change and aren't part of this
     * migration set.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id('order_id');
            $table->string('order_number', 20)->unique();
            // restrictOnDelete: never lose sales history if a user account is removed
            $table->foreignId('cashier_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->enum('discount_type', ['none', 'senior', 'pwd'])->default('none');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->enum('payment_method', ['cash', 'gcash']);
            $table->decimal('amount_tendered', 10, 2)->nullable();
            $table->decimal('change_amount', 10, 2)->nullable();
            $table->enum('status', ['completed', 'voided'])->default('completed');
            // Set when a locally-created order finishes syncing to the cloud DB
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
