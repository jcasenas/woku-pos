<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     * Hashing is handled by the 'hashed' cast on the User model.
     */
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name'      => fake()->name(),
            'username'  => fake()->unique()->userName(),
            'password'  => static::$password ??= 'password',
            'role'      => 'cashier',
            'position'  => null,
            'is_lead_admin'  => false,
            'is_active' => true,
        ];
    }

    /**
     * Admin state — useful for tests that need an admin user.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role'     => 'admin',
            'position' => 'Manager',
        ]);
    }

    public function leadAdmin(): static
    {
        return $this->state(fn () => [
            'role'          => 'admin',
            'position'      => 'CEO',
            'is_lead_admin' => true,
        ]);
    }

    /**
     * Cashier state (default, but explicit for readability in tests).
     */
    public function cashier(): static
    {
        return $this->state(fn (array $attributes) => [
            'role'     => 'cashier',
            'position' => null,
        ]);
    }

    /**
     * Inactive user — useful for testing login rejection.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}