@extends('admin.layout')
@php($tz = \App\Models\TicketEvent::timezone())
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', now($tz)->format('l, j F Y'))

@section('content')
    <div class="dash-top">
        @if ($show)
            @php($free = max(0, $show['capacity'] - $show['sold'] - $show['reserved']))
            <section class="show-card" aria-label="Next ticketed event">
                @if ($show['event']->poster)<img class="show-card__poster" src="{{ asset($show['event']->poster) }}" alt="">@endif
                <div class="show-card__body">
                    <p class="show-card__when"><strong>{{ $show['countdown'] }}</strong> {{ $show['event']->localStartsAt()->format('l j F, g.i a') }}</p>
                    <h2><a href="{{ route('admin.ticket-events.show', $show['event']) }}">{{ $show['event']->title }}</a></h2>
                    @if ($show['event']->subtitle)<p class="show-card__sub">{{ $show['event']->subtitle }}</p>@endif

                    @if ($show['capacity'])
                        <div class="seat-bar" aria-hidden="true">
                            @foreach (['paid' => $show['sold'], 'held' => $show['reserved'], 'free' => $free] as $state => $seats)
                                @if ($seats > 0)<i class="seat-bar__{{ $state }}" style="flex-grow: {{ $seats }}"></i>@endif
                            @endforeach
                        </div>
                        <dl class="show-card__figures">
                            <div><dt><i class="seat-bar__paid"></i> Paid</dt><dd>{{ number_format($show['sold']) }}</dd></div>
                            <div><dt><i class="seat-bar__held"></i> Reserved</dt><dd>{{ number_format($show['reserved']) }}</dd></div>
                            <div><dt><i class="seat-bar__free"></i> Free</dt><dd>{{ number_format($free) }}</dd></div>
                            <div><dt>Collected</dt><dd title="{{ \App\Support\Money::format($show['collected']) }}">{{ \App\Support\Money::abbreviate($show['collected']) }}</dd></div>
                        </dl>
                    @endif

                    <div class="show-card__actions">
                        <a href="{{ route('admin.ticket-events.show', $show['event']) }}" class="btn btn--gold">Manage bookings</a>
                        <a href="{{ route('admin.ticket-events.bookings.create', $show['event']) }}" class="btn btn--on-dark">Seat chart</a>
                    </div>
                </div>
            </section>
        @else
            <section class="show-card show-card--empty" aria-label="Ticketed events">
                <div class="show-card__body">
                    <h2>No ticketed event coming up</h2>
                    <p class="show-card__sub">Create one to sell numbered seats online.</p>
                    <div class="show-card__actions"><a href="{{ route('admin.ticket-events.create') }}" class="btn btn--gold">New ticketed event</a></div>
                </div>
            </section>
        @endif

        <section class="panel todo">
            <h2>Needs your attention</h2>
            @if (array_sum(array_column($todo, 'count')) === 0)
                <p class="todo__done">@include('admin._icon', ['name' => 'check']) All caught up.</p>
            @else
                <ul>
                    @foreach ($todo as $item)
                        @if ($item['count'] > 0)
                            <li>
                                <a href="{{ $item['url'] }}" @class(['is-urgent' => $item['urgent']])>
                                    @include('admin._icon', ['name' => $item['icon']])
                                    <span>{{ $item['label'] }}</span>
                                    <b>{{ number_format($item['count']) }}</b>
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            @endif
            <a class="todo__funds" href="{{ route('admin.funds.index') }}" title="{{ $fundBalanceExact }}">
                <span>Fund balance</span> <b>{{ $fundBalance }}</b>
            </a>
        </section>
    </div>

    <nav class="counts" aria-label="Records and website content">
        <a href="{{ route('admin.members.index') }}"><b>{{ $counts['registered'] }}</b> Members</a>
        <a href="{{ route('admin.committee.index') }}"><b>{{ $counts['office_bearers'] + $counts['members'] }}</b> Committee</a>
        <a href="{{ route('admin.news.index') }}"><b>{{ $counts['news'] }}</b> News articles</a>
        <a href="{{ route('admin.events.index') }}"><b>{{ $counts['events'] }}</b> Events</a>
        <a href="{{ route('admin.media.index') }}"><b>{{ $counts['gallery'] }}</b> Gallery images</a>
        <a href="{{ route('admin.media.index') }}"><b>{{ $counts['hero'] }}</b> Hero images</a>
    </nav>

    <div class="dash-lists">
        <div class="panel">
            <div class="panel__head">
                <h2>Latest bookings</h2>
                @if ($show)<a href="{{ route('admin.ticket-events.show', $show['event']) }}">All bookings</a>@endif
            </div>
            @if ($recentBookings->isEmpty())
                <p class="muted">No bookings yet.</p>
            @else
                <ul class="feed">
                    @foreach ($recentBookings as $b)
                        <li>
                            <a href="{{ route('admin.ticket-bookings.show', $b) }}">
                                <strong>{{ $b->customer_name }}</strong>
                                <small>{{ $b->seat_count }} {{ Str::plural('seat', $b->seat_count) }} · {{ \App\Support\Money::format($b->total_amount) }} · {{ $b->created_at->timezone($tz)->format('j M, g:ia') }}</small>
                            </a>
                            <span @class(['pill', 'pill--ok' => $b->isConfirmed(), 'pill--warn' => $b->isPending(), 'pill--muted' => $b->isCancelled()])>{{ $b->isConfirmed() ? 'Paid' : ($b->isPending() ? 'Pending' : 'Cancelled') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="panel">
            <div class="panel__head">
                <h2>Latest news</h2>
                <a href="{{ route('admin.news.create') }}">+ New article</a>
            </div>
            @if ($recentNews->isEmpty())
                <p class="muted">No articles yet.</p>
            @else
                <ul class="feed">
                    @foreach ($recentNews as $a)
                        @php($live = $a->published_at && $a->published_at->isPast())
                        <li>
                            <a href="{{ route('admin.news.edit', $a) }}">
                                <strong>{{ $a->title }}</strong>
                                <small>{{ $a->published_at?->format('j M Y') ?? 'No date' }}</small>
                            </a>
                            <span @class(['pill', 'pill--ok' => $live, 'pill--muted' => ! $live])>{{ $live ? 'Live' : 'Draft' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection
