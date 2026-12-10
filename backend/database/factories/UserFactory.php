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
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'no_hp' => '0812' . fake()->numerify('########'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_MASYARAKAT,
            'status_akun' => User::STATUS_AKTIF,
            'remember_token' => Str::random(10),
        ];
    }

    public function menunggu(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_akun' => User::STATUS_MENUNGGU,
        ]);
    }
}
