<?php

namespace Database\Factories;

use App\Models\TicketBooking;
use App\Models\TicketEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Plain booking records with no seats held. To reserve real seats (as the
 * site does), use App\Support\TicketBooker instead.
 *
 * @extends Factory<TicketBooking>
 */
class TicketBookingFactory extends Factory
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
            'customer_name'   => fake()->name(),
            'phone'           => '07'.fake()->numerify('########'),
            'email'           => fake()->optional()->safeEmail(),
            'seat_details'    => [],
            'seat_count'      => 0,
            'total_amount'    => 0,
            'status'          => TicketBooking::STATUS_PENDING,
            'source'          => 'online',
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => [
            'status'          => TicketBooking::STATUS_CONFIRMED,
            'payment_method' => 'cash',
            'paid_at'        => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status'          => TicketBooking::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);
    }
}
