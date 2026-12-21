@extends('layouts.app')

@php($hotlines = $event->hotlineNumbers())

@section('title', 'Pay for booking '.$booking->reference)

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')

<section class="section section--cream tk-confirm">
    <div class="wrap wrap--narrow">
        <div class="tk-card tk-checkout">
            <div data-checkout-opening>
                <h1 lang="si">ගෙවීම් පිටුවට යමින්…</h1>
                <p>Taking you to the bank's secure payment page to pay <strong>Rs. {{ number_format($booking->total_amount) }}</strong> for booking <strong>{{ $booking->reference }}</strong>.</p>
                <noscript><p>Card payment needs JavaScript. Please turn it on in your browser and try again.</p></noscript>
            </div>
            <div data-checkout-error role="alert" hidden>
                <h1>The payment page did not open</h1>
                <p>You have not been charged, and your seats are still held. Please go back to your booking and try again{{ $hotlines ? ', or call '.implode(' / ', $hotlines) : '' }}.</p>
            </div>
            <div class="ticket__actions">
                <button type="button" class="btn btn--primary" data-checkout-open hidden>Continue to payment</button>
                <a href="{{ $bookingUrl }}" class="btn btn--ghost">Back to my booking</a>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
    <script>
        // Also called by the gateway's library (data-error below) when it cannot open the payment page.
        function ticketCheckoutError(error) {
            if (error) { console.error('Payment page error', error); }
            document.querySelector('[data-checkout-opening]').hidden = true;
            document.querySelector('[data-checkout-open]').hidden = true;
            document.querySelector('[data-checkout-error]').hidden = false;
        }
    </script>
    <script src="{{ $scriptUrl }}" data-error="ticketCheckoutError"></script>
    <script>
        (function () {
            if (!window.Checkout) { return ticketCheckoutError(); }

            var button = document.querySelector('[data-checkout-open]');
            button.hidden = false;
            button.addEventListener('click', function () { Checkout.showPaymentPage(); });

            Checkout.configure({ session: { id: @json($sessionId) } });
            Checkout.showPaymentPage();
        })();
    </script>
@endpush
