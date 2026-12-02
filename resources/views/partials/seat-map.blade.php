{{--
    Seat map of a ticketed event (styles: css/seat-map.css, behaviour: js/seat-map.js).
    $event    App\Models\TicketEvent (with classes loaded)
    $mode     'public' (pick seats) | 'admin' (seat chart: taken seats link to their booking) | 'editor' (seat map editor)
    $taken    seat code => true, or => TicketBooking in admin mode
    $selected seat codes to pre-select (e.g. old input)
--}}
@php
    $mode = $mode ?? 'public';
    $selected = array_flip($selected ?? []);
    $taken = $taken ?? [];
    $classes = $event->classes->keyBy('id');
    $si = $mode === 'public';
@endphp
<div class="seatmap" data-seatmap>
    <div class="seatmap__tools">
        <div class="seatmap__legend">
            @foreach ($classes as $class)
                <span class="seatmap__key"><i class="seat-dot seat-dot--{{ $class->tone }}"></i>{{ $si ? $class->displayName() : $class->name }} <b>Rs. {{ number_format($class->price) }}</b></span>
            @endforeach
            @if ($mode === 'editor')
                <span class="seatmap__key"><i class="seat-dot seat-dot--blocked"></i>Not for sale</span>
                <span class="seatmap__key"><i class="seat-dot seat-dot--hidden"></i>No seat (removed)</span>
                <span class="seatmap__key"><i class="seat-dot seat-dot--taken"></i>Booked</span>
            @elseif ($mode === 'admin')
                <span class="seatmap__key"><i class="seat-dot seat-dot--selected"></i>Selected</span>
                <span class="seatmap__key"><i class="seat-dot seat-dot--pending"></i>Reserved (unpaid)</span>
                <span class="seatmap__key"><i class="seat-dot seat-dot--confirmed"></i>Sold (paid)</span>
            @else
                <span class="seatmap__key"><i class="seat-dot seat-dot--selected"></i>ඔබ තෝරාගත් &middot; Selected</span>
                <span class="seatmap__key"><i class="seat-dot seat-dot--taken"></i>වෙන්කර ඇත &middot; Booked</span>
            @endif
        </div>
        <div class="seatmap__zoom">
            <button type="button" data-zoom="-1" aria-label="Make seats smaller">&minus;</button>
            <button type="button" data-zoom="1" aria-label="Make seats bigger">+</button>
        </div>
    </div>

    <div class="seatmap__scroll">
        <div class="seatmap__inner">
            <div class="seatmap__stage">වේදිකාව &middot; Stage</div>

            @forelse ($event->seatLayout()->sections() as $section)
                @php $class = $classes->get($section['class_id']); @endphp
                <div class="seatmap__section">
                    <div class="seatmap__section-name seatmap__section-name--{{ $class?->tone ?? 'gold' }}">
                        <span>{{ $si && $section['name_si'] ? $section['name_si'].' · '.$section['name'] : $section['name'] }}</span>
                        @if ($class)<b>Rs. {{ number_format($class->price) }}</b>@endif
                    </div>

                    @foreach ($section['rows'] as $row)
                        <div class="seatmap__row">
                            <span class="seatmap__label">{{ $row['label'] }}</span>
                            @foreach ($row['blocks'] as $block)
                                <div class="seatmap__block">
                                    @foreach ($block as $seat)
                                        @php
                                            $tone = $class?->tone ?? 'gold';
                                            $title = "{$section['name']} · Row {$seat['row']} · Seat {$seat['number']} · Rs. ".number_format($seat['price']);
                                            $holder = $taken[$seat['code']] ?? null;
                                        @endphp
                                        @if ($mode === 'editor')
                                            @if ($holder)
                                                <span class="seat seat--{{ $tone }} is-taken" title="{{ $seat['code'] }} — booked"><span>{{ $seat['number'] }}</span></span>
                                            @else
                                                <button type="button" class="seat seat--{{ $tone }} is-{{ $seat['state'] }}" data-code="{{ $seat['code'] }}"
                                                        title="{{ $seat['code'] }} — {{ $title }}"><span>{{ $seat['number'] }}</span></button>
                                            @endif
                                        @elseif ($seat['state'] === 'hidden')
                                            <span class="seat seat--gap" aria-hidden="true"><span></span></span>
                                        @elseif ($seat['state'] === 'blocked')
                                            <span class="seat seat--blocked" title="{{ $title }} — not for sale"><span></span></span>
                                        @elseif ($holder)
                                            @if ($mode === 'admin' && $holder instanceof \App\Models\TicketBooking)
                                                <a href="{{ route('admin.ticket-bookings.show', $holder) }}"
                                                   class="seat seat--{{ $tone }} is-taken is-{{ $holder->status }}"
                                                   title="{{ $seat['code'] }} — {{ $holder->reference }} · {{ $holder->customer_name }} ({{ $holder->statusLabel() }})"><span>{{ $seat['number'] }}</span></a>
                                            @else
                                                <span class="seat seat--{{ $tone }} is-taken" title="{{ $title }} — booked"><span>{{ $seat['number'] }}</span></span>
                                            @endif
                                        @else
                                            <label class="seat seat--{{ $tone }}" title="{{ $title }}">
                                                <input type="checkbox" name="seats[]" value="{{ $seat['code'] }}"
                                                       data-price="{{ $seat['price'] }}" data-category="{{ $seat['class_id'] }}" data-tone="{{ $tone }}"
                                                       aria-label="{{ $title }}" @checked(isset($selected[$seat['code']]))>
                                                <span>{{ $seat['number'] }}</span>
                                            </label>
                                        @endif
                                    @endforeach
                                </div>
                            @endforeach
                            <span class="seatmap__label">{{ $row['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @empty
                <p class="seatmap__empty">No seats yet.{{ $mode === 'public' ? '' : ' Add ticket classes and seat sections to build the map.' }}</p>
            @endforelse
        </div>
    </div>
    <p class="seatmap__hint">&larr; සියලු ආසන බැලීමට පැත්තට අදින්න &middot; Swipe to see all seats &rarr;</p>
</div>
