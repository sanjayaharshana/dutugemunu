<?php

namespace Database\Factories;

use App\Models\TicketBooking;
use App\Models\TicketPayment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TicketPayment>
 */
class TicketPaymentFactory extends Factory
{
    /**
     * Define the model's default state: the payer was sent to the payment page and has not finished.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_booking_id' => TicketBooking::factory(),
            'order_id' => fn (array $attributes) => TicketPayment::generateOrderId(TicketBooking::find($attributes['ticket_booking_id'])),
            'token' => Str::random(40),
            'amount' => fn (array $attributes) => TicketBooking::find($attributes['ticket_booking_id'])->total_amount,
            'currency' => 'LKR',
            'status' => TicketPayment::STATUS_STARTED,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => TicketPayment::STATUS_PAID,
            'gateway_status' => 'CAPTURED',
            'paid_at' => now(),
        ]);
    }
}
