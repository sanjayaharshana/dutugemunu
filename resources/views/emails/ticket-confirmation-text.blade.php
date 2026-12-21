{{-- Plain-text copy of the e-ticket for mail apps that do not show HTML. Values are printed raw: this is not HTML. --}}
@php
    $startsAt = $event->localStartsAt();
    $byCard = $booking->payment_method === 'online';
    $isFree = $booking->payment_method === 'complimentary' || $booking->total_amount === 0;
@endphp
Your tickets are confirmed

@if ($isFree)
Thank you, {!! $booking->customer_name !!}. Your complimentary {{ Str::plural('seat', $booking->seat_count) }} {{ $booking->seat_count === 1 ? 'is' : 'are' }} reserved for you.
@else
Thank you, {!! $booking->customer_name !!}. We received your {{ $byCard ? 'card ' : '' }}payment of Rs. {{ number_format($booking->total_amount) }}.
@endif

{!! $event->title !!}{!! $event->subtitle && $event->subtitle !== $event->title ? ' / '.$event->subtitle : '' !!}
When:  {{ $startsAt->format('l, j F Y, g.i a') }}
@if ($event->venue)
Where: {!! $event->venue !!}{!! $event->venue_note ? ' ('.$event->venue_note.')' : '' !!}
@endif

BOOKING REFERENCE: {{ $booking->reference }} ({!! $booking->statusLabel() !!})

@foreach ($seats as $group)
{!! $group['label'] !!}: {{ implode(', ', $group['codes']) }}  ({{ $group['count'] }} x Rs. {{ number_format($group['price']) }} = Rs. {{ number_format($group['subtotal']) }})
@endforeach
Total: Rs. {{ number_format($booking->total_amount) }} for {{ $booking->seat_count }} {{ Str::plural('seat', $booking->seat_count) }}

@if ($byCard)
Paid by card through Bank of Ceylon{!! $payment?->receipt ? ', receipt no. '.$payment->receipt : '' !!}{!! $booking->paid_at ? ', on '.$booking->paid_at->timezone(\App\Models\TicketEvent::timezone())->format('j M Y, g:i a') : '' !!}.
@elseif ($booking->paymentMethodLabel())
Paid by: {!! $booking->paymentMethodLabel() !!}{!! $booking->payment_reference ? ' (ref. '.$booking->payment_reference.')' : '' !!}
@endif

View or print your ticket:
{!! $bookingUrl !!}

At the entrance, show this email or quote your booking reference {{ $booking->reference }}.
@if ($hotlines)
Questions? Call {{ implode(' / ', $hotlines) }}.
@endif

{!! config('association.name') !!}
{!! url('/') !!}
