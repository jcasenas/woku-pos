<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The original seeders used "Paper Bag", "Plastic Cup (16oz)", "Cup Lid",
 * "Plastic Spoon". They were later renamed to "Paper Cup", "Plastic Cup",
 * "Food Cup", "Spork". This migration renames the existing DB rows so
 * historical orders, receipts, and inventory transactions keep pointing
 * at the same ingredient_id — nothing breaks, and the new names show up
 * everywhere the ingredient is listed.
 *
 * Rows that don't exist (fresh installs) are silently skipped.
 */
return new class extends Migration
{
    private array $renames = [
        'Paper Bag'          => 'Paper Cup',
        'Plastic Cup (16oz)' => 'Plastic Cup',
        'Cup Lid'            => 'Food Cup',      // old "Cup Lid" becomes the food container
        'Plastic Spoon'      => 'Spork',
    ];

    public function up(): void
    {
        foreach ($this->renames as $old => $new) {
            DB::table('ingredients')
                ->where('ingredient_name', $old)
                ->update(['ingredient_name' => $new]);
        }
    }

    public function down(): void
    {
        foreach ($this->renames as $new => $old) {
            DB::table('ingredients')
                ->where('ingredient_name', $new)
                ->update(['ingredient_name' => $old]);
        }
    }
};