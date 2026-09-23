<?php

namespace App\Services;

/**
 * Restock unit options. When a base unit is kg, an admin can restock in
 * either kg or g — the option value is the unit name, and the multiplier
 * is how many base units it equals.
 *
 * StockUnits::optionsFor('kg') => ['kg' => 1, 'g' => 0.001]
 */
class StockUnits
{
    /**
     * @return array<string, float>  unit_label => multiplier_to_base_unit
     */
    public static function optionsFor(string $baseUnit): array
    {
        return match ($baseUnit) {
            'kg'   => ['kg' => 1, 'g' => 0.001],
            'g'    => ['g' => 1, 'kg' => 1000],
            'l'    => ['l' => 1, 'ml' => 0.001],
            'ml'   => ['ml' => 1, 'l' => 1000],
            default => [$baseUnit => 1],
        };
    }
}