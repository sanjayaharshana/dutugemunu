<?php

namespace App\Http\Controllers;

use App\Models\TicketBooking;
use App\Models\TicketEvent;
use App\Support\MastercardGateway;
use App\Support\Recaptcha;
use App\Support\TicketBooker;
use App\Support\TicketCheckout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketBookingController extends Controller
{
    /** Upcoming ticketed events. Goes straight to the event page when there is only one. */
    public function index(TicketCheckout $checkout): View|RedirectResponse
    {
        $checkout->releaseExpiredHolds();

        $events = TicketEvent::published()->upcoming()->with('classes')->withCount('heldSeats')->get();

        if ($events->count() === 1) {
            return redirect()->route('tickets.show', $events->first());
        }

        return view('pages.tickets', ['events' => $events]);
    }

    public function show(TicketEvent $event, TicketCheckout $checkout): View
    {
        $this->ensureVisible($event);
        $checkout->releaseExpiredHolds($event);

        return view('pages.ticket-event', [
            'event' => $event->load('classes'),
            'taken' => $event->heldSeats()->pluck('seat_code')->flip()->map(fn () => true)->all(),
            'cardPayments' => $checkout->isOffered(),
        ]);
    }

    /** Seats taken right now, so an open seat map can grey out seats others have just booked. */
    public function availability(TicketEvent $event, TicketCheckout $checkout): JsonResponse
    {
        $this->ensureVisible($event);
        $checkout->releaseExpiredHolds($event);

        return response()->json([
            'taken' => $event->heldSeats()->pluck('seat_code'),
        ]);
    }

    public function store(Request $request, TicketEvent $event, TicketCheckout $checkout): RedirectResponse
    {
        $this->ensureVisible($event);
        $checkout->releaseExpiredHolds($event);

        if (! $event->isBookingOpen()) {
            $hotlines = $event->hotlineNumbers();

            return back()->withErrors([
                'seats' => 'Online booking is closed for this event.'.($hotlines ? ' Please call '.implode(' / ', $hotlines).' to book.' : ''),
            ]);
        }

        $max = $event->max_seats_per_booking;

        $data = $request->validate([
            'seats' => ['required', 'array', 'min:1', "max:{$max}"],
            'seats.*' => ['required', 'string', 'distinct', Rule::in($event->seats()->keys()->all())],
            'customer_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s\-]{8,18}$/'],
            'email' => ['nullable', 'email', 'max:160'],
        ], [
            'seats.required' => 'Please select at least one seat on the seat map. (කරුණාකර ආසන තෝරන්න)',
            'seats.max' => "You can reserve up to {$max} seats in one booking. For more seats, please call us.",
            'seats.*.in' => 'One or more of the selected seats are not for sale. Please choose your seats again.',
            'phone.regex' => 'Please enter a valid phone number, e.g. 071 234 5678.',
        ], [
            'customer_name' => 'name',
            'phone' => 'phone number',
        ]);

        $booking = (new TicketBooker($event))->book($data['seats'], [
            'customer_name' => $data['customer_name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'status' => TicketBooking::STATUS_PENDING,
            'hold_expires_at' => $checkout->holdUntil(),
            'source' => 'online',
        ]);

        return redirect()->to(URL::signedRoute('tickets.booking', ['booking' => $booking->reference]))
            ->with('booked', true);
    }

    /** The booking confirmation page. Only reachable through the signed link given after booking. */
    public function booking(TicketBooking $booking, TicketCheckout $checkout, MastercardGateway $gateway, Recaptcha $recaptcha): View
    {
        if ($booking->isHoldExpired() && $checkout->releaseExpiredHolds($booking->event) > 0) {
            $booking->refresh();
        }

        return view('pages.ticket-booking', [
            'event' => $booking->event()->with('classes')->firstOrFail(),
            'booking' => $booking,
            'canPayOnline' => $checkout->isAvailableFor($booking),
            'isTestPayment' => $gateway->isTestMode(),
            'testPaymentsForEveryone' => $gateway->isOpenToEveryone(),
            'recaptchaSiteKey' => $recaptcha->siteKey(),
            'unappliedPayment' => $booking->payments()->unapplied()->first(),
        ]);
    }

    /** Draft events are only visible to admins (as a preview). */
    protected function ensureVisible(TicketEvent $event): void
    {
        abort_unless($event->is_published || request()->user()?->is_admin, 404);
    }
}
