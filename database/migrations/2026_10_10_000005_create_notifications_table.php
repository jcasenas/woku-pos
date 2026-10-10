<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Async approval requests. Today the only type is `void_request` —
 * a cashier asks for approval to void an order and the admin
 * approves or denies from their device. The row syncs both ways:
 * cashier creates it on the tablet, admin resolves it on the cloud,
 * the resolution travels back to the tablet on the next pull.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notifications')) {
            return;
        }

        Schema::create('notifications', function (Blueprint $table) {
            $table->id('notification_id');

            // Links to the order being voided. Nullable so future
            // request types (inventory corrections, price approvals)
            // don't need an order.
            $table->foreignId('order_id')
                ->nullable()
                ->constrained('orders', 'order_id')
                ->nullOnDelete();

            // The cashier who sent the request.
            $table->foreignId('requested_by')
                ->constrained('users', 'user_id')
                ->restrictOnDelete();

            // The admin who resolved it. Nullable until resolved.
            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();

            $table->enum('type', ['void_request']);
            $table->string('title', 100);
            $table->text('message');

            // Payload the resolver needs. For void_request, this is
            // the reason code + free-text note.
            $table->json('payload')->nullable();

            $table->enum('status', ['pending', 'approved', 'denied', 'cancelled'])
                ->default('pending');
            $table->timestamp('resolved_at')->nullable();

            // Sync columns
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->unsignedBigInteger('sync_version')->default(0)->index();
            $table->timestamp('synced_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};