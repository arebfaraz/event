<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Event;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        $types = ['Regular', 'VIP', 'Early Bird', 'Group', 'Student'];

        return [
            'type' => $this->faker->randomElement($types),
            'price' => $this->faker->randomFloat(2, 50, 500), // price between 50–500
            'quantity' => $this->faker->numberBetween(10, 200),
            'event_id' => Event::factory(),
        ];
    }
}
