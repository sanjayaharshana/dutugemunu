<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TicketBooking;
use App\Models\TicketBookingSeat;
use App\Models\TicketEvent;
use App\Models\TicketPayment;
use App\Support\GatewayException;
use App\Support\MastercardGateway;
use App\Support\TicketBooker;
use App\Support\TicketCheckout;
use App\Support\TicketMailer;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketBookingController extends Controller
{
    /** What "Clear bookings" can delete: status (or all) => how to name those bookings. */
    public const CLEAR_SCOPES = [
        TicketBooking::STATUS_CANCELLED => 'cancelled bookings',
        TicketBooking::STATUS_PENDING => 'unpaid bookings',
        'all' => 'bookings',
    ];

    /** The event's seat chart, also used to enter bookings taken over the phone or in person. */
    public function create(TicketEvent $event): View
    {
        $taken = $event->heldSeats()
            ->with('booking:id,reference,customer_name,status')
            ->get()
            ->mapWithKeys(fn (TicketBookingSeat $seat) => [$seat->seat_code => $seat->booking])
            ->all();

        return view('admin.ticket-bookings.create', [
            'event' => $event->load('classes'),
            'taken' => $taken,
        ]);
    }

    public function store(Request $request, TicketEvent $event): RedirectResponse
    {
        $data = $request->validate([
            'seats' => ['required', 'array', 'min:1'],
            'seats.*' => ['required', 'string', 'distinct', Rule::in($event->seats()->keys()->all())],
            'customer_name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:160'],
            'status' => ['required', Rule::in([TicketBooking::STATUS_PENDING, TicketBooking::STATUS_CONFIRMED])],
            'payment_method' => ['nullable', 'required_if:status,'.TicketBooking::STATUS_CONFIRMED, Rule::in(array_keys(TicketBooking::PAYMENT_METHODS))],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'seats.required' => 'Select at least one free seat on the chart.',
            'payment_method.required_if' => 'Choose how this booking was paid.',
        ]);

        $isPaid = $data['status'] === TicketBooking::STATUS_CONFIRMED;

        $booking = (new TicketBooker($event))->book($data['seats'], [
            'customer_name' => $data['customer_name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'status' => $data['status'],
            'source' => 'admin',
            'payment_method' => $isPaid ? $data['payment_method'] : null,
            'payment_reference' => $isPaid ? ($data['payment_reference'] ?? null) : null,
            'paid_at' => $isPaid ? now() : null,
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('admin.ticket-bookings.show', $booking)
            ->with('status', "Booking {$booking->reference} saved for {$booking->seat_count} ".Str::plural('seat', $booking->seat_count).'.');
    }

    public function show(TicketBooking $booking): View
    {
        return view('admin.ticket-bookings.show', [
            'booking' => $booking,
            'event' => $booking->event()->with('classes')->firstOrFail(),
            'payments' => $booking->payments->each->setRelation('booking', $booking),
        ]);
    }

    public function update(Request $request, TicketBooking $booking): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking->update($data);

        return back()->with('status', 'Booking details updated.');
    }

    public function confirm(Request $request, TicketBooking $booking): RedirectResponse
    {
        if ($booking->isCancelled()) {
            return back()->withErrors(['status' => 'A cancelled booking cannot be marked as paid — its seats have been released. Create a new booking instead.']);
        }

        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(TicketBooking::PAYMENT_METHODS))],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $booking->markAsPaid($data['payment_method'], $data['payment_reference'] ?? null);

        return back()->with('status', "Booking {$booking->reference} marked as paid.");
    }

    /**
     * Delete a booking for good, e.g. a test or duplicate booking: its seats go back on sale and its
     * card payment records go with it. Refused while a card payment may still go through.
     */
    public function destroy(TicketBooking $booking, TicketCheckout $checkout): RedirectResponse
    {
        if ($reason = $checkout->whyNotDeletable($booking)) {
            return back()->withErrors(['payment' => "Booking {$booking->reference} was not deleted: {$reason}"]);
        }

        $event = $booking->event;
        $freedSeats = $booking->isCancelled() ? 0 : $booking->seat_count;
        $record = $this->deletionRecord($booking);

        $booking->deleteForGood();

        Log::notice("Ticket booking {$booking->reference} was deleted by ".auth()->user()->email, $record);

        $message = "Booking {$booking->reference} deleted".($freedSeats ? " — its {$freedSeats} ".Str::plural('seat', $freedSeats).' are back on sale.' : '.');

        // Its own page is gone, so from there go to the event's bookings; from the list, stay on it.
        return (str_starts_with(url()->previous(), route('admin.ticket-bookings.show', $booking))
            ? redirect()->route('admin.ticket-events.show', $event)
            : back())->with('status', $message);
    }

    /**
     * "Clear bookings": delete an event's cancelled, unpaid or all bookings at once, e.g. after
     * testing. Bookings with a card payment that may still go through are skipped and named.
     */
    public function clear(Request $request, TicketEvent $event, TicketCheckout $checkout): RedirectResponse
    {
        $data = $request->validate([
            'scope' => ['required', Rule::in(array_keys(self::CLEAR_SCOPES))],
            'confirm' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) {
                if (strtoupper(trim((string) $value)) !== 'DELETE') {
                    $fail('Type DELETE in the box to confirm.');
                }
            }],
        ], [
            'confirm.required' => 'Type DELETE in the box to confirm.',
        ]);

        $deleted = [];
        $skipped = [];
        $freedSeats = 0;

        $event->bookings()
            ->when($data['scope'] !== 'all', fn ($query) => $query->where('status', $data['scope']))
            ->lazyById()
            ->each(function (TicketBooking $booking) use ($checkout, &$deleted, &$skipped, &$freedSeats) {
                if ($checkout->whyNotDeletable($booking)) {
                    $skipped[] = $booking->reference;

                    return;
                }

                $deleted[$booking->reference] = $this->deletionRecord($booking);
                $freedSeats += $booking->isCancelled() ? 0 : $booking->seat_count;
                $booking->deleteForGood();
            });

        $label = self::CLEAR_SCOPES[$data['scope']];

        if ($deleted) {
            Log::notice('Cleared '.count($deleted)." {$label} of “{$event->title}”, by ".auth()->user()->email, $deleted);
        }

        $redirect = redirect()->route('admin.ticket-events.show', $event);

        if ($skipped) {
            $redirect->withErrors(['clear' => 'Not deleted, because a card payment for '.(count($skipped) === 1 ? 'it' : 'them').' is going through or was just made: '.implode(', ', $skipped).'. Open '.(count($skipped) === 1 ? 'it' : 'them').' to check, or try again later.']);
        }

        return $redirect->with('status', $deleted
            ? 'Deleted '.count($deleted).' '.Str::plural('booking', count($deleted)).($freedSeats ? " — {$freedSeats} ".($freedSeats === 1 ? 'seat is' : 'seats are').' back on sale.' : '.')
            : "There were no {$label} to delete.");
    }

    /**
     * What is kept in the log about a deleted booking.
     *
     * @return array{customer: string, status: string, seats: list<string>, total: int, card_payments: array<int, array<string, mixed>>}
     */
    protected function deletionRecord(TicketBooking $booking): array
    {
        return [
            'customer' => $booking->customer_name,
            'status' => $booking->status,
            'seats' => $booking->seatCodes(),
            'total' => $booking->total_amount,
            'card_payments' => $booking->payments()->get(['order_id', 'status', 'amount', 'receipt'])->toArray(),
        ];
    }

    /** Email the buyer their ticket: again, or for the first time when it was paid another way. */
    public function emailTicket(TicketBooking $booking, TicketMailer $mailer): RedirectResponse
    {
        if (! $booking->isConfirmed() || blank($booking->email)) {
            return back()->withErrors(['status' => 'Only a paid booking with an email address can be emailed its ticket. Add the buyer\'s email under “Buyer” first.']);
        }

        if (! $mailer->sendConfirmation($booking)) {
            return back()->withErrors(['status' => "The ticket could not be emailed to {$booking->email}. Check the mail settings (MAIL_ in .env) and the address, then try again."]);
        }

        return back()->with('status', "Ticket emailed to {$booking->email}.");
    }

    /** Put some seats back on sale and keep the rest of the booking. */
    public function release(Request $request, TicketBooking $booking): RedirectResponse
    {
        if ($booking->isCancelled()) {
            return back()->withErrors(['release_seats' => 'This booking is already cancelled — its seats are already released.']);
        }

        $data = $request->validate([
            'release_seats' => ['required', 'string', 'max:5000'],
        ], [
            'release_seats.required' => 'Enter the seat codes to release, e.g. VIP-12, VIP-13.',
        ]);

        $codes = collect(preg_split('/[\s,;]+/', strtoupper($data['release_seats']), -1, PREG_SPLIT_NO_EMPTY))->unique()->values();
        $notInBooking = $codes->diff($booking->seatCodes());

        if ($notInBooking->isNotEmpty()) {
            return back()->withInput()->withErrors([
                'release_seats' => 'These seats are not part of this booking: '.$notInBooking->implode(', ').'.',
            ]);
        }

        $released = $booking->releaseSeats($codes->all());

        return back()->with('status', 'Released '.implode(', ', $released).' — '.($booking->isCancelled()
            ? 'that was every seat, so the booking is now cancelled.'
            : 'they are back on sale.'));
    }

    /** Ask the bank again what happened to a card payment. */
    public function checkPayment(TicketBooking $booking, TicketPayment $payment, TicketCheckout $checkout): RedirectResponse
    {
        try {
            $payment = $checkout->settle($payment);
        } catch (GatewayException $e) {
            report($e);

            return back()->withErrors(['payment' => 'The bank\'s payment gateway could not be reached. Please try again in a few minutes.']);
        }

        return back()->with('status', "Card payment {$payment->order_id}: ".Str::lower($payment->statusLabel()).'.');
    }

    public function cancel(TicketBooking $booking, TicketCheckout $checkout, MastercardGateway $gateway): RedirectResponse
    {
        // The customer may be paying at this moment, or have paid without coming back to the website.
        if ($booking->isPending() && $gateway->isConfigured()) {
            try {
                if ($checkout->settleUnfinished($booking)) {
                    return back()->withErrors(['payment' => "Booking {$booking->reference} was not cancelled: the customer has just paid for it by card."]);
                }
            } catch (GatewayException $e) {
                report($e);

                return back()->withErrors(['payment' => 'Not cancelled: the customer started a card payment and the bank could not be reached to check it. Please try again in a few minutes.']);
            }
        }

        if (! $booking->isCancelled()) {
            $booking->cancel();
        }

        return back()->with('status', "Booking {$booking->reference} cancelled — its {$booking->seat_count} ".Str::plural('seat', $booking->seat_count).' are back on sale.');
    }
}
