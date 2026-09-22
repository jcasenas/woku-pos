<?php

namespace App\Services;

use App\Models\Ingredient;
use Illuminate\Support\Collection;

/**
 * Works out how many cups of each menu item / topping the current ingredient
 * stock can cover. Used by the POS (to gray out what can't be ordered) and by
 * the Products page (to show what can be made).
 *
 * A "recipe" here is a list of [ingredient_id, estimate_portion] pairs. It
 * mirrors what OrderService::createOrder() deducts, including the per-cup
 * disposables, so the screen and the checkout agree. OrderService stays the
 * final authority.
 *
 * Canned drinks are no longer a special case here: they're just a menu item
 * whose recipe is one ingredient at an estimate_portion of 1.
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
     * @param  Collection  $menuItems  loaded with menuItemIngredients
     * @return array<int, array<int, array{0: int, 1: float}>> menu_item_id => recipe
     */
    public function menuRecipes(Collection $menuItems): array
    {
        $disposableIds = Ingredient::whereIn('ingredient_name', OrderService::DISPOSABLES_PER_CUP)->pluck('ingredient_id')->all();

        return $this->buildMenuRecipes($menuItems, $disposableIds);
    }

    public function buildMenuRecipes(Collection $menuItems, array $disposableIds): array
    {
        $recipes = [];

        foreach ($menuItems as $item) {
            $totals = [];

            foreach ($item->menuItemIngredients as $row) {
                $totals[$row->ingredient_id] = ($totals[$row->ingredient_id] ?? 0) + (float) $row->estimate_portion;
            }

            // One of each disposable (Spork, Packaging) per cup, like OrderService::addDisposables().
            // Canned drinks skip this too, same as before — their recipe is just the can itself.
            if ($item->category !== 'canned_drink') {
                foreach ($disposableIds as $id) {
                    $totals[$id] = ($totals[$id] ?? 0) + 1;
                }
            }

            $recipes[$item->menu_item_id] = $this->toPairs($totals);
        }

        return $recipes;
    }

    /**
     * @param  Collection  $toppings  loaded with toppingIngredients
     * @return array<int, array<int, array{0: int, 1: float}>> topping_id => recipe
     */
    public function toppingRecipes(Collection $toppings): array
    {
        $recipes = [];

        foreach ($toppings as $topping) {
            $totals = [];

            foreach ($topping->toppingIngredients as $row) {
                $totals[$row->ingredient_id] = ($totals[$row->ingredient_id] ?? 0) + (float) $row->estimate_portion;
            }

            $recipes[$topping->topping_id] = $this->toPairs($totals);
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

    private function toPairs(array $totals): array
    {
        $pairs = [];

        foreach ($totals as $ingredientId => $quantity) {
            $pairs[] = [(int) $ingredientId, $quantity];
        }

        return $pairs;
    }
}
