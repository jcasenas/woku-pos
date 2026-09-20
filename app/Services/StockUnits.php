<?php

namespace App\Services;

/**
 * Units an ingredient can be restocked in. Stock is always kept in the
 * ingredient's own unit (rice in grams, for example), so a restock entered
 * in kilograms is converted before it is added.
 */
class StockUnits
{
    /** Ingredient unit => [unit you can enter => how many of the ingredient's own unit it is worth] */
    private const CONVERSIONS = [
        'g' => ['g' => 1, 'kg' => 1000],
        'kg' => ['kg' => 1, 'g' => 0.001],
        'ml' => ['ml' => 1, 'l' => 1000],
        'l' => ['l' => 1, 'ml' => 0.001],
        'pc' => ['pc' => 1, 'dozen' => 12],
    ];

    /**
     * @return array<string, float|int> unit => factor. Always contains the ingredient's own unit first.
     */
    public static function optionsFor(string $baseUnit): array
    {
        return self::CONVERSIONS[$baseUnit] ?? [$baseUnit => 1];
    }

    /**
     * The quantity expressed in the ingredient's own unit, or null when that
     * unit isn't allowed for this ingredient.
     */
    public static function toBase(float $quantity, string $unit, string $baseUnit): ?float
    {
        $factor = self::optionsFor($baseUnit)[$unit] ?? null;

        return $factor === null ? null : round($quantity * $factor, 2);
    }
}
