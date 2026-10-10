<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `topping_type` is new: 'base' toppings (Siomai, Lumpia) can't be
     * combined with each other on the same cup, but 'extra' (Egg) can be
     * added alongside either. The schema doesn't enforce that rule by
     * itself — it's enforced in OrderService when a cup's toppings are
     * validated.
     */
    public function up(): void
    {
        Schema::create('toppings', function (Blueprint $table) {
            $table->id('topping_id');
            $table->string('topping_name', 50);
            $table->decimal('price', 8, 2)->default(0);
            $table->enum('topping_type', ['base', 'extra']);
            $table->boolean('is_active')->default(true);

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('toppings');
    }
};