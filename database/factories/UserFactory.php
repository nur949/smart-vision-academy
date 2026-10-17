<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '017'.fake()->unique()->numerify('########'),
            'role' => 'student',
            'status' => 'active',
            'password' => Hash::make('Password123'),
            'remember_token' => Str::random(10),
        ];
    }
}
