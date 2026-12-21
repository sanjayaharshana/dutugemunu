<?php

namespace App\Support;

use App\Models\TicketBooking;
use App\Models\TicketEvent;
use App\Models\TicketPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Pays for ticket bookings by card.
 *
 * Nothing the payer's browser or a webhook says is taken as proof of payment: settle()
 * always asks the gateway about the order, and can safely run any number of times.
 */
class TicketCheckout
{
    public function __construct(
        protected MastercardGateway $gateway,
        protected Recaptcha $recaptcha,
        protected TicketMailer $mailer,
    ) {}

    /**
     * Whether the person looking at the website can pay by card.
     *
     * Guests can, with the live account. With the bank's test account only signed-in admins can,
     * unless MASTERCARD_TEST_PAYMENTS_FOR_EVERYONE opens it for testing: its test card numbers
     * are public, so anyone could use them to get confirmed seats without paying.
     */
    public function isOffered(): bool
    {
        return $this->gateway->isConfigured()
            && $this->recaptcha->isConfigured()
            && ($this->gateway->isOpenToEveryone() || auth()->user()?->is_admin);
    }

    /**
     * Until when a new online booking keeps its seats unpaid: only while card payment is offered,
     * since otherwise the buyer has no way to pay and the team arranges payment instead.
     */
    public function holdUntil(): ?Carbon
    {
        return $this->isOffered() ? now()->addMinutes(TicketBooking::HOLD_MINUTES) : null;
    }

    /** Whether the customer can be offered card payment for this booking right now. */
    public function isAvailableFor(TicketBooking $booking): bool
    {
        return $this->isOffered()
            && $booking->isPending()
            && ! $booking->isHoldExpired()
            && $booking->total_amount > 0
            && ! $booking->event->hasStarted()
            && ! $booking->payments()->where('status', TicketPayment::STATUS_PAID)->exists();
    }

    /**
     * Open the payment page for the booking's full amount.
     *
     * @return string the checkout session ID
     *
     * @throws GatewayException
     */
    public function start(TicketBooking $booking): string
    {
        // The payer gets the bank's full time to pay: the seats are not released meanwhile.
        if ($booking->hold_expires_at !== null) {
            $booking->update(['hold_expires_at' => max(
                $booking->hold_expires_at,
                now()->addSeconds(MastercardGateway::CHECKOUT_TIMEOUT + 300),
            )]);
        }

        $payment = $booking->payments()->make([
            'order_id' => TicketPayment::generateOrderId($booking),
            'token' => Str::random(40),
            'amount' => $booking->total_amount,
            'currency' => $this->gateway->currency(),
            'status' => TicketPayment::STATUS_STARTED,
        ]);
        $payment->setRelation('booking', $booking);

        $event = $booking->event;

        $sessionId = $this->gateway->initiateCheckout(
            $payment,
            ($event->subtitle ?: $event->title)." tickets: {$booking->seat_count} ".Str::plural('seat', $booking->seat_count),
            route('tickets.payment.return', $payment->token),
        );

        $payment->save();

        return $sessionId;
    }

    /**
     * Check every unfinished payment of a booking, in case one went through without the
     * payer coming back to the website (closed browser, lost connection).
     *
     * @return bool whether one of them turned out to be paid
     *
     * @throws GatewayException
     */
    public function settleUnfinished(TicketBooking $booking): bool
    {
        $paid = false;

        foreach ($booking->payments()->whereIn('status', [TicketPayment::STATUS_STARTED, TicketPayment::STATUS_FAILED])->get() as $payment) {
            $paid = $this->settle($payment)->isPaid() || $paid;
        }

        $booking->refresh();

        return $paid;
    }

    /**
     * Put the seats of online bookings that were not paid in time back on sale.
     *
     * Without $askBank only bookings that never started a card payment are released: that needs
     * no call to the bank, so it can run whenever someone looks at the seat map. With $askBank
     * (the scheduled check) the others are released too, once the bank says they were not paid.
     *
     * @return int how many bookings were released
     */
    public function releaseExpiredHolds(?TicketEvent $event = null, bool $askBank = false): int
    {
        $released = 0;

        $bookings = TicketBooking::where('status', TicketBooking::STATUS_PENDING)
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<', now())
            ->when($event, fn ($query) => $query->where('ticket_event_id', $event->id))
            ->when(! $askBank, fn ($query) => $query->whereDoesntHave('payments'))
            ->get();

        foreach ($bookings as $booking) {
            try {
                if ($askBank && $booking->payments()->exists() && $this->settleUnfinished($booking)) {
                    continue;
                }
            } catch (GatewayException $e) {
                report($e);

                continue;
            }

            $released += (int) DB::transaction(function () use ($booking) {
                // Locked and checked again: the buyer may have started paying a moment ago.
                $booking = TicketBooking::lockForUpdate()->find($booking->id);

                if (! $booking?->isHoldExpired() || $booking->payments()->where('status', TicketPayment::STATUS_PAID)->exists()) {
                    return false;
                }

                $booking->cancel();
                $booking->update(['notes' => trim(($booking->notes ?? '')."\nReleased automatically: not paid within ".TicketBooking::HOLD_MINUTES.' minutes.')]);

                return true;
            });
        }

        return $released;
    }

