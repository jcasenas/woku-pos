<?php

namespace App\Services;

use App\Models\Ingredient;
use Illuminate\Support\Collection;

/**
 * How many cups of each menu item / topping the current ingredient stock
 * can cover — used by the POS to gray out what can't be ordered, and by
 * the Products page to show "Can Make".
 *
 * Mirrors exactly what OrderService::createOrder() decrements (same
 * relations, same pivot column), so the screen and the checkout never
 * disagree. An archived ingredient anywhere in a recipe makes the whole
 * product unavailable, which is enforced here (cups = 0) AND at the
 * query level in PosController/ProductController so the product doesn't
 * even appear on the POS.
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
     * Build the recipe arrays for the given menu items. Each recipe is a
     * list of [ingredient_id, portion, is_active] so downstream code can
     * see whether any line is blocked.
     *
     * @param  Collection  $menuItems  loaded with the `ingredients` relation
     * @return array<int, array<int, array{0: int, 1: float, 2: bool}>> menu_item_id => recipe
     */
    public function menuRecipes(Collection $menuItems): array
    {
        $recipes = [];

        foreach ($menuItems as $item) {
            $recipes[$item->menu_item_id] = $item->ingredients
                ->map(fn ($ingredient) => [
                    $ingredient->ingredient_id,
                    (float) $ingredient->pivot->estimate_portion,
                    (bool) $ingredient->is_active,
                ])
                ->all();
        }

        return $recipes;
    }

    /**
     * @param  Collection  $toppings  loaded with the `ingredients` relation
     * @return array<int, array<int, array{0: int, 1: float, 2: bool}>> topping_id => recipe
     */
    public function toppingRecipes(Collection $toppings): array
    {
        $recipes = [];

        foreach ($toppings as $topping) {
            $recipes[$topping->topping_id] = $topping->ingredients
                ->map(fn ($ingredient) => [
                    $ingredient->ingredient_id,
                    (float) $ingredient->pivot->estimate_portion,
                    (bool) $ingredient->is_active,
                ])
                ->all();
        }

        return $recipes;
    }

    /**
     * How many cups the stock covers, and which ingredient runs out
     * first. Returns cups = 0 if any ingredient in the recipe is
     * archived — archiving means "we don't stock this anymore, so
     * nothing that uses it can be made."
     *
     * cups is null when the recipe has no line items at all (an orphaned
     * product with an empty recipe, which shouldn't happen but the report
     * treats as "not tracked").
     *
     * @return array{cups: ?int, limiting: ?int, unavailable: bool}
     */
    public function maxCups(array $recipe, array $stock): array
    {
        $cups = null;
        $limiting = null;

        foreach ($recipe as [$ingredientId, $quantity, $isActive]) {
            // Archived ingredient: the whole product is unavailable,
            // regardless of how much stock is on the shelf.
            if (! $isActive) {
                return ['cups' => 0, 'limiting' => $ingredientId, 'unavailable' => true];
            }

            if ($quantity <= 0) {
                continue;
            }

            $possible = (int) floor(($stock[$ingredientId] ?? 0) / $quantity + 1e-9);

            if ($cups === null || $possible < $cups) {
                $cups = $possible;
                $limiting = $ingredientId;
            }
        }

        return ['cups' => $cups, 'limiting' => $limiting, 'unavailable' => false];
    }
}