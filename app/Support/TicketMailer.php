<?php

namespace App\Support;

use App\Mail\TicketConfirmation;
use App\Models\TicketBooking;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails buyers their confirmed tickets.
 */
class TicketMailer
{
    /**
     * Email the buyer their ticket, if the booking is paid and has an email address.
     *
     * A mail server problem is reported but never undoes or hides a confirmed payment:
     * the booking simply stays "not emailed" and an admin can send it again.
     */
    public function sendConfirmation(TicketBooking $booking): bool
    {
        if (! $booking->isConfirmed() || blank($booking->email)) {
            return false;
        }

        try {
            Mail::to($booking->email, $booking->customer_name)->send(new TicketConfirmation($booking));
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        $booking->update(['ticket_emailed_at' => now()]);

        return true;
    }
}
