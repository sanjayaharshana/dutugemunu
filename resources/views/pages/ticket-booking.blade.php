@extends('layouts.app')

@php
    $hotlines = $event->hotlineNumbers();
    $callLinks = collect($hotlines)->map(fn ($l) => '<a href="'.e(\App\Models\TicketEvent::telLink($l)).'">'.e($l).'</a>')->join(' / ');
@endphp

@section('title', 'Booking '.$booking->reference.' — '.($event->subtitle ?: $event->title))

@push('head')
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="{{ asset('css/seat-map.css') }}">
@endpush

@section('content')

<section class="section section--cream tk-confirm">
    <div class="wrap wrap--narrow">

        @php($justPaid = session('payment') === 'paid' && $booking->isConfirmed())
        @php($payBy = $booking->hold_expires_at?->timezone(\App\Models\TicketEvent::timezone())->format('g:i a'))

        @if (session('booked') || $justPaid)
            <div class="tk-confirm__hello">
                <svg class="oly-success__check" viewBox="0 0 80 80" fill="none" aria-hidden="true">
                    <circle class="oly-success__ring" cx="40" cy="40" r="36" stroke="currentColor" stroke-width="4"/>
                    <path class="oly-success__tick" d="M24 42 L35 53 L57 29" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                @if ($justPaid)
                    <h1 lang="si">ගෙවීම සාර්ථකයි!</h1>
                    <p>Thank you, {{ $booking->customer_name }}. We received your payment and your seats are confirmed. Please keep this page or your booking reference.</p>
                    @if ($booking->ticket_emailed_at && $booking->email)
                        <p class="tk-emailed">We have also emailed your ticket to <strong>{{ $booking->email }}</strong>.</p>
                    @endif
                @elseif ($canPayOnline && $booking->isOnHold())
                    <h1 lang="si">ඔබේ ආසන තාවකාලිකව වෙන්කර ඇත</h1>
                    <p>Thank you, {{ $booking->customer_name }}. Your seats are held for you until <strong>{{ $payBy }}</strong>. Pay by card below to confirm them; unpaid seats go back on sale after that.</p>
                @else
                    <h1 lang="si">ඔබේ ආසන වෙන්කර ඇත!</h1>
                    <p>Thank you, {{ $booking->customer_name }}. Your seats are reserved. Please keep this page or your booking reference.</p>
                @endif
            </div>
        @endif

        @if ($unappliedPayment)
            <div class="tk-errors" role="alert">
                <strong>We received a card payment of Rs. {{ number_format($unappliedPayment->amount) }} that does not match this booking any more.</strong>
                <p>The booking was changed, cancelled or paid another way in the meantime. Please do not pay again. Our team will contact you{!! $hotlines ? ', or you can call '.$callLinks : '' !!}. Payment reference: <strong>{{ $unappliedPayment->order_id }}</strong>.</p>
            </div>
        @elseif ($booking->isPending() && in_array(session('payment'), ['robot', 'started', 'failed', 'unavailable', 'unknown'], true))
            <div class="tk-errors" role="alert">
                @switch (session('payment'))
                    @case('robot')
                        <strong>Please tick "I'm not a robot" before you pay.</strong>
                        <p>Your seats are still held. Tick the box below and try again.</p>
                        @break
                    @case('failed')
                        <strong>The card payment was not approved.</strong>
                        <p>Your seats are still held. You can try again below, or use another card.</p>
                        @break
                    @case('started')
                        <strong>The card payment was not completed.</strong>
                        <p>Your seats are still held. You can pay below when you are ready.</p>
                        @break
                    @case('unavailable')
                        <strong>The card payment page is not available right now.</strong>
                        <p>Your seats are still held. Please try again in a few minutes{!! $hotlines ? ', or call '.$callLinks : '' !!}.</p>
                        @break
                    @case('unknown')
                        <strong>We could not check your payment with the bank yet.</strong>
                        <p>Your seats are still held. If your bank shows a charge, please do not pay again{!! $hotlines ? ' — call '.$callLinks.' and quote <strong>'.e($booking->reference).'</strong>' : '' !!}.</p>
                        @break
                @endswitch
            </div>
        @endif

        <article class="ticket">
            <header @class(['ticket__head', 'ticket__head--solo' => ! $event->poster])>
                @if ($event->poster)
                    <img src="{{ asset($event->poster) }}" alt="">
                @endif
                <div>
                    @if ($event->kind)<p class="ticket__kicker">{{ $event->kind }}</p>@endif
                    <h2>{{ $event->title }}</h2>
                    <p>{{ $event->dateLabel() }}</p>
                    <p>{{ $event->venue }}</p>
                </div>
            </header>

            <div class="ticket__tear" aria-hidden="true"></div>

            <div class="ticket__body">
                <div class="ticket__ref">
                    <span><span lang="si">වෙන්කිරීම් අංකය</span> &middot; Booking reference</span>
                    <strong>{{ $booking->reference }}</strong>
                    <span class="tk-status tk-status--{{ $booking->status }}">{{ $booking->statusLabel() }}</span>
                </div>

                <table class="ticket__table">
                    <thead>
                        <tr><th>Ticket</th><th>Seats</th><th class="num">Amount</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($booking->seatsByClass() as $group)
                            <tr>
                                <td>
                                    <strong>{{ $group['label'] }}</strong>
                                    <small>{{ $group['count'] }} &times; Rs. {{ number_format($group['price']) }}</small>
                                </td>
                                <td>
                                    <span class="ticket__seats">
                                        @foreach ($group['codes'] as $code)
                                            <span class="tk-chip tk-chip--{{ $group['tone'] }} tk-chip--static">{{ $code }}</span>
                                        @endforeach
                                    </span>
                                </td>
                                <td class="num">Rs. {{ number_format($group['subtotal']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2"><span lang="si">මුළු මුදල</span> &middot; Total ({{ $booking->seat_count }} {{ Str::plural('seat', $booking->seat_count) }})</th>
                            <th class="num">Rs. {{ number_format($booking->total_amount) }}</th>
                        </tr>
                    </tfoot>
                </table>

                <dl class="ticket__who">
                    <div><dt>Name</dt><dd>{{ $booking->customer_name }}</dd></div>
                    @if ($booking->phone)
                        <div><dt>Phone</dt><dd>{{ $booking->phone }}</dd></div>
                    @endif
                    <div><dt>Booked on</dt><dd>{{ $booking->created_at->timezone(\App\Models\TicketEvent::timezone())->format('j M Y, g:i a') }}</dd></div>
                </dl>

                @if ($canPayOnline)
                    <div class="ticket__next">
                        <h3 lang="si">කාඩ්පතෙන් දැන්ම ගෙවන්න</h3>
                        @if ($isTestPayment)
                            @if ($testPaymentsForEveryone)
                                <p class="tk-test">Test mode: card payment is open to every visitor for testing. Use the bank's test cards; no money is taken.</p>
                            @else
                                <p class="tk-test">Test mode: only signed-in admins see this. Use the bank's test cards; no money is taken. Cancel the booking afterwards to free its seats.</p>
                            @endif
                        @endif
                        @if ($booking->isOnHold())
                            <p lang="si">ඔබේ ආසන තහවුරු කිරීමට {{ $payBy }}ට පෙර කාඩ්පතෙන් ගෙවන්න.</p>
                            <p>Your seats are held until <strong>{{ $payBy }}</strong>. Pay by card on our bank's secure payment page to confirm them; if they are not paid by then, they go back on sale. This website never sees your card details.</p>
                        @else
                            <p>Your seats are held for you. Pay by card on our bank's secure payment page to confirm them now. This website never sees your card details.</p>
                        @endif
                        <form method="POST" action="{{ URL::signedRoute('tickets.pay', ['booking' => $booking->reference]) }}" class="no-print">
                            @csrf
                            <div class="field tk-email">
                                <label for="ticket_email"><span lang="si">ටිකට්පත ඊමේල් කරන්න</span> &middot; Email my ticket to <span class="tk-optional">(optional)</span></label>
                                <input type="email" id="ticket_email" name="email" value="{{ old('email', $booking->email) }}" maxlength="160" autocomplete="email" placeholder="you@example.com" @error('email') aria-invalid="true" aria-describedby="ticket_email_error" @enderror>
                                @error('email')
                                    <p class="tk-field-error" id="ticket_email_error">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="g-recaptcha" data-sitekey="{{ $recaptchaSiteKey }}"></div>
                            <button type="submit" class="btn btn--primary tk-submit">
                                <span lang="si">කාඩ්පතෙන් ගෙවන්න</span> &middot; Pay Rs. {{ number_format($booking->total_amount) }} by card
                            </button>
                        </form>
                        @include('partials.payment-logos')
                        @if ($booking->isOnHold())
                            @if ($hotlines)
                                <p class="ticket__lines">Questions? Call {!! $callLinks !!} and quote <strong>{{ $booking->reference }}</strong>.</p>
                            @endif
                        @else
                            <p class="ticket__lines">Prefer to pay another way? Our team will call you{{ $booking->phone ? ' on '.$booking->phone : '' }} to arrange it{!! $hotlines ? ', or call '.$callLinks.' and quote <strong>'.e($booking->reference).'</strong>' : '' !!}.</p>
                        @endif
                    </div>
                @elseif ($booking->isHoldExpired())
                    <div class="ticket__next">
                        <h3>The time to pay has run out</h3>
                        <p>A card payment was started for this booking, so we are checking with the bank before the seats are released. Please look again in a few minutes{!! $hotlines ? ', or call '.$callLinks.' and quote <strong>'.e($booking->reference).'</strong>' : '' !!}.</p>
                    </div>
                @elseif ($booking->isPending())
                    <div class="ticket__next">
                        <h3 lang="si">ඊළඟට කුමක්ද?</h3>
                        <p lang="si">ඔබේ ආසන අප ඔබ වෙනුවෙන් වෙන්කර තබා ඇත. ගෙවීම තහවුරු කිරීම සඳහා අපගේ කණ්ඩායම ඉක්මනින් ඔබව අමතනු ඇත.</p>
                        <p>Your seats are held for you. Our team will call you{{ $booking->phone ? ' on '.$booking->phone : '' }} to arrange payment.</p>
                        @if ($hotlines)
                            <p class="ticket__lines">Questions? Call {!! $callLinks !!} and quote <strong>{{ $booking->reference }}</strong>.</p>
                        @endif
                    </div>
                @elseif ($booking->isConfirmed())
                    <div class="ticket__next ticket__next--ok">
                        <h3 lang="si">ගෙවීම ලැබී ඇත — ස්තුතියි!</h3>
                        <p>Payment received. Please show this booking reference at the entrance on the day of the event.</p>
                    </div>
                @else
                    <div class="ticket__next ticket__next--off">
                        @if ($booking->wasReleasedUnpaid())
                            <h3 lang="si">ගෙවීමට ලබා දුන් කාලය අවසන්</h3>
                            <p>These seats were not paid for within {{ \App\Models\TicketBooking::HOLD_MINUTES }} minutes, so they went back on sale. Nothing was charged.</p>
                            <p>To book again, choose seats on the seat map{!! $hotlines ? ' or call '.$callLinks : '' !!}.</p>
                        @else
                        <h3>This booking was cancelled</h3>
                        <p>The seats have been released. To book again, choose new seats on the seat map{!! $hotlines ? ' or call '.$callLinks : '' !!}.</p>
                        @endif
                    </div>
                @endif
            </div>
        </article>

        <div class="ticket__actions no-print">
            <button type="button" class="btn btn--ghost" onclick="window.print()">Print / Save as PDF</button>
            <a href="{{ route('tickets.show', $event) }}" class="btn btn--primary">Back to seat map</a>
        </div>
    </div>
</section>

@endsection

@if ($canPayOnline)
    @push('scripts')
        <script>
            // The normal tick box is 304px wide: use the small one where that does not fit.
            document.querySelectorAll('.g-recaptcha').forEach(function (box) {
                if (box.clientWidth < 304) { box.dataset.size = 'compact'; }
            });
        </script>
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endpush
@endif
