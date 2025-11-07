<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends \Illuminate\Database\Eloquent\Factory */
class UserFactory extends Factory
{
    public function definition()
    {
        return [
            'name' => $this->faker->name,
            'email' => $this->faker->unique()->safeEmail,
            'password' => Hash::make('password'),
            'phone' => $this->faker->phoneNumber,
            'role' => 'customer'
        ];
    }

    public function admin()
    {
        return $this->state(fn() => ['role' => 'admin']);
    }
    public function organizer()
    {
        return $this->state(fn() => ['role' => 'organizer']);
    }
    public function user()
    {
        return $this->state(fn() => ['role' => 'customer']);
    }
}