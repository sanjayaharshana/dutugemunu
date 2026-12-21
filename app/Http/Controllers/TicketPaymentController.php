<?php

namespace App\Http\Controllers;

use App\Models\TicketBooking;
use App\Models\TicketPayment;
use App\Support\GatewayException;
use App\Support\MastercardGateway;
use App\Support\Recaptcha;
use App\Support\TicketCheckout;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class TicketPaymentController extends Controller
{
    public function __construct(
        protected TicketCheckout $checkout,
        protected MastercardGateway $gateway,
    ) {}

    /** "Pay by card" on the booking page: opens the bank's payment page. */
    public function store(Request $request, TicketBooking $booking, Recaptcha $recaptcha): View|RedirectResponse
    {
        if (! $this->checkout->isAvailableFor($booking)) {
            return $this->backToBooking($booking);
        }

        // Where to email the ticket once paid. The form always sends the field; empty means "don't".
        if ($request->has('email')) {
            $validator = Validator::make($request->only('email'), ['email' => ['nullable', 'email', 'max:160']]);

            if ($validator->fails()) {
                return redirect()->to($this->bookingUrl($booking))->withErrors($validator)->withInput($request->only('email'));
            }

            $booking->update(['email' => $validator->validated()['email'] ?? null]);
        }

        $answer = $request->input('g-recaptcha-response');

        try {
            if (! $recaptcha->passes(is_string($answer) ? $answer : null)) {
                return $this->backToBooking($booking, 'robot');
            }

            // Never charge twice: an earlier attempt may have gone through without us hearing about it.
            if ($this->checkout->settleUnfinished($booking)) {
                return $this->backToBooking($booking, 'paid');
            }

            $sessionId = $this->checkout->start($booking);
        } catch (GatewayException|HttpClientException $e) {
            report($e);

            return $this->backToBooking($booking, 'unavailable');
        }

        return view('pages.ticket-checkout', [
            'booking' => $booking,
            'event' => $booking->event,
            'sessionId' => $sessionId,
            'scriptUrl' => $this->gateway->scriptUrl(),
            'bookingUrl' => $this->bookingUrl($booking),
        ]);
    }

    /**
     * Where the payment page sends the payer afterwards, whether they paid, cancelled or ran out
     * of time. The link carries no proof of payment, so the gateway is asked what happened.
     */
    public function complete(TicketPayment $payment): RedirectResponse
    {
        try {
            $payment = $this->checkout->settle($payment);
        } catch (GatewayException $e) {
            report($e);

            return $this->backToBooking($payment->booking, 'unknown');
        }

        return $this->backToBooking($payment->booking, $payment->status);
    }

    /** The gateway reports every change to an order here, even if the payer never comes back. */
    public function webhook(Request $request): Response
    {
        abort_unless($this->gateway->isWebhookSecret($request->header('X-Notification-Secret')), 403);

        $orderId = $request->input('order.id');
        $payment = is_string($orderId) ? TicketPayment::where('order_id', $orderId)->first() : null;

        if ($payment) {
            try {
                $this->checkout->settle($payment);
            } catch (GatewayException $e) {
                report($e);

                // Anything but a 2xx makes the gateway send the notification again later.
                return response('Try again later', 503);
            }
        }

        return response('OK');
    }

    protected function backToBooking(TicketBooking $booking, ?string $payment = null): RedirectResponse
    {
        return redirect()->to($this->bookingUrl($booking))->with('payment', $payment);
    }

    protected function bookingUrl(TicketBooking $booking): string
    {
        return URL::signedRoute('tickets.booking', ['booking' => $booking->reference]);
    }
}
