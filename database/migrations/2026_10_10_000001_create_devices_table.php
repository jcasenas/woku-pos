<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Devices that are allowed to sync to this cloud instance.
     * One row per tablet.
     *
     * The token is stored hashed (Laravel's Hash::make). The plaintext
     * token is shown ONCE when the device is created, then never again.
     * If a device is lost or compromised, flip is_active = false.
     */
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 64)->unique();
            $table->string('name', 100);
            $table->string('token');                // hashed
            $table->timestamp('last_seen_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};