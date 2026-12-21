@extends('admin.layout')
@section('title', 'Seat map — '.$event->title)
@section('heading', $event->title.($event->subtitle ? ' — '.$event->subtitle : ''))
@section('subheading', 'Seat map & prices')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/seat-map.css') }}">
@endpush

@section('actions')
    <a href="{{ route('admin.ticket-events.index') }}" class="btn btn--ghost">← All events</a>
@endsection

@php
    // Several forms share field names on this page; only refill the one that was just submitted.
    $val = fn (string $form, string $field, $default) => old('form') === $form ? old($field, $default) : $default;
    $tones = config('tickets.tones');
    $nextSort = ($event->sections->max('sort') ?? 0) + 1;
@endphp

@section('content')
    @include('admin.ticket-events._tabs', ['event' => $event, 'active' => 'seat-map'])

    @if ($heldCount > 0)
        <div class="flash tk-note">This event has <strong>{{ $heldCount }} booked {{ Str::plural('seat', $heldCount) }}</strong>. You can still change the map — changes that would remove or block a booked seat are refused. Price changes only apply to new bookings.</div>
    @endif

    {{-- ============================================================ Ticket classes --}}
    <div class="panel">
        <div class="panel__head">
            <h2>1. Ticket classes &amp; prices</h2>
            <span class="muted">Each section of seats is sold at one of these prices.</span>
        </div>
        @if ($errors->class->any())
            <div class="flash flash--err"><ul>@foreach ($errors->class->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        <div class="table-scroll">
            <table class="table tk-edit-table">
                <thead><tr><th>Name</th><th>Sinhala name <span class="hint">(optional)</span></th><th>Price (Rs.)</th><th>Seat colour</th><th>Order</th><th></th></tr></thead>
                <tbody>
                @foreach ($event->classes as $class)
                    @php $form = 'class-'.$class->id; @endphp
                    <tr>
                        <td><input form="{{ $form }}" type="text" name="name" value="{{ $val($form, 'name', $class->name) }}" required maxlength="80"></td>
                        <td><input form="{{ $form }}" type="text" name="name_si" value="{{ $val($form, 'name_si', $class->name_si) }}" maxlength="80"></td>
                        <td><input form="{{ $form }}" type="number" name="price" value="{{ $val($form, 'price', $class->price) }}" required min="0" class="tk-num"></td>
                        <td>
                            <span class="tk-tone-pick">
                                <i class="tk-swatch tk-swatch--{{ $class->tone }}"></i>
                                <select form="{{ $form }}" name="tone">
                                    @foreach ($tones as $key => $label)
                                        <option value="{{ $key }}" @selected($val($form, 'tone', $class->tone) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </span>
                        </td>
                        <td><input form="{{ $form }}" type="number" name="sort" value="{{ $val($form, 'sort', $class->sort) }}" min="0" class="tk-num tk-num--sm"></td>
                        <td>
                            <div class="row-actions">
                                <form id="{{ $form }}" method="POST" action="{{ route('admin.ticket-events.classes.update', [$event, $class]) }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="form" value="{{ $form }}">
                                    <button class="btn btn--ghost btn--sm">Save</button>
                                </form>
                                <form method="POST" action="{{ route('admin.ticket-events.classes.destroy', [$event, $class]) }}"
                                      onsubmit="return confirm('Delete the ticket class “{{ addslashes($class->name) }}”?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn--danger btn--sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                <tr class="tk-new-row">
                    <td><input form="class-new" type="text" name="name" value="{{ $val('class-new', 'name', '') }}" required maxlength="80" placeholder="e.g. VIP Front"></td>
                    <td><input form="class-new" type="text" name="name_si" value="{{ $val('class-new', 'name_si', '') }}" maxlength="80" placeholder="e.g. VIP ඉදිරි පෙළ"></td>
                    <td><input form="class-new" type="number" name="price" value="{{ $val('class-new', 'price', '') }}" required min="0" class="tk-num" placeholder="2500"></td>
                    <td>
                        <select form="class-new" name="tone">
                            @foreach ($tones as $key => $label)
                                <option value="{{ $key }}" @selected($val('class-new', 'tone', array_keys($tones)[min($event->classes->count(), count($tones) - 1)]) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input form="class-new" type="number" name="sort" value="{{ $val('class-new', 'sort', $event->classes->count() + 1) }}" min="0" class="tk-num tk-num--sm"></td>
                    <td>
                        <form id="class-new" method="POST" action="{{ route('admin.ticket-events.classes.store', $event) }}">
                            @csrf
                            <input type="hidden" name="form" value="class-new">
                            <button class="btn btn--primary btn--sm">+ Add class</button>
                        </form>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- ============================================================ Sections --}}
    <div class="panel">
        <div class="panel__head">
            <h2>2. Seat sections</h2>
            <span class="muted">Blocks of seats, drawn top to bottom from the stage. Seat codes are “prefix-number”, e.g. VIP-12.</span>
        </div>
        @if ($errors->section->any())
            <div class="flash flash--err"><ul>@foreach ($errors->section->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        @if ($event->classes->isEmpty())
            <p class="muted">Add a ticket class first — every section needs a price.</p>
        @else
            <div class="tk-sections">
                @foreach ([...$event->sections, null] as $section)
                    @php
                        $form = $section ? 'section-'.$section->id : 'section-new';
                        $s = $section ?? new \App\Models\TicketSection([
                            'rows' => 8, 'blocks' => [16, 16], 'numbering' => 'serpentine', 'row_labels' => 'numbers', 'first_row' => 1, 'sort' => $nextSort,
                            'ticket_class_id' => $event->classes->first()->id,
                        ]);
                    @endphp
                    <form method="POST" id="{{ $form }}" @class(['tk-section', 'tk-section--new' => ! $section])
                          action="{{ $section ? route('admin.ticket-events.sections.update', [$event, $section]) : route('admin.ticket-events.sections.store', $event) }}">
                        @csrf
                        @if ($section) @method('PUT') @endif
                        <input type="hidden" name="form" value="{{ $form }}">

                        <div class="tk-section__head">
                            @if ($section)
                                <i class="tk-swatch tk-swatch--{{ $section->ticketClass?->tone }}"></i>
                                <strong>{{ $section->name }}</strong>
                                <span class="muted">{{ $section->seatCount() }} seats · {{ $section->prefix }}-…</span>
                            @else
                                <strong>+ Add a section</strong>
                            @endif
                        </div>

                        <div class="tk-section__grid">
                            <div class="field">
                                <label>Name</label>
                                <input type="text" name="name" value="{{ $val($form, 'name', $s->name) }}" required maxlength="80" placeholder="e.g. Balcony">
                            </div>
                            <div class="field">
                                <label>Sinhala name <span class="hint">(optional)</span></label>
                                <input type="text" name="name_si" value="{{ $val($form, 'name_si', $s->name_si) }}" maxlength="80">
                            </div>
                            <div class="field">
                                <label>Ticket class</label>
                                <select name="ticket_class_id">
                                    @foreach ($event->classes as $class)
                                        <option value="{{ $class->id }}" @selected((int) $val($form, 'ticket_class_id', $s->ticket_class_id) === $class->id)>{{ $class->name }} — Rs. {{ number_format($class->price) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label>Seat code prefix</label>
                                <input type="text" name="prefix" value="{{ $val($form, 'prefix', $s->prefix) }}" required maxlength="8" placeholder="e.g. BAL" style="text-transform:uppercase">
                            </div>
                            <div class="field">
                                <label>Rows</label>
                                <input type="number" name="rows" value="{{ $val($form, 'rows', $s->rows) }}" required min="1" max="80">
                            </div>
                            <div class="field">
                                <label>Seats per block <span class="hint">(left → right)</span></label>
                                <input type="text" name="blocks" value="{{ $val($form, 'blocks', $s->blocksText()) }}" required maxlength="60" placeholder="16, 16">
                            </div>
                            <div class="field tk-section__wide">
                                <label>Seat numbering</label>
                                <select name="numbering">
                                    @foreach (\App\Support\SeatLayout::NUMBERING as $key => $label)
                                        <option value="{{ $key }}" @selected($val($form, 'numbering', $s->numbering) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label>Row labels</label>
                                <select name="row_labels">
                                    @foreach (\App\Support\SeatLayout::ROW_LABELS as $key => $label)
                                        <option value="{{ $key }}" @selected($val($form, 'row_labels', $s->row_labels) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label>First row number</label>
                                <input type="number" name="first_row" value="{{ $val($form, 'first_row', $s->first_row) }}" required min="1" max="200">
                            </div>
                            <div class="field">
                                <label>Order</label>
                                <input type="number" name="sort" value="{{ $val($form, 'sort', $s->sort) }}" min="0" max="999">
                            </div>
                        </div>

                        <div class="tk-section__actions">
                            <button class="btn {{ $section ? 'btn--ghost' : 'btn--primary' }} btn--sm">{{ $section ? 'Save section' : '+ Add section' }}</button>
                            @if ($section)
                                <button type="submit" form="delete-{{ $form }}" class="btn btn--danger btn--sm">Delete</button>
                            @endif
                        </div>
                    </form>
                    @if ($section)
                        <form id="delete-{{ $form }}" method="POST" action="{{ route('admin.ticket-events.sections.destroy', [$event, $section]) }}" hidden
                              onsubmit="return confirm('Delete the section “{{ addslashes($section->name) }}” and its {{ $section->seatCount() }} seats?')">
                            @csrf @method('DELETE')
                        </form>
                    @endif
                @endforeach
            </div>
        @endif
    </div>

    {{-- ============================================================ Preview + per-seat editing --}}
    <form method="POST" action="{{ route('admin.ticket-events.seat-map.seats', $event) }}" class="panel" data-seat-editor>
        @csrf @method('PUT')
        <input type="hidden" name="blocked_seats" value="{{ json_encode($event->blocked_seats ?? []) }}">
        <input type="hidden" name="hidden_seats" value="{{ json_encode($event->hidden_seats ?? []) }}">

        <div class="panel__head">
            <h2>3. Preview &amp; individual seats</h2>
            <span class="muted">{{ number_format($event->seats()->count()) }} seats for sale</span>
        </div>

        <div class="tk-editor-bar">
            <span>Click a seat to:</span>
            <label class="tk-brush"><input type="radio" name="brush" value="blocked" checked> <i class="seat-dot seat-dot--blocked"></i> Not for sale</label>
            <label class="tk-brush"><input type="radio" name="brush" value="hidden"> <i class="seat-dot seat-dot--hidden"></i> Remove seat (leave a gap)</label>
            <span class="muted">Click it again to put it back on sale. Shift+click changes the whole row.</span>
            <span class="tk-editor-bar__save">
                <span class="pill pill--warn" data-editor-changes hidden></span>
                <button class="btn btn--primary btn--sm">Save seat changes</button>
            </span>
        </div>

        @include('partials.seat-map', ['event' => $event, 'mode' => 'editor', 'taken' => $taken])
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/seat-map.js') }}?v={{ filemtime(public_path('js/seat-map.js')) }}" defer></script>
@endpush
