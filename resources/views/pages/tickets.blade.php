@extends('layouts.app')

@section('title', 'Tickets')
@section('meta_description', 'Book seats online for upcoming shows and events of the Dutugemunu College Old Students\' Association, Buttala.')

@section('content')

@include('partials.page-hero', [
    'title'    => 'Tickets',
    'crumb'    => 'Tickets',
    'subtitle' => 'Choose your seats and book online for our upcoming shows and events.',
])

<section class="section section--cream">
    <div class="wrap">
        @if ($events->isEmpty())
            <div class="tk-closed">
                <h3>No events on sale right now</h3>
                <p>Please check back soon, or follow our <a href="{{ route('news') }}">news &amp; events</a>.</p>
            </div>
        @else
            <div class="tk-events">
                @foreach ($events as $event)
                    @php($capacity = $event->seats()->count())
                    @php($soldOut = $capacity > 0 && $event->held_seats_count >= $capacity)
                    <article class="tk-event">
                        <a href="{{ route('tickets.show', $event) }}" class="tk-event__poster" tabindex="-1" aria-hidden="true">
                            @if ($event->poster)
                                <img src="{{ asset($event->poster) }}" alt="" loading="lazy">
                            @else
                                <span>{{ mb_substr($event->title, 0, 1) }}</span>
                            @endif
                        </a>
                        <div class="tk-event__body">
                            @if ($event->kind)<p class="tk-event__kind">{{ $event->kind }}</p>@endif
                            <h2><a href="{{ route('tickets.show', $event) }}">{{ $event->title }}</a></h2>
                            @if ($event->subtitle)<p class="tk-event__sub">{{ $event->subtitle }}</p>@endif
                            <p class="tk-event__meta">{{ $event->dateLabel() }}<br>{{ $event->venue }}</p>
                            @if ($event->lowestPrice() !== null)
                                <p class="tk-event__price">From <strong>Rs. {{ number_format($event->lowestPrice()) }}</strong></p>
                            @endif
                            <div class="tk-event__cta">
                                @if ($soldOut)
                                    <span class="tk-status tk-status--cancelled">Sold out</span>
                                @elseif ($event->isBookingOpen())
                                    <a href="{{ route('tickets.show', $event) }}" class="btn btn--primary">Book seats</a>
                                @else
                                    <a href="{{ route('tickets.show', $event) }}" class="btn btn--ghost">Details</a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

@endsection
