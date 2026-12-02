<?php

namespace Database\Factories;

use App\Models\TicketClass;
use App\Models\TicketEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketClass>
 */
class TicketClassFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_event_id' => TicketEvent::factory(),
            'name'            => fake()->randomElement(['VIP', 'Front', 'Back', 'Balcony']),
            'price'           => fake()->randomElement([500, 1000, 2500]),
            'tone'            => fake()->randomElement(array_keys(config('tickets.tones'))),
            'sort'            => 0,
        ];
    }
}