    /**
     * Check the payments whose payer never came back to the website. Each one is looked at until
     * the bank has answered after its payment page expired, when nothing can change any more.
     *
     * @return int how many of them turned out to be paid
     */
    public function settleOverdue(): int
    {
        return TicketPayment::whereIn('status', [TicketPayment::STATUS_STARTED, TicketPayment::STATUS_FAILED])
            ->whereBetween('created_at', [now()->subWeek(), now()->subMinutes(5)])
            ->get()
            ->filter(fn (TicketPayment $payment) => $payment->checked_at === null
                || $payment->checked_at->lt($payment->created_at->addSeconds(MastercardGateway::CHECKOUT_TIMEOUT + 600)))
            ->filter(function (TicketPayment $payment) {
                try {
                    return $this->settle($payment)->isPaid();
                } catch (GatewayException $e) {
                    report($e);

                    return false;
                }
            })
            ->count();
    }

    /**
     * Why the booking cannot be deleted right now, or null if it can. Not while a card payment
     * may still go through: the money would then arrive with no booking left to show for it.
     */
    public function whyNotDeletable(TicketBooking $booking): ?string
    {
        if ($booking->isPending() && $this->gateway->isConfigured()) {
            try {
                if ($this->settleUnfinished($booking)) {
                    return 'the customer has just paid for it by card. Check it, then delete it again if you are sure.';
                }
            } catch (GatewayException $e) {
                report($e);

                return 'the customer started a card payment and the bank could not be reached to check it. Please try again in a few minutes.';
            }
        }

        $payingUntil = $booking->payments()->where('status', TicketPayment::STATUS_STARTED)->latest('id')->first()
            ?->created_at->addSeconds(MastercardGateway::CHECKOUT_TIMEOUT);

        if ($payingUntil?->isFuture()) {
            return "the customer may still be paying on the bank's page until ".$payingUntil->timezone(TicketEvent::timezone())->format('g:i a').'. Cancel it instead, or delete it after that.';
        }

        return null;
    }

    /**
     * Ask the gateway what happened to a payment, record it, and confirm the booking if it was paid.
     *
     * @throws GatewayException
     */
    public function settle(TicketPayment $payment): TicketPayment
    {
        $order = $this->gateway->retrieveOrder($payment->order_id);
        $confirmed = false;

        $payment = DB::transaction(function () use ($payment, $order, &$confirmed) {
            // Locked so that the payer's return and a webhook arriving together are handled one at a time.
            $booking = TicketBooking::lockForUpdate()->findOrFail($payment->ticket_booking_id);
            $payment = TicketPayment::lockForUpdate()->findOrFail($payment->id);
            $payment->setRelation('booking', $booking);

            $wasPaid = $payment->isPaid();
            $status = $this->statusFor($payment, $order);

            $payment->update([
                'status' => $status,
                'gateway_status' => $order['status'] ?? $payment->gateway_status,
                'receipt' => $this->receipt($order) ?? $payment->receipt,
                'paid_at' => $payment->paid_at ?? ($status === TicketPayment::STATUS_PAID ? now() : null),
                'checked_at' => now(),
            ]);

            if ($payment->isPaid() && ! $wasPaid) {
                if ($booking->isPending() && $booking->total_amount === $payment->amount) {
                    $booking->markAsPaid('online', $payment->order_id);
                    $confirmed = true;
                } else {
                    Log::warning("Card payment {$payment->order_id} was received but its booking was changed, cancelled or already paid. It may need a refund.");
                }
            }

            return $payment;
        });

        // Only once the payment is saved, so a mail problem can never undo it.
        if ($confirmed) {
            $this->mailer->sendConfirmation($payment->booking);
        }

        return $payment;
    }

    /**
     * @param  array<string, mixed>|null  $order  the gateway's order, null if it has none
     */
    protected function statusFor(TicketPayment $payment, ?array $order): string
    {
        $gatewayStatus = $order['status'] ?? null;

        if ($gatewayStatus === 'REFUNDED') {
            return TicketPayment::STATUS_REFUNDED;
        }

        // Once paid, only a full refund changes that.
        if ($payment->isPaid() || $payment->status === TicketPayment::STATUS_REFUNDED) {
            return $payment->status;
        }

        if ($gatewayStatus === 'CAPTURED') {
            if ($this->isPaidInFull($payment, $order)) {
                return TicketPayment::STATUS_PAID;
            }

            Log::error("Card payment {$payment->order_id} was captured for a different amount than requested. Check it in the bank's merchant portal.", [
                'expected' => "{$payment->currency} {$payment->amount}",
                'captured' => ($order['currency'] ?? '?').' '.($order['totalCapturedAmount'] ?? '?'),
            ]);
        }

        return in_array($gatewayStatus, ['FAILED', 'CANCELLED', 'AUTHENTICATION_UNSUCCESSFUL'], true)
            ? TicketPayment::STATUS_FAILED
            : TicketPayment::STATUS_STARTED;
    }

    /**
     * @param  array<string, mixed>  $order
     */
    protected function isPaidInFull(TicketPayment $payment, array $order): bool
    {
        return ($order['result'] ?? null) === 'SUCCESS'
            && ($order['currency'] ?? null) === $payment->currency
            && round((float) ($order['totalCapturedAmount'] ?? 0), 2) === (float) $payment->amount;
    }

    /**
     * The bank's receipt number of the successful charge.
     *
     * @param  array<string, mixed>|null  $order
     */
    protected function receipt(?array $order): ?string
    {
        $charge = collect($order['transaction'] ?? [])->first(fn ($transaction) => data_get($transaction, 'result') === 'SUCCESS'
            && in_array(data_get($transaction, 'transaction.type'), ['PAYMENT', 'CAPTURE'], true));

        return data_get($charge, 'transaction.receipt');
    }
}
