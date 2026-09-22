<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit-trail log of generated reports, not the report data itself
     * (that's always computed live from orders/order_items/ingredients/
     * inventory_transactions). report_type is what the app should check
     * against $user->role — cashiers may only ever generate 'shift_report'.
     *
     * Untouched by the final ERD; only the generated_by FK target changed
     * (users.user_id instead of users.id).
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
                'inventory_cost',
                'best_seller',
            ]);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('file_path', 255);
            $table->timestamp('generated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
