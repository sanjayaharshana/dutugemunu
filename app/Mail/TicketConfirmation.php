<?php

namespace App\Mail;

use App\Models\TicketBooking;
use App\Models\TicketEvent;
use App\Models\TicketPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * The e-ticket a buyer receives once their booking is paid: event, booking reference,
 * seats, what was paid and a link back to the printable booking page.
 */
class TicketConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    /** Width in pixels of the poster copy in the email (shown at half size, sharp on phones). */
    protected const POSTER_WIDTH = 260;

    public function __construct(public TicketBooking $booking) {}

    public function envelope(): Envelope
    {
        $event = $this->booking->event;

        return new Envelope(
            subject: 'Your tickets for '.($event->subtitle ?: $event->title).' · '.$this->booking->reference,
        );
    }

    public function content(): Content
    {
        $event = $this->booking->event()->with('classes')->firstOrFail();
        $this->booking->setRelation('event', $event);

        return new Content(
            view: 'emails.ticket-confirmation',
            text: 'emails.ticket-confirmation-text',
            with: [
                'event' => $event,
                'seats' => $this->booking->seatsByClass(),
                'payment' => $this->booking->payments()->where('status', TicketPayment::STATUS_PAID)->latest('id')->first(),
                'bookingUrl' => URL::signedRoute('tickets.booking', ['booking' => $this->booking->reference]),
                'hotlines' => $event->hotlineNumbers(),
                'crest' => public_path('images/email-crest.png'),
                'poster' => $this->posterThumbnail($event),
            ],
        );
    }

    /**
     * A small JPEG copy of the event poster, so the email stays light; null when there is none.
     */
    protected function posterThumbnail(TicketEvent $event): ?string
    {
        $path = $event->poster ? public_path($event->poster) : null;

        if (! $path || ! is_file($path) || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($path));
        $thumbnail = $image ? imagescale($image, self::POSTER_WIDTH) : false;

        if (! $thumbnail) {
            return null;
        }

        ob_start();
        imagejpeg($thumbnail, null, 80);

        return ob_get_clean() ?: null;
    }
}
