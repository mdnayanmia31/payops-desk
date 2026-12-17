<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Rakibul Hasan', 'Mahmudul Hasan', 'Naimur Hasan', 'Abdulah Al Noman']),
            'email' => 'engineer'.fake()->unique()->numberBetween(1, 100000).'@payopsdesk.local',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
        ];
    }
}
