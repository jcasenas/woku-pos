<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Modified from the Laravel/Breeze default to add role, position,
     * and is_active for Woku Asian Food's role-based access control.
     *
     * PK renamed from the default `id` to `user_id` (per the final ERD:
     * every table's primary key is named `<table>_id`).
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id('user_id');
            $table->string('name', 100);
            $table->string('username', 150)->unique();
            $table->string('password');
            // super_admin = hidden developer account, admin = the 3 co-owners, cashier = counter staff
            $table->enum('role', ['super_admin', 'admin', 'cashier'])->default('cashier');
            // Only meaningful for admin role: CEO, Marketing Manager, Operations Manager
            // Not shown on the ERD, kept because it's already relied on elsewhere.
            $table->string('position', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
