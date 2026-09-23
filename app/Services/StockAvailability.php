<?php

namespace App\Services;

use App\Models\Ingredient;
use Illuminate\Support\Collection;

/**
 * How many cups of each menu item / topping the current ingredient stock
 * can cover — used by the POS to gray out what can't be ordered. Mirrors
 * exactly what OrderService::createOrder() decrements (same relations,
 * same pivot column), so the screen and the checkout never disagree.
 */
class StockAvailability
{
    /**
     * @return array<int, float> ingredient_id => current stock
     */
    public function stockLevels(): array
    {
        return Ingredient::pluck('current_stock', 'ingredient_id')
            ->map(fn ($quantity) => (float) $quantity)
            ->all();
    }

    /**
     * @param  Collection  $menuItems  loaded with the `ingredients` relation
     * @return array<int, array<int, array{0: int, 1: float}>> menu_item_id => recipe
     */
    public function menuRecipes(Collection $menuItems): array
    {
        $recipes = [];

        foreach ($menuItems as $item) {
            $recipes[$item->menu_item_id] = $item->ingredients
                ->map(fn ($ingredient) => [$ingredient->ingredient_id, (float) $ingredient->pivot->estimate_portion])
                ->all();
        }

        return $recipes;
    }

    /**
     * @param  Collection  $toppings  loaded with the `ingredients` relation
     * @return array<int, array<int, array{0: int, 1: float}>> topping_id => recipe
     */
    public function toppingRecipes(Collection $toppings): array
    {
        $recipes = [];

        foreach ($toppings as $topping) {
            $recipes[$topping->topping_id] = $topping->ingredients
                ->map(fn ($ingredient) => [$ingredient->ingredient_id, (float) $ingredient->pivot->estimate_portion])
                ->all();
        }

        return $recipes;
    }

    /**
     * How many cups the stock covers, and which ingredient runs out first.
     * cups is null when the recipe has nothing to track.
     *
     * @return array{cups: ?int, limiting: ?int}
     */
    public function maxCups(array $recipe, array $stock): array
    {
        $cups = null;
        $limiting = null;

        foreach ($recipe as [$ingredientId, $quantity]) {
            if ($quantity <= 0) {
                continue;
            }

            $possible = (int) floor(($stock[$ingredientId] ?? 0) / $quantity + 1e-9);

            if ($cups === null || $possible < $cups) {
                $cups = $possible;
                $limiting = $ingredientId;
            }
        }

        return ['cups' => $cups, 'limiting' => $limiting];
    }
}
