{{-- Gold announcement strip for the featured ticketed event; hidden once its online booking closes. --}}
@php($bannerEvent = \App\Models\TicketEvent::featured())
@if ($bannerEvent && ! request()->routeIs('tickets', 'tickets.*'))
    <a href="{{ route('tickets.show', $bannerEvent) }}" class="show-banner">
        <span class="wrap">
            <strong>{{ $bannerEvent->title }}</strong>
            <span class="show-banner__meta">{{ $bannerEvent->kind ? $bannerEvent->kind.' · ' : '' }}{{ $bannerEvent->dateLabel() }}</span>
            <span class="show-banner__cta"><span lang="si">ආසන වෙන්කරන්න</span> &middot; Book seats &rarr;</span>
        </span>
    </a>
@endif
