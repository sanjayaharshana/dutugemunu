@extends('admin.layout')
@php($tz = \App\Models\TicketEvent::timezone())
@section('title', 'Booking '.$booking->reference)
@section('heading', 'Booking '.$booking->reference)
@section('subheading', $event->title.' · '.($booking->source === 'admin' ? 'Added by admin' : 'Booked online').' on '.$booking->created_at->timezone($tz)->format('j M Y, g:ia'))

@section('actions')
    <a href="{{ route('admin.ticket-events.show', $event) }}" class="btn btn--ghost">← {{ $event->subtitle ?: $event->title }} bookings</a>
    <a href="{{ URL::signedRoute('tickets.booking', ['booking' => $booking->reference]) }}" target="_blank" rel="noopener" class="btn btn--ghost"
       title="The page the customer sees — you can send them this link">Customer's ticket page ↗</a>
@endsection

@section('content')
    <div class="tk-detail">
        <div>
            <div class="panel">
                <div class="panel__head">
                    <h2>Seats</h2>
                    <span @class(['pill', 'pill--ok' => $booking->isConfirmed(), 'pill--warn' => $booking->isPending(), 'pill--muted' => $booking->isCancelled()])>{{ $booking->statusLabel() }}</span>
                </div>

                @if ($booking->wasReleasedUnpaid())
                    <p class="muted">Released automatically {{ $booking->cancelled_at?->timezone($tz)->format('j M Y, g:ia') }}: not paid by card within {{ \App\Models\TicketBooking::HOLD_MINUTES }} minutes. The seats may have been booked again by someone else.</p>
                @elseif ($booking->isCancelled())
                    <p class="muted">Cancelled {{ $booking->cancelled_at?->timezone($tz)->format('j M Y, g:ia') }} — these seats were released and may have been booked again by someone else.</p>
                @elseif ($booking->isOnHold())
                    <p class="muted">Booked online: the seats go back on sale at {{ $booking->hold_expires_at->timezone($tz)->format('g:ia') }} unless the customer pays by card before then. Marking it as paid keeps them.</p>
                @endif

                <div class="table-scroll">
                    <table class="table">
                        <thead><tr><th>Class</th><th>Seats</th><th>Qty × price</th><th>Amount</th></tr></thead>
                        <tbody>
                        @foreach ($booking->seatsByClass() as $group)
                            <tr>
                                <td><i class="tk-swatch tk-swatch--{{ $group['tone'] }}"></i><strong>{{ $group['name'] }}</strong></td>
                                <td class="tk-seats">{{ implode(', ', $group['codes']) }}</td>
                                <td class="nowrap">{{ $group['count'] }} × {{ \App\Support\Money::format($group['price']) }}</td>
                                <td class="nowrap">{{ \App\Support\Money::format($group['subtotal']) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                            <tr><th colspan="3">Total ({{ $booking->seat_count }} {{ Str::plural('seat', $booking->seat_count) }})</th><th>{{ \App\Support\Money::format($booking->total_amount) }}</th></tr>
                        </tfoot>
                    </table>
                </div>

                @if ($booking->isConfirmed())
                    <p class="mt">
                        <strong class="amt-ok">Paid</strong>
                        {{ $booking->paymentMethodLabel() ? 'by '.Str::lower($booking->paymentMethodLabel()) : '' }}
                        @if ($booking->paid_at) on {{ $booking->paid_at->timezone($tz)->format('j M Y, g:ia') }}@endif
                        @if ($booking->payment_reference) · Ref: <strong>{{ $booking->payment_reference }}</strong>@endif
                    </p>
                @endif
            </div>

            @if ($payments->isNotEmpty())
                <div class="panel">
                    <h2>Card payments</h2>
                    @if ($payments->contains->isUnapplied())
                        <p class="amt-bad">A card payment was received that is not paying for this booking — it was cancelled, changed or already paid. Refund it in the bank's merchant portal, or sort it out with the customer.</p>
                    @endif
                    <div class="table-scroll">
                        <table class="table">
                            <thead><tr><th>Bank order ID</th><th>Started</th><th>Amount</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                            @foreach ($payments as $payment)
                                <tr>
                                    <td>
                                        <strong>{{ $payment->order_id }}</strong>
                                        @if ($payment->receipt)<br><small class="muted">Receipt {{ $payment->receipt }}</small>@endif
                                    </td>
                                    <td class="muted nowrap">{{ $payment->created_at->timezone($tz)->format('j M, g:ia') }}</td>
                                    <td class="nowrap">{{ \App\Support\Money::format($payment->amount) }}</td>
                                    <td>
                                        <span @class(['pill', 'pill--danger' => $payment->isUnapplied(), 'pill--ok' => $payment->isPaid() && ! $payment->isUnapplied(), 'pill--muted' => ! $payment->isPaid()])>{{ $payment->statusLabel() }}{{ $payment->isUnapplied() ? ' — needs attention' : '' }}</span>
                                        @if ($payment->gateway_status)<br><small class="muted">Bank: {{ $payment->gateway_status }}</small>@endif
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.ticket-bookings.payments.check', [$booking, $payment]) }}">
                                            @csrf
                                            <button class="btn btn--ghost btn--sm" title="Ask the bank what happened to this payment">Check with bank</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="panel">
                <h2>Buyer</h2>
                <form method="POST" action="{{ route('admin.ticket-bookings.update', $booking) }}">
                    @csrf @method('PUT')
                    <div class="form-grid">
                        <div class="field field--full">
                            <label for="customer_name">Name</label>
                            <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $booking->customer_name) }}" required maxlength="160">
                        </div>
                        <div class="field">
                            <label for="phone">Phone</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone', $booking->phone) }}" maxlength="20">
                            @if ($booking->phone)
                                <div class="hint">
                                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $booking->phone) }}">Call</a> ·
                                    <a href="https://wa.me/94{{ ltrim(preg_replace('/\D/', '', $booking->phone), '0') }}" target="_blank" rel="noopener">WhatsApp</a>
                                </div>
                            @endif
                        </div>
                        <div class="field">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email', $booking->email) }}" maxlength="160">
                        </div>
                        <div class="field field--full">
                            <label for="notes">Admin notes</label>
                            <textarea id="notes" name="notes" maxlength="2000" style="min-height:80px">{{ old('notes', $booking->notes) }}</textarea>
                        </div>
                    </div>
                    <button class="btn btn--ghost">Save details</button>
                </form>
            </div>
        </div>

        <div>
            @if ($booking->isConfirmed())
                <div class="panel">
                    <h2>Ticket email</h2>
                    @if ($booking->ticket_emailed_at)
                        <p class="muted">Emailed to <strong>{{ $booking->email }}</strong> on {{ $booking->ticket_emailed_at->timezone($tz)->format('j M Y, g:i a') }}.</p>
                    @elseif ($booking->email)
                        <p class="muted">Not emailed yet. The buyer gets it automatically after paying by card; send it here if that failed or they paid another way.</p>
                    @else
                        <p class="muted">No email address. Add one under “Buyer” to email the ticket.</p>
                    @endif
                    @if ($booking->email)
                        <form method="POST" action="{{ route('admin.ticket-bookings.email', $booking) }}">
                            @csrf
                            <button class="btn btn--ghost">{{ $booking->ticket_emailed_at ? 'Email the ticket again' : 'Email the ticket' }}</button>
                        </form>
                    @endif
                </div>
            @endif

            @unless ($booking->isCancelled())
                @unless ($booking->isConfirmed())
                    <div class="panel">
                        <h2>Mark as paid</h2>
                        <p class="muted">Once you have received the money, record it here. The seats become “sold”.</p>
                        <form method="POST" action="{{ route('admin.ticket-bookings.confirm', $booking) }}">
                            @csrf
                            <div class="field">
                                <label for="payment_method">Paid by</label>
                                <select id="payment_method" name="payment_method">
                                    @foreach (\App\Models\TicketBooking::PAYMENT_METHODS as $key => $label)
                                        <option value="{{ $key }}" @selected(old('payment_method', 'cash') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="payment_reference">Receipt / reference no. <span class="hint">(optional)</span></label>
                                <input type="text" id="payment_reference" name="payment_reference" value="{{ old('payment_reference') }}" maxlength="100">
                            </div>
                            <button class="btn btn--primary btn--block">
                                Mark paid — {{ \App\Support\Money::format($booking->total_amount) }}
                            </button>
                        </form>
                    </div>
                @endunless

                @if ($booking->seat_count > 1)
                    <div class="panel">
                        <h2>Release some seats</h2>
                        <p class="muted">Put individual seats back on sale and keep the rest of this booking. The total is updated and noted.</p>
                        <form method="POST" action="{{ route('admin.ticket-bookings.release', $booking) }}">
                            @csrf
                            <div class="field">
                                <label for="release_seats">Seat codes <span class="hint">(separate with commas)</span></label>
                                <input type="text" id="release_seats" name="release_seats" value="{{ old('release_seats') }}"
                                       placeholder="e.g. {{ implode(', ', array_slice($booking->seatCodes(), 0, 2)) }}" required>
                                @error('release_seats')<div class="err">{{ $message }}</div>@enderror
                            </div>
                            <button class="btn btn--ghost">Release seats</button>
                        </form>
                    </div>
                @endif

                <div class="panel">
                    <h2>Cancel booking</h2>
                    <p class="muted">Releases {{ $booking->seat_count === 1 ? 'seat '.$booking->seatCodes()[0] : 'all '.$booking->seat_count.' seats' }} so they can be booked again. This cannot be undone.</p>
                    <form method="POST" action="{{ route('admin.ticket-bookings.cancel', $booking) }}"
                          onsubmit="return confirm('Cancel booking {{ $booking->reference }} and release its seats?')">
                        @csrf
                        <button class="btn btn--danger">Cancel booking</button>
                    </form>
                </div>
            @endunless

            <div class="panel">
                <h2>Delete booking</h2>
                <p class="muted">
                    Removes this booking and its payment records from the website for good, e.g. a test or duplicate booking.
                    @unless ($booking->isCancelled())
                        {{ $booking->seat_count === 1 ? 'Seat '.$booking->seatCodes()[0].' goes' : 'Its '.$booking->seat_count.' seats go' }} back on sale.
                    @endunless
                    To keep a record, cancel it instead.
                </p>
                @if ($payments->contains->isPaid())
                    <p class="amt-bad">This booking was paid by card. Deleting it does not refund the money: do that in the bank's merchant portal if needed.</p>
                @endif
                <form method="POST" action="{{ route('admin.ticket-bookings.destroy', $booking) }}"
                      onsubmit="return confirm('Delete booking {{ $booking->reference }} for good? This cannot be undone.')">
                    @csrf @method('DELETE')
                    <button class="btn btn--danger">Delete booking</button>
                </form>
            </div>
        </div>
    </div>
@endsection
