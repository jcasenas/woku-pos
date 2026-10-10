<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Purchase detail for a `stock_in`-type inventory_transactions row.
     * transaction_id is both the PK and the FK back to the parent — this row
     * only exists for transactions where transaction_type = 'stock_in'.
     */
    public function up(): void
    {
        Schema::create('stock_ins', function (Blueprint $table) {
            $table->foreignId('transaction_id')
                ->constrained('inventory_transactions', 'transaction_id')
                ->cascadeOnDelete();
            $table->primary('transaction_id');

            $table->decimal('cost', 10, 2)->default(0);
            $table->date('expiry_date')->nullable();
            $table->string('receipt_no', 50)->nullable();

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_ins');
    }
};