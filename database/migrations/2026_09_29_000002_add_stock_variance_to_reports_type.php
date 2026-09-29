<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ReportService::logType() can return 'stock_variance', and
     * ReportController::export() writes that value into Report::create().
     * The original enum didn't include it, so exporting a Stock Variance
     * report threw a database enum violation. This adds the missing value.
     */
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->enum('report_type', [
                'shift_report',
                'sales_weekly',
                'sales_monthly',
                'inventory_cost',
                'best_seller',
                'stock_variance',
            ])->change();
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->enum('report_type', [
                'shift_report',
                'sales_weekly',
                'sales_monthly',
                'inventory_cost',
                'best_seller',
            ])->change();
        });
    }
};