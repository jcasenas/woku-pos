<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Count detail for a `stock_count`-type inventory_transactions row.
     * transaction_id is both the PK and the FK back to the parent — this row
     * only exists for transactions where transaction_type = 'stock_count'.
     *
     * The cashier's count is blind (system_est_quantity is never shown to
     * them) and, per the PM, counted_quantity is what updates
     * ingredients.current_stock directly — system_est_quantity is kept only
     * as a reference for the admin, it doesn't gate anything.
     */
    public function up(): void
    {
        Schema::create('stock_counts', function (Blueprint $table) {
            $table->foreignId('transaction_id')
                ->constrained('inventory_transactions', 'transaction_id')
                ->cascadeOnDelete();
            $table->primary('transaction_id');

            $table->decimal('system_est_quantity', 10, 2);
            $table->decimal('counted_quantity', 10, 2);
            $table->decimal('variance', 10, 2);
            $table->string('remarks', 255)->nullable();

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_counts');
    }
};