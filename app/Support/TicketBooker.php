<?php

namespace App\Support;

use App\Models\TicketBooking;
use App\Models\TicketBookingSeat;
use App\Models\TicketEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reserves seats of an event for a booking without ever selling the same seat twice.
 *
 * The check for already-taken seats gives a friendly message in the common case;
 * the unique index on ticket_booking_seats (event, seat code) is the real guarantee
 * when two people submit the same seat at the same moment.
 */
class TicketBooker
{
    public function __construct(protected TicketEvent $event) {}

    /**
     * @param  list<string>  $seatCodes
     * @param  array<string, mixed>  $attributes  customer details, status, source, payment fields…
     *
     * @throws ValidationException when a seat is not for sale or is already taken
     */
    public function book(array $seatCodes, array $attributes): TicketBooking
    {
        $wanted = array_values(array_unique($seatCodes));
        $seats = $this->event->seats()->only($wanted)->values();

        if ($seats->isEmpty() || $seats->count() !== count($wanted)) {
            throw ValidationException::withMessages([
                'seats' => 'One or more of the selected seats are not for sale. Please choose your seats again.',
            ]);
        }

        $classNames = $this->event->classes->pluck('name', 'id');

        try {
            return DB::transaction(function () use ($seats, $attributes, $classNames) {
                $taken = TicketBookingSeat::where('ticket_event_id', $this->event->id)
                    ->whereIn('seat_code', $seats->pluck('code'))
                    ->pluck('seat_code');

                if ($taken->isNotEmpty()) {
                    throw $this->seatsTaken($taken->all());
                }

                $booking = $this->event->bookings()->create([
                    ...$attributes,
                    'seat_details' => $seats->map(fn (array $seat) => [
                        'code'     => $seat['code'],
                        'class_id' => $seat['class_id'],
                        'class'    => $classNames[$seat['class_id']] ?? $seat['section'],
                        'price'    => $seat['price'],
                    ])->all(),
                    'seat_count'   => $seats->count(),
                    'total_amount' => $seats->sum('price'),
                ]);

                $booking->heldSeats()->createMany($seats->map(fn (array $seat) => [
                    'ticket_event_id' => $this->event->id,
                    'seat_code'       => $seat['code'],
                    'ticket_class_id' => $seat['class_id'],
                    'price'           => $seat['price'],
                ])->all());

                return $booking;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->seatsTaken([]);
        }
    }

    /**
     * @param  list<string>  $codes
     */
    protected function seatsTaken(array $codes): ValidationException
    {
        $which = match (count($codes)) {
            0       => 'some of the seats you picked were',
            1       => "seat {$codes[0]} was",
            default => 'seats '.implode(', ', $codes).' were',
        };

        return ValidationException::withMessages([
            'seats' => "Sorry — {$which} just booked by someone else. Please choose other seats.",
        ]);
    }
}
