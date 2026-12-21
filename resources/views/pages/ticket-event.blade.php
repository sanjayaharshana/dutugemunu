@extends('layouts.app')

@php
    $name = $event->subtitle ?: $event->title;
    $hotlines = $event->hotlineNumbers();
    $open = $event->isBookingOpen();
@endphp

@section('title', $name.' — Book Your Seats')
@section('meta_description', $name.($event->subtitle ? ' ('.$event->title.')' : '').' at '.($event->venue_note ?: $event->venue).' — '.$event->localStartsAt()->format('l j F Y, g.i a').'. Choose your seats and book online.')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/seat-map.css') }}">
    <meta property="og:title" content="{{ $event->title }}{{ $event->subtitle ? ' — '.$event->subtitle : '' }} | Book your seats">
    <meta property="og:description" content="{{ $event->dateLabel() }} · {{ $event->venue }}">
    @if ($event->poster)<meta property="og:image" content="{{ asset($event->poster) }}">@endif
    @unless ($event->is_published)<meta name="robots" content="noindex, nofollow">@endunless
@endpush

@section('content')

@unless ($event->is_published)
    <div class="tk-draft">Preview — this event is a draft and is only visible to admins.</div>
@endunless

{{-- ============================================================ Event hero --}}
<section class="show-hero">
    <div @class(['wrap', 'show-hero__grid', 'show-hero__grid--solo' => ! $event->poster])>
        @if ($event->poster)
            <figure class="show-hero__poster">
                <img src="{{ asset($event->poster) }}" alt="{{ $name }} poster">
            </figure>
        @endif

        <div class="show-hero__info">
            @if ($event->kind)<p class="show-hero__kicker">{{ $event->kind }}</p>@endif
            <h1>{{ $event->title }}</h1>
            @if ($event->subtitle)<p class="show-hero__en">{{ $event->subtitle }}</p>@endif

            @if ($event->tagline)
                <p class="show-hero__tag">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M13.5 2.5s1 2.6-.6 5.2c-1.2 1.9-3.4 2.6-3.4 5.3 0 1.4.7 2.5 1.6 3.1-.2-1.6.6-2.9 1.9-3.8 1.6 1.3 2.4 2.6 2.4 4.1a5.4 5.4 0 0 0 4.1-5.2c0-4.4-3.7-6.4-6-8.7zM12 22a7 7 0 0 1-7-7c0-2.8 1.5-4.6 2.9-6 .3 1.2.9 2.2 1.8 2.9C9.2 7.3 11 4.6 13.5 2.5 15.8 4.8 19 7 19 12.1A7 7 0 0 1 12 22z"/></svg>
                    {{ $event->tagline }}
                </p>
            @endif

            @if ($event->description)
                <p class="show-hero__blurb">{!! nl2br(e($event->description)) !!}</p>
            @endif

            <ul class="show-facts">
                <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
                    <span><strong>{{ $event->dateLabel() }}</strong>@if ($event->date_label)<small>{{ $event->localStartsAt()->format('l, j F Y \a\t g.i a') }}</small>@endif</span>
                </li>
                <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 22s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    <span><strong>{{ $event->venue }}</strong>@if ($event->venue_note)<small>{{ $event->venue_note }}</small>@endif</span>
                </li>
            </ul>

            @if ($event->classes->isNotEmpty())
                <div class="tiers">
                    @foreach ($event->classes as $class)
                        <div class="tier tier--{{ $class->tone }}">
                            <span class="tier__name">{{ $class->displayName() }}</span>
                            <span class="tier__price">Rs. {{ number_format($class->price) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="show-hero__actions">
                @if ($open)
                    <a href="#seats" class="btn btn--gold">ආසන තෝරන්න &middot; Choose seats</a>
                @endif
                @if ($hotlines)
                    <a href="{{ \App\Models\TicketEvent::telLink($hotlines[0]) }}" class="btn btn--ondark">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"/></svg>
                        {{ $hotlines[0] }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- ============================================================ Seat selection --}}
<section class="section section--cream" id="seats">
    <div class="wrap">
        <div class="section-head">
            <span class="eyebrow">Book online</span>
            <h2 lang="si">ඔබේ ආසන අදම වෙන්කරගන්න!</h2>
            <p class="lead" style="margin:0">Tap the seats you want on the map, then enter your name and phone number to reserve them. <span lang="si">සිතියමේ ඔබට අවශ්‍ය ආසන මත තට්ටු කර, ඔබේ නම සහ දුරකථන අංකය ඇතුළත් කරන්න.</span></p>
        </div>

        @if (! $open)
            <div class="tk-closed">
                <h3 lang="si">ඔන්ලයින් වෙන්කිරීම් දැනට වසා ඇත</h3>
                <p>{{ $event->hasStarted() ? 'This event has already taken place.' : 'Online booking is not open for this event right now.' }}@if ($hotlines && ! $event->hasStarted()) For tickets, please call:@endif</p>
                @if ($hotlines && ! $event->hasStarted())
                    <p class="tk-closed__lines">
                        @foreach ($hotlines as $line)
                            <a href="{{ \App\Models\TicketEvent::telLink($line) }}">{{ $line }}</a>
                        @endforeach
                    </p>
                @endif
            </div>
        @else
            {{-- Problems with the name, phone or email are shown at those fields instead. --}}
            @php($seatErrors = collect($errors->getMessages())->except(['customer_name', 'phone', 'email'])->flatten())
            @if ($seatErrors->isNotEmpty())
                <div class="tk-errors" role="alert">
                    <strong>Please check the following:</strong>
                    <ul>
                        @foreach ($seatErrors as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('tickets.store', $event) }}" class="tk-layout" data-seat-form
                  data-max="{{ $event->max_seats_per_booking }}"
                  data-categories="{{ json_encode($event->classes->mapWithKeys(fn ($c) => [$c->id => ['label' => $c->displayName()]])) }}"
                  data-availability-url="{{ route('tickets.availability', $event) }}">
                @csrf

                <div class="tk-map">
                    <p class="tk-notice" data-seat-notice role="status" hidden></p>
                    @include('partials.seat-map', ['event' => $event, 'mode' => 'public', 'taken' => $taken, 'selected' => (array) old('seats', [])])
                </div>

                <div class="tk-card tk-details" id="tk-details" data-summary>
                    <div class="tk-details__seats">
                        <h3><span lang="si">ඔබ තෝරාගත් ආසන</span> <small>Your seats</small></h3>

                        <p class="tk-empty" data-summary-empty>
                            <span lang="si">තවම ආසන තෝරා නැත.</span><br>
                            Tap a seat on the map above to select it.
                        </p>
                        <div class="tk-chips" data-summary-chips aria-live="polite"></div>
                        <dl class="tk-lines" data-summary-lines></dl>

                        <div class="tk-total">
                            <span><span lang="si">මුළු මුදල</span> &middot; Total <small data-summary-count>0 seats</small></span>
                            <strong data-summary-total>Rs. 0</strong>
                        </div>

                        <div class="tk-pay-note">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg>
                            <span>
                                @if ($cardPayments)
                                    <span lang="si">ආසන වෙන්කළ පසු, විනාඩි {{ \App\Models\TicketBooking::HOLD_MINUTES }}ක් ඇතුළත ඊළඟ පිටුවෙන් කාඩ්පතෙන් ගෙවන්න.</span>
                                    After reserving, pay by card on the next page within {{ \App\Models\TicketBooking::HOLD_MINUTES }} minutes to confirm your seats. Unpaid seats go back on sale.
                                @else
                                    <span lang="si">ඔබේ ආසන අප වෙන්කර තබන අතර, ගෙවීම තහවුරු කිරීමට අපගේ කණ්ඩායම ඔබව අමතනු ඇත.</span>
                                    Online card payment is coming soon — for now, we'll call you to arrange payment.
                                @endif
                            </span>
                        </div>
                        @if ($cardPayments)
                            @include('partials.payment-logos')
                        @endif
                    </div>

                    <div class="tk-details__form">
                        <h3><span lang="si">ඔබේ විස්තර</span> <small>Your details</small></h3>

                        <div class="field">
                            <label for="customer_name"><span lang="si">ඔබේ නම</span> (Your name)</label>
                            <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" maxlength="160" autocomplete="name" required
                                   @error('customer_name') aria-invalid="true" aria-describedby="customer_name_error" @enderror>
                            @error('customer_name')<p class="tk-field-error" id="customer_name_error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="phone"><span lang="si">දුරකථන අංකය</span> (Phone / WhatsApp)</label>
                            {{-- Same rule as the server, so a mistyped number is caught here without reloading the page. --}}
                            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" maxlength="20" placeholder="e.g. 071 234 5678" autocomplete="tel" inputmode="tel" required
                                   pattern="\+?[0-9][0-9\s\-]{8,18}"
                                   data-invalid-message="කරුණාකර නිවැරදි දුරකථන අංකයක් ඇතුළත් කරන්න · Please enter a valid phone number, e.g. 071 234 5678."
                                   @error('phone') aria-invalid="true" aria-describedby="phone_error" @enderror>
                            @error('phone')<p class="tk-field-error" id="phone_error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="email">Email <span class="tk-optional">(optional{{ $cardPayments ? ': we email your ticket here once paid' : '' }})</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="160" autocomplete="email"
                                   @error('email') aria-invalid="true" aria-describedby="email_error" @enderror>
                            @error('email')<p class="tk-field-error" id="email_error">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit" class="btn btn--primary tk-submit" data-submit>
                            <span lang="si">ආසන වෙන්කරන්න</span> &middot; Reserve seats
                        </button>
                        <p class="form__note">
                            Up to {{ $event->max_seats_per_booking }} seats per booking.
                            @if ($hotlines)
                                Need more, or prefer to book by phone? Call
                                {!! collect($hotlines)->map(fn ($l) => '<a href="'.e(\App\Models\TicketEvent::telLink($l)).'">'.e($l).'</a>')->join(' / ') !!}.
                            @endif
                            See our <a href="{{ route('refund-policy') }}">refund policy</a>.
                        </p>
                    </div>
                </div>

                <div class="tk-bar" data-summary-bar>
                    <span><strong data-summary-count>0 seats</strong> &middot; <span data-summary-total>Rs. 0</span></span>
                    <a href="#tk-details" class="btn btn--gold">Continue &rarr;</a>
                </div>
            </form>
        @endif
    </div>
</section>

{{-- ============================================================ Hotlines --}}
@if ($hotlines && ! $event->hasStarted())
    <section class="section--tight section--maroon">
        <div class="wrap tk-hotlines">
            <div>
                <h2 lang="si">දුරකථනයෙන් වෙන්කරගන්න</h2>
                <p>Prefer to book by phone? Call or WhatsApp our ticket hotlines.</p>
            </div>
            <div class="tk-hotlines__numbers">
                @foreach ($hotlines as $line)
                    <a href="{{ \App\Models\TicketEvent::telLink($line) }}" class="tk-hotline">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"/></svg>
                        {{ $line }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif

@endsection

@push('scripts')
    <script src="{{ asset('js/seat-map.js') }}?v={{ filemtime(public_path('js/seat-map.js')) }}" defer></script>
@endpush
