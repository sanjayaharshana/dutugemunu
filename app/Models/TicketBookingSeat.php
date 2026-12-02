<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A seat currently held by a pending or confirmed booking (the row is deleted when the seat is released). */
class TicketBookingSeat extends Model
{
    protected $fillable = ['ticket_event_id', 'seat_code', 'ticket_class_id', 'price'];

    /**
     * @return BelongsTo<TicketBooking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(TicketBooking::class, 'ticket_booking_id');
    }
}
