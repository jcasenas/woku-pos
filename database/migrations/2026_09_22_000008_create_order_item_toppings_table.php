<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per topping chosen on a cup — up to one 'base' topping (Siomai
     * or Lumpia) and one 'extra' (Egg), enforced in OrderService rather than
     * by the schema. `price` is a snapshot of what that topping cost at the
     * time of the order, same idea as order_items.unit_price.
     *
     * No timestamps: pivot table, per the final ERD.
     *
     * Cloud sync columns still added — the cloud needs topping choices too.
     */
    public function up(): void
    {
        Schema::create('order_item_toppings', function (Blueprint $table) {
            $table->id('order_item_topping_id');
            $table->foreignId('order_item_id')->constrained('order_items', 'order_item_id')->cascadeOnDelete();
            $table->foreignId('topping_id')->constrained('toppings', 'topping_id')->restrictOnDelete();
            $table->decimal('price', 8, 2);

            // Cloud sync
            $table->ulid('sync_uuid')->nullable()->unique();
            $table->timestamp('synced_at')->nullable();

            $table->unique(['order_item_id', 'topping_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_toppings');
    }
};