<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id('user_id');
            $table->string('name', 100);
            $table->string('username', 50)->unique();
            $table->string('password');

            // super_admin is a HIDDEN developer-only role. It must never
            // appear in any admin-facing listing, dropdown, or report.
            // The User model applies a named scope to enforce this.
            $table->enum('role', ['super_admin', 'admin', 'cashier']);
            $table->string('position', 50)->nullable();
            $table->boolean('is_lead_admin')->default(false);
            $table->boolean('is_active')->default(true);
            $table->rememberToken();

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();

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
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};