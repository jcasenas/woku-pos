<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Topping;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creating and editing toppings. A topping is a sellable option — the
 * customer picks it when ordering a Woku Fan — that also consumes
 * ingredients, so the recipe here mirrors what menu_item_ingredients
 * does for a menu item's base recipe.
 *
 * The mergeRecipe() helper matches ProductService: blank rows dropped,
 * duplicate ingredients summed.
 */
class ToppingService
{
    /**
     * @param  array{topping_name: string, topping_type: string, price: numeric, recipe: array<int, array{ingredient_id: mixed, quantity: mixed}>}  $data
     */
    public function create(array $data, User $admin): Topping
    {
        return DB::transaction(function () use ($data, $admin) {
            $topping = Topping::create([
                'topping_name' => trim($data['topping_name']),
                'topping_type' => $data['topping_type'],
                'price' => $data['price'],
                'is_active' => true,
            ]);

            $topping->ingredients()->attach($this->mergeRecipe($data['recipe']));

            AuditLog::record(
                $admin->user_id,
                'topping.created',
                "Added topping {$topping->topping_name} at ₱".number_format((float) $topping->price, 2)
            );

            return $topping;
        });
    }

    /**
     * @param  array{topping_name: string, topping_type: string, price: numeric, recipe: array<int, array{ingredient_id: mixed, quantity: mixed}>}  $data
     */
    public function update(Topping $topping, array $data, User $admin): void
    {
        DB::transaction(function () use ($topping, $data, $admin) {
            $oldName = $topping->topping_name;
            $oldPrice = (float) $topping->price;
            $oldType = $topping->topping_type;

            $topping->update([
                'topping_name' => trim($data['topping_name']),
                'topping_type' => $data['topping_type'],
                'price' => $data['price'],
            ]);

            // Replace the recipe wholesale — simpler than diffing, and the
            // pivot is small enough that a detach+attach is cheaper than
            // computing an accurate delta.
            $topping->ingredients()->sync($this->mergeRecipe($data['recipe']));

            $changes = [];
            if ($oldName !== $topping->topping_name) {
                $changes[] = "name {$oldName} → {$topping->topping_name}";
            }
            if ($oldPrice !== (float) $topping->price) {
                $changes[] = '₱'.number_format($oldPrice, 2).' → ₱'.number_format((float) $topping->price, 2);
            }
            if ($oldType !== $topping->topping_type) {
                $changes[] = "type {$oldType} → {$topping->topping_type}";
            }

            AuditLog::record(
                $admin->user_id,
                'topping.updated',
                "Edited topping {$topping->topping_name}"
                    .($changes ? ': '.implode(', ', $changes) : '')
            );
        });
    }

    /**
     * Blank rows are dropped and the same ingredient listed twice is
     * added up. Returns an array keyed by ingredient_id, ready for
     * attach() or sync().
     *
     * @return array<int, array{estimate_portion: float}>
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
}