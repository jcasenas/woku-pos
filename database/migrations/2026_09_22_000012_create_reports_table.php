<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit-trail log of generated reports. The report content itself is
     * always computed live from orders/order_items/ingredients/
     * inventory_transactions, so this table only records that an export
     * happened, of what type, for what period, and where the file landed.
     *
     * report_type values map 1:1 to the dropdown on /reports plus the
     * cashier-locked shift report.
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('generated_by')->constrained('users', 'user_id')->restrictOnDelete();
            $table->enum('report_type', [
                'shift_report',
                'sales_weekly',
                'sales_monthly',
                'best_seller',
                'stock_variance',
                'inventory',
            ]);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('file_path', 255);
            $table->timestamp('generated_at');

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};