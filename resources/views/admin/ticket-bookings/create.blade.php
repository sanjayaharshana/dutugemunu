@extends('admin.layout')
@section('title', 'Seat chart — '.$event->title)
@section('heading', $event->title.($event->subtitle ? ' — '.$event->subtitle : ''))
@section('subheading', 'Click a coloured seat to open its booking. To record a phone or cash sale, select free seats and press “Add booking”.')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/seat-map.css') }}">
@endpush

@section('actions')
    <a href="{{ route('admin.ticket-events.index') }}" class="btn btn--ghost">← All events</a>
@endsection

@section('content')
    @include('admin.ticket-events._tabs', ['event' => $event, 'active' => 'chart'])

    {{-- One form: the seats are checkboxes on the chart, the buyer's details are in the modal. --}}
    <form method="POST" action="{{ route('admin.ticket-events.bookings.store', $event) }}" class="tk-admin" data-seat-form data-max="0"
          data-categories="{{ json_encode($event->classes->mapWithKeys(fn ($c) => [$c->id => ['label' => $c->name]])) }}">
        @csrf

        <div class="tk-chart-bar" data-summary>
            <p class="tk-chart-bar__hint"><strong>Add a booking:</strong> select free seats on the chart, then press “Add booking”.</p>
            <div class="tk-chart-bar__actions">
                <span class="tk-chart-bar__sum"><span data-summary-count>0 seats</span> &middot; <strong data-summary-total>Rs. 0</strong></span>
                <button type="button" class="btn btn--ghost btn--sm" data-clear-seats data-needs-seats disabled>Clear selection</button>
                <button type="button" class="btn btn--primary" data-modal-open="add-booking" data-needs-seats disabled>
                    @include('admin._icon', ['name' => 'plus']) Add booking
                </button>
            </div>
        </div>

        <div class="tk-admin__map">
            <p class="flash flash--err" data-seat-notice role="status" hidden></p>
            @include('partials.seat-map', ['event' => $event, 'mode' => 'admin', 'taken' => $taken, 'selected' => (array) old('seats', [])])
        </div>

        <dialog class="modal" id="add-booking" aria-labelledby="add-booking-title"{{ $errors->any() ? ' data-modal-autoopen' : '' }}>
            <div class="modal__box">
                <header class="modal__head">
                    <div>
                        <h2 id="add-booking-title">New booking</h2>
                        <p>A sale taken by phone or in person.</p>
                    </div>
                    <button type="button" class="modal__close" data-modal-close aria-label="Close">&times;</button>
                </header>

                <div class="modal__body">
                    @if ($errors->any())
                        <div class="flash flash--err modal__errors" role="alert">
                            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <div class="modal__seats">
                        <p class="muted" data-summary-empty>No seats selected yet. Close this and click free seats on the chart.</p>
                        <div class="tk-admin__chips" data-summary-chips></div>
                        <dl class="tk-admin__lines" data-summary-lines></dl>
                        <p class="tk-admin__total"><span data-summary-count>0 seats</span> <strong data-summary-total>Rs. 0</strong></p>
                    </div>

                    <div class="form-grid">
                        <div class="field field--full">
                            <label for="customer_name">Buyer's name</label>
                            <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required maxlength="160" autocomplete="off" autofocus>
                        </div>
                        <div class="field">
                            <label for="phone">Phone <span class="hint">(optional)</span></label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone') }}" maxlength="20" inputmode="tel" autocomplete="off">
                        </div>
                        <div class="field">
                            <label for="email">Email <span class="hint">(optional)</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="160" autocomplete="off">
                        </div>
                        <div class="field">
                            <label for="status">Payment</label>
                            <select id="status" name="status" data-status-select>
                                <option value="confirmed" @selected(old('status', 'confirmed') === 'confirmed')>Paid — seats sold</option>
                                <option value="pending" @selected(old('status') === 'pending')>Not paid yet — reserve only</option>
                            </select>
                        </div>
                        <div class="field" data-paid-only>
                            <label for="payment_method">Paid by</label>
                            <select id="payment_method" name="payment_method">
                                @foreach (\App\Models\TicketBooking::PAYMENT_METHODS as $key => $label)
                                    <option value="{{ $key }}" @selected(old('payment_method', 'cash') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field field--full" data-paid-only>
                            <label for="payment_reference">Receipt / reference no. <span class="hint">(optional)</span></label>
                            <input type="text" id="payment_reference" name="payment_reference" value="{{ old('payment_reference') }}" maxlength="100">
                        </div>
                        <div class="field field--full">
                            <label for="notes">Notes <span class="hint">(optional, admin only)</span></label>
                            <textarea id="notes" name="notes" maxlength="2000" style="min-height:70px">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

                <footer class="modal__foot">
                    <button type="button" class="btn btn--ghost" data-modal-close>Back to the chart</button>
                    <button type="submit" class="btn btn--primary" data-submit data-needs-seats>Save booking</button>
                </footer>
            </div>
        </dialog>

        <div class="tk-bar" data-summary-bar>
            <span><strong data-summary-count>0 seats</strong> &middot; <span data-summary-total>Rs. 0</span></span>
            <button type="button" class="btn btn--primary btn--sm" data-modal-open="add-booking">Add booking &rarr;</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/seat-map.js') }}?v={{ filemtime(public_path('js/seat-map.js')) }}" defer></script>
    <script>
        (function () {
            var select = document.querySelector('[data-status-select]');
            var toggle = function () {
                document.querySelectorAll('[data-paid-only]').forEach(function (field) {
                    field.hidden = select.value !== 'confirmed';
                });
            };
            select.addEventListener('change', toggle);
            toggle();
        })();
    </script>
@endpush
