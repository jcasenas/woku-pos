<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-table sync bookkeeping. One row per syncable table.
 *
 * `last_pushed_at` — stamped after a successful push, diagnostic only.
 * `last_pulled_version` — the highest `sync_version` this tablet has
 *                        seen from the cloud. The next pull asks for
 *                        rows with a strictly higher version.
 *
 * Safe to re-run: uses hasTable to skip if it already exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sync_state')) {
            return;
        }

        Schema::create('sync_state', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 64)->unique();
            $table->string('last_pushed_uuid', 26)->nullable();
            $table->timestamp('last_pushed_at')->nullable();
            $table->timestamp('last_pulled_at')->nullable();
            $table->unsignedBigInteger('last_pulled_version')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_state');
    }
};