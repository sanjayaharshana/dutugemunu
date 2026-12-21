@extends('admin.layout')
@section('title', 'Ticketed Events')
@section('heading', 'Ticketed Events')
@section('subheading', 'Shows and events that sell numbered seats online. Each has its own seat map, prices and bookings.')

@section('actions')
    <a href="{{ route('tickets') }}" target="_blank" rel="noopener" class="btn btn--ghost">Tickets page ↗</a>
    <a href="{{ route('admin.ticket-events.create') }}" class="btn btn--primary">+ New event</a>
@endsection

@section('content')
    <div class="panel">
        @if ($events->isEmpty())
            <p class="muted">No ticketed events yet. <a href="{{ route('admin.ticket-events.create') }}">Create the first one</a>.</p>
        @else
            <div class="table-scroll">
                <table class="table">
                    <thead>
                        <tr><th>Event</th><th>Date</th><th>Status</th><th>Seats booked</th><th>Collected</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($events as $event)
                        @php
                            $s = $stats[$event->id];
                            $booked = $s['sold'] + $s['reserved'];
                            $filled = $s['capacity'] ? round($booked / $s['capacity'] * 100) : 0;
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.ticket-events.show', $event) }}"><strong>{{ $event->title }}</strong></a>
                                @if ($event->subtitle)<br><span class="muted">{{ $event->subtitle }}</span>@endif
                                <br><small class="muted">/tickets/{{ $event->slug }}</small>
                            </td>
                            <td class="nowrap">
                                {{ $event->localStartsAt()->format('D j M Y') }}<br>
                                <span class="muted">{{ $event->localStartsAt()->format('g.i a') }}</span>
                            </td>
                            <td>
                                <span @class(['pill', 'pill--ok' => $event->is_published, 'pill--muted' => ! $event->is_published])>{{ $event->is_published ? 'Published' : 'Draft' }}</span>
                                @if ($event->hasStarted())
                                    <span class="pill pill--muted">Past</span>
                                @elseif ($event->is_published)
                                    <span @class(['pill', 'pill--ok' => $event->booking_open, 'pill--warn' => ! $event->booking_open])>{{ $event->booking_open ? 'Booking on' : 'Booking off' }}</span>
                                @endif
                                @if ($event->is_featured)<span class="pill">Featured</span>@endif
                            </td>
                            <td>
                                @if ($s['capacity'])
                                    <span class="tk-meter" title="{{ $filled }}% booked"><i style="width: {{ $filled }}%"></i></span>
                                    {{ number_format($booked) }} / {{ number_format($s['capacity']) }}
                                    <br><small class="muted">{{ $s['sold'] }} paid · {{ $s['reserved'] }} reserved</small>
                                @else
                                    <a href="{{ route('admin.ticket-events.seat-map', $event) }}">Build seat map →</a>
                                @endif
                            </td>
                            <td class="amt-ok">{{ \App\Support\Money::format($s['collected']) }}</td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('admin.ticket-events.show', $event) }}" class="btn btn--ghost btn--sm">Manage</a>
                                    <a href="{{ route('admin.ticket-events.seat-map', $event) }}" class="btn btn--ghost btn--sm">Seat map</a>
                                    <a href="{{ route('admin.ticket-events.edit', $event) }}" class="btn btn--ghost btn--sm">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
