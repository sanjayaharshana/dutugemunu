{{-- Header pills + tabs shown on every admin page of one ticketed event. $event, $active --}}
<div class="tk-event-head">
    <div class="tk-event-head__pills">
        <span @class(['pill', 'pill--ok' => $event->is_published, 'pill--muted' => ! $event->is_published])>{{ $event->is_published ? 'Published' : 'Draft' }}</span>
        @if ($event->hasStarted())
            <span class="pill pill--muted">Event date passed</span>
        @else
            <span @class(['pill', 'pill--ok' => $event->booking_open, 'pill--warn' => ! $event->booking_open])>{{ $event->booking_open ? 'Online booking on' : 'Online booking off' }}</span>
        @endif
        @if ($event->is_featured)<span class="pill">Featured on website</span>@endif
    </div>
    <nav class="tk-tabs tk-tabs--event" aria-label="Event pages">
        <a href="{{ route('admin.ticket-events.show', $event) }}" @class(['is-active' => $active === 'overview'])>Overview &amp; bookings</a>
        <a href="{{ route('admin.ticket-events.bookings.create', $event) }}" @class(['is-active' => $active === 'chart'])>Seat chart &amp; add booking</a>
        <a href="{{ route('admin.ticket-events.seat-map', $event) }}" @class(['is-active' => $active === 'seat-map'])>Seat map &amp; prices</a>
        <a href="{{ route('admin.ticket-events.edit', $event) }}" @class(['is-active' => $active === 'details'])>Event details</a>
        <a href="{{ route('tickets.show', $event) }}" target="_blank" rel="noopener">{{ $event->is_published ? 'Public page' : 'Preview' }} ↗</a>
    </nav>
</div>
