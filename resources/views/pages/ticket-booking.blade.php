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

        @if (session('booked'))
            <div class="tk-confirm__hello">
                <svg class="oly-success__check" viewBox="0 0 80 80" fill="none" aria-hidden="true">
                    <circle class="oly-success__ring" cx="40" cy="40" r="36" stroke="currentColor" stroke-width="4"/>
                    <path class="oly-success__tick" d="M24 42 L35 53 L57 29" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <h1 lang="si">ඔබේ ආසන වෙන්කර ඇත!</h1>
                <p>Thank you, {{ $booking->customer_name }}. Your seats are reserved. Please keep this page or your booking reference.</p>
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

                @if ($booking->isPending())
                    <div class="ticket__next">
                        <h3 lang="si">ඊළඟට කුමක්ද?</h3>
                        <p lang="si">ඔබේ ආසන අප ඔබ වෙනුවෙන් වෙන්කර තබා ඇත. ගෙවීම තහවුරු කිරීම සඳහා අපගේ කණ්ඩායම ඉක්මනින් ඔබව අමතනු ඇත.</p>
                        <p>Your seats are held for you. Our team will call you{{ $booking->phone ? ' on '.$booking->phone : '' }} to arrange payment. Online payment will be available soon.</p>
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
                        <h3>This booking was cancelled</h3>
                        <p>The seats have been released. To book again, choose new seats on the seat map{!! $hotlines ? ' or call '.$callLinks : '' !!}.</p>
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
