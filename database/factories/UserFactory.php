<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'surname' => fake()->lastName(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make(Str::random(32)),
            'role' => 'asistente',
            'is_active' => true,
            'locale' => 'es',
            'timezone' => 'America/Caracas',
            'theme' => 'light',
        ];
    }

    public function administrator(): static
    {
        return $this->state(fn () => ['role' => 'administrador']);
    }

    public function director(): static
    {
        return $this->state(fn () => ['role' => 'director']);
    }
}
