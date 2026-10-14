<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adding, editing, and repricing products. Past orders keep the price
 * they sold at (order_items.unit_price is its own snapshot) and the
 * recipe they were built from — so a price or recipe change only
 * affects orders from now on.
 *
 * Every product needs a recipe, canned drinks included — a canned
 * drink's recipe is one ingredient (the can itself) at a quantity of 1.
 */
class ProductService
{
    /**
     * @param  array{menu_name: string, category: string, base_price: numeric, has_toppings?: mixed, recipe: array<int, array{ingredient_id: mixed, quantity: mixed}>}  $data
     */
    public function create(array $data, User $admin): MenuItem
    {
        return DB::transaction(function () use ($data, $admin) {
            $item = MenuItem::create([
                'menu_name' => trim($data['menu_name']),
                'category' => $data['category'],
                'base_price' => $data['base_price'],
                'has_toppings' => filter_var($data['has_toppings'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'is_active' => true,
            ]);

            $item->ingredients()->attach($this->mergeRecipe($data['recipe']));

            AuditLog::record($admin->user_id, 'product.created', "Added product {$item->menu_name} at ₱".number_format((float) $item->base_price, 2));

            return $item;
        });
    }

    /**
     * Full edit: name, category, price, has_toppings flag, and recipe.
     *
     * The recipe is replaced wholesale (detach + attach) rather than
     * diffed — the pivot is small and a diff risks leaving orphaned
     * rows if a save fails partway through.
     *
     * Every change is audit-logged in a single line so the log tells
     * the whole story of one save without needing to join multiple
     * entries.
     *
     * @param  array{menu_name: string, category: string, base_price: numeric, has_toppings?: mixed, recipe: array<int, array{ingredient_id: mixed, quantity: mixed}>}  $data
     */
    public function update(MenuItem $item, array $data, User $admin): void
    {
        DB::transaction(function () use ($item, $data, $admin) {
            // Snapshot the current state so we can describe what changed.
            $oldName = $item->menu_name;
            $oldCategory = $item->category;
            $oldPrice = (float) $item->base_price;
            $oldHasToppings = (bool) $item->has_toppings;

            $oldRecipe = $item->ingredients
                ->mapWithKeys(fn ($ing) => [
                    $ing->ingredient_id => [
                        'name' => $ing->ingredient_name,
                        'unit' => $ing->unit,
                        'quantity' => (float) $ing->pivot->estimate_portion,
                    ],
                ])
                ->all();

            $newName = trim($data['menu_name']);
            $newCategory = $data['category'];
            $newPrice = (float) $data['base_price'];
            $newHasToppings = filter_var($data['has_toppings'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $mergedRecipe = $this->mergeRecipe($data['recipe']);

            // Fetch ingredient names/units for the new recipe so the
            // audit line can compare names instead of raw IDs.
            $newIngredientIds = array_keys($mergedRecipe);
            $newIngredients = Ingredient::whereIn('ingredient_id', $newIngredientIds)
                ->get()
                ->keyBy('ingredient_id');

            $newRecipe = [];
            foreach ($mergedRecipe as $ingredientId => $row) {
                $ing = $newIngredients->get($ingredientId);
                if (! $ing) {
                    continue;
                }
                $newRecipe[$ingredientId] = [
                    'name' => $ing->ingredient_name,
                    'unit' => $ing->unit,
                    'quantity' => (float) $row['estimate_portion'],
                ];
            }

            // Apply the changes.
            $item->update([
                'menu_name' => $newName,
                'category' => $newCategory,
                'base_price' => $newPrice,
                'has_toppings' => $newHasToppings,
            ]);

            $item->ingredients()->sync($mergedRecipe);

            // Build the diff description.
            $changes = [];

            if ($oldName !== $newName) {
                $changes[] = "name \"{$oldName}\" → \"{$newName}\"";
            }
            if ($oldCategory !== $newCategory) {
                $changes[] = "category {$oldCategory} → {$newCategory}";
            }
            if ($oldPrice !== $newPrice) {
                $changes[] = 'price ₱'.number_format($oldPrice, 2).' → ₱'.number_format($newPrice, 2);
            }
            if ($oldHasToppings !== $newHasToppings) {
                $changes[] = 'toppings '.($oldHasToppings ? 'on → off' : 'off → on');
            }

            $recipeDiff = $this->describeRecipeDiff($oldRecipe, $newRecipe);
            if ($recipeDiff !== null) {
                $changes[] = $recipeDiff;
            }

            if (empty($changes)) {
                // Nothing changed — skip the log entry to avoid noise.
                return;
            }

            AuditLog::record(
                $admin->user_id,
                'product.updated',
                "Edited {$newName}: ".implode(', ', $changes),
            );
        });
    }

    /**
     * Legacy method — still used by the removed /price route if any
     * cached form posts to it. Kept for safety; new code should use
     * update() instead.
     */
    public function updatePrice(MenuItem $item, float $basePrice, User $admin): void
    {
        $old = (float) $item->base_price;

        $item->update(['base_price' => $basePrice]);

        AuditLog::record(
            $admin->user_id,
            'product.price_changed',
            "Changed {$item->menu_name} price from ₱".number_format($old, 2).' to ₱'.number_format($basePrice, 2),
        );
    }

    /**
     * Blank rows are dropped and the same ingredient listed twice is added up.
     *
     * @return array<int, array{estimate_portion: float}> keyed by ingredient_id, ready for attach()/sync()
     */
    private function mergeRecipe(array $rows): array
    {
        $recipe = [];

        foreach ($rows as $row) {
            if (blank($row['ingredient_id'] ?? null) || blank($row['quantity'] ?? null)) {
                continue;
            }

            $id = (int) $row['ingredient_id'];
            $recipe[$id] = ($recipe[$id] ?? 0) + (float) $row['quantity'];
        }

        return array_map(fn ($portion) => ['estimate_portion' => $portion], $recipe);
    }

    /**
     * Produce a human-readable description of how a recipe changed,
     * or null if it's identical. Names are used (not IDs) so the
     * audit log reads naturally months later.
     *
     * @param  array<int, array{name: string, unit: string, quantity: float}>  $old
     * @param  array<int, array{name: string, unit: string, quantity: float}>  $new
     */
    private function describeRecipeDiff(array $old, array $new): ?string
    {
        $parts = [];

        foreach ($new as $id => $row) {
            if (! isset($old[$id])) {
                $parts[] = 'added '.$row['name'].' '.$this->fmtQty($row['quantity']).' '.$row['unit'];
            } elseif (abs($old[$id]['quantity'] - $row['quantity']) > 0.0001) {
                $parts[] = $row['name'].' '.$this->fmtQty($old[$id]['quantity']).' → '.$this->fmtQty($row['quantity']).' '.$row['unit'];
            }
        }

        foreach ($old as $id => $row) {
            if (! isset($new[$id])) {
                $parts[] = 'removed '.$row['name'];
            }
        }

        if (empty($parts)) {
            return null;
        }

        return 'recipe: '.implode('; ', $parts);
    }

    private function fmtQty(float $qty): string
    {
        return rtrim(rtrim(number_format($qty, 4), '0'), '.');
    }
}