@extends('admin.layout')
@section('title', $event->title)
@section('heading', $event->title.($event->subtitle ? ' — '.$event->subtitle : ''))
@section('subheading', $event->localStartsAt()->format('l j F Y, g.i a').' · '.$event->venue)

@section('actions')
    <a href="{{ route('admin.ticket-events.index') }}" class="btn btn--ghost">← All events</a>
    <a href="{{ route('admin.ticket-events.bookings.create', $event) }}" class="btn btn--primary">+ Add booking</a>
@endsection

@section('content')
    @include('admin.ticket-events._tabs', ['event' => $event, 'active' => 'overview'])

    @php
        $totals = [];
        foreach (['capacity', 'sold', 'reserved', 'available', 'collected', 'outstanding'] as $key) {
            $totals[$key] = array_sum(array_column($classStats, $key));
        }
    @endphp

    @if ($unapplied->isNotEmpty())
        <div class="flash flash--err">
            Card payments that need attention (received, but the booking was cancelled, changed or already paid):
            <ul>
                @foreach ($unapplied as $payment)
                    <li><a href="{{ route('admin.ticket-bookings.show', $payment->booking) }}">{{ $payment->booking->reference }}</a> — {{ $payment->booking->customer_name }}, {{ \App\Support\Money::format($payment->amount) }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($totals['capacity'] === 0)
        <div class="panel">
            <h2>This event has no seats yet</h2>
            <p class="muted">Add ticket classes (prices) and seat sections to build its seat map.</p>
            <a href="{{ route('admin.ticket-events.seat-map', $event) }}" class="btn btn--primary">Build the seat map →</a>
        </div>
    @else
        <div class="stat-grid">
            <div class="stat"><b>{{ number_format($totals['sold']) }}</b><span>Seats sold (paid)</span></div>
            <div class="stat"><b>{{ number_format($totals['reserved']) }}</b><span>Reserved — awaiting payment</span></div>
            <div class="stat"><b>{{ number_format($totals['available']) }}</b><span>Seats still available</span></div>
            <div class="stat"><b title="{{ \App\Support\Money::format($totals['collected']) }}">{{ \App\Support\Money::abbreviate($totals['collected']) }}</b><span>Collected</span></div>
        </div>

        <div class="panel">
            <div class="panel__head"><h2>By ticket class</h2></div>
            <div class="table-scroll">
                <table class="table table--figures">
                    <thead>
                        <tr><th>Class</th><th>Price</th><th>Seats</th><th>Sold</th><th>Reserved</th><th>Available</th><th>Filled</th><th>Collected</th><th>Outstanding</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($classStats as $row)
                        @php $filled = $row['capacity'] ? round(($row['sold'] + $row['reserved']) / $row['capacity'] * 100) : 0; @endphp
                        <tr>
                            <td><i class="tk-swatch tk-swatch--{{ $row['tone'] }}"></i><strong>{{ $row['label'] }}</strong></td>
                            <td>{{ \App\Support\Money::format($row['price']) }}</td>
                            <td>{{ $row['capacity'] }}</td>
                            <td>{{ $row['sold'] }}</td>
                            <td>{{ $row['reserved'] }}</td>
                            <td>{{ $row['available'] }}</td>
                            <td>
                                <span class="tk-meter" title="{{ $filled }}% booked"><i style="width: {{ $filled }}%"></i></span>
                                <span class="muted">{{ $filled }}%</span>
                            </td>
                            <td class="amt-ok">{{ \App\Support\Money::format($row['collected']) }}</td>
                            <td>{{ \App\Support\Money::format($row['outstanding']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Total</th><th></th>
                            <th>{{ $totals['capacity'] }}</th><th>{{ $totals['sold'] }}</th><th>{{ $totals['reserved'] }}</th><th>{{ $totals['available'] }}</th><th></th>
                            <th class="amt-ok">{{ \App\Support\Money::format($totals['collected']) }}</th>
                            <th>{{ \App\Support\Money::format($totals['outstanding']) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    <div class="panel">
        <div class="tk-filter">
            <nav class="tk-tabs" aria-label="Filter by status">
                <a href="{{ route('admin.ticket-events.show', [$event, ...array_filter(['q' => $search])]) }}" @class(['is-active' => ! $status])>
                    All <span>{{ $statusCounts->sum() }}</span>
                </a>
                @foreach (\App\Models\TicketBooking::STATUSES as $key => $label)
                    <a href="{{ route('admin.ticket-events.show', [$event, 'status' => $key, ...array_filter(['q' => $search])]) }}" @class(['is-active' => $status === $key])>
                        {{ $label }} <span>{{ $statusCounts[$key] ?? 0 }}</span>
                    </a>
                @endforeach
            </nav>
            <div class="tk-filter__tools">
                <form method="GET" action="{{ route('admin.ticket-events.show', $event) }}" class="tk-search">
                    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                    <input type="search" name="q" value="{{ $search }}" placeholder="Reference, name or phone" aria-label="Search bookings">
                    <button class="btn btn--ghost btn--sm">Search</button>
                </form>
                @if ($statusCounts->sum() > 0)
                    <button type="button" class="btn btn--danger btn--sm" data-modal-open="clear-bookings">
                        @include('admin._icon', ['name' => 'trash']) Clear bookings
                    </button>
                @endif
            </div>
        </div>

        @if ($bookings->isEmpty())
            <p class="muted">No bookings {{ $search !== '' || $status ? 'match this filter' : 'yet' }}.</p>
        @else
            <div class="table-scroll">
                <table class="table">
                    <thead>
                        <tr><th>Reference</th><th>Booked</th><th>Name</th><th>Phone</th><th>Seats</th><th>Total</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($bookings as $b)
                        @php $codes = $b->seatCodes(); @endphp
                        <tr>
                            <td><a href="{{ route('admin.ticket-bookings.show', $b) }}"><strong class="tk-ref">{{ $b->reference }}</strong></a></td>
                            <td class="muted nowrap">
                                {{ $b->created_at->timezone(\App\Models\TicketEvent::timezone())->format('j M, g:ia') }}
                                <br><small>{{ $b->source === 'admin' ? 'Added by admin' : 'Online' }}</small>
                            </td>
                            <td>{{ $b->customer_name }}</td>
                            <td>
                                @if ($b->phone)
                                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $b->phone) }}">{{ $b->phone }}</a>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="tk-seats">{{ implode(', ', array_slice($codes, 0, 6)) }}</span>
                                @if (count($codes) > 6)<span class="muted"> +{{ count($codes) - 6 }} more</span>@endif
                            </td>
                            <td class="nowrap">{{ \App\Support\Money::format($b->total_amount) }}</td>
                            <td>
                                <span @class(['pill', 'pill--ok' => $b->isConfirmed(), 'pill--warn' => $b->isPending(), 'pill--muted' => $b->isCancelled()])>{{ $b->statusLabel() }}</span>
                                @if ($b->isConfirmed() && $b->payment_method)
                                    <br><small class="muted">{{ $b->paymentMethodLabel() }}</small>
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('admin.ticket-bookings.show', $b) }}" class="btn btn--ghost btn--sm">Open</a>
                                    <form method="POST" action="{{ route('admin.ticket-bookings.destroy', $b) }}" class="inline-form"
                                          onsubmit="return confirm('Delete booking {{ $b->reference }} ({{ addslashes($b->customer_name) }}) for good?{{ $b->isCancelled() ? '' : ' Its seats go back on sale.' }}{{ $b->isConfirmed() ? ' It is paid: deleting it does not refund anyone.' : '' }} This cannot be undone.')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn--danger btn--sm" title="Delete booking {{ $b->reference }}">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if ($bookings->hasPages())
                <div class="tk-pager">
                    @if ($bookings->previousPageUrl())<a href="{{ $bookings->previousPageUrl() }}" class="btn btn--ghost btn--sm">← Newer</a>@endif
                    <span class="muted">Page {{ $bookings->currentPage() }} of {{ $bookings->lastPage() }}</span>
                    @if ($bookings->nextPageUrl())<a href="{{ $bookings->nextPageUrl() }}" class="btn btn--ghost btn--sm">Older →</a>@endif
                </div>
            @endif
        @endif
    </div>

    @if ($statusCounts->sum() > 0)
        @php
            $clearCounts = [
                'cancelled' => (int) ($statusCounts['cancelled'] ?? 0),
                'pending' => (int) ($statusCounts['pending'] ?? 0),
                'all' => (int) $statusCounts->sum(),
            ];
            $paidCount = (int) ($statusCounts['confirmed'] ?? 0);
            $clearScope = old('scope', collect($clearCounts)->filter()->keys()->first());
        @endphp
        <dialog class="modal modal--narrow" id="clear-bookings" aria-labelledby="clear-bookings-title"{{ $errors->hasAny(['scope', 'confirm']) ? ' data-modal-autoopen' : '' }}>
            <form method="POST" action="{{ route('admin.ticket-events.bookings.clear', $event) }}" class="modal__box">
                @csrf @method('DELETE')
                <header class="modal__head">
                    <div>
                        <h2 id="clear-bookings-title">Clear bookings</h2>
                        <p>Delete many bookings of this event at once, e.g. after testing. This cannot be undone.</p>
                    </div>
                    <button type="button" class="modal__close" data-modal-close aria-label="Close">&times;</button>
                </header>

                <div class="modal__body">
                    @if ($errors->hasAny(['scope', 'confirm']))
                        <div class="flash flash--err modal__errors" role="alert">
                            <ul>@foreach ([...$errors->get('scope'), ...$errors->get('confirm')] as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <fieldset class="choice-list">
                        <legend class="sr-only">Which bookings</legend>
                        <label class="choice">
                            <input type="radio" name="scope" value="cancelled" @checked($clearScope === 'cancelled') @disabled(! $clearCounts['cancelled'])>
                            <span>
                                <strong>Cancelled bookings</strong><em>{{ $clearCounts['cancelled'] }}</em>
                                <small>They hold no seats: this only tidies the list.</small>
                            </span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="scope" value="pending" @checked($clearScope === 'pending') @disabled(! $clearCounts['pending'])>
                            <span>
                                <strong>Unpaid bookings</strong><em>{{ $clearCounts['pending'] }}</em>
                                <small>Waiting for payment. Their seats go back on sale.</small>
                            </span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="scope" value="all" @checked($clearScope === 'all')>
                            <span>
                                <strong>All bookings</strong><em>{{ $clearCounts['all'] }}</em>
                                <small>
                                    Everything for this event; all its seats go back on sale.
                                    @if ($paidCount)
                                        <span class="amt-bad">Includes {{ $paidCount }} paid {{ Str::plural('booking', $paidCount) }}{{ $totals['collected'] ? ' ('.\App\Support\Money::format($totals['collected']).' collected)' : '' }}: nobody is refunded.</span>
                                    @endif
                                </small>
                            </span>
                        </label>
                    </fieldset>

                    <div class="field">
                        <label for="clear_confirm">Type <strong>DELETE</strong> to confirm</label>
                        <input type="text" id="clear_confirm" name="confirm" required autocomplete="off" spellcheck="false" placeholder="DELETE"
                               pattern="\s*[Dd][Ee][Ll][Ee][Tt][Ee]\s*" title="Type DELETE">
                        <span class="hint">Bookings whose customer is paying by card right now are skipped.</span>
                    </div>
                </div>

                <footer class="modal__foot">
                    <button type="button" class="btn btn--ghost" data-modal-close>Keep them</button>
                    <button type="submit" class="btn btn--danger">@include('admin._icon', ['name' => 'trash']) Delete bookings</button>
                </footer>
            </form>
        </dialog>
    @endif
@endsection
