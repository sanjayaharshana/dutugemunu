@extends('layouts.app')

@section('title', 'Funds')
@section('meta_description', "A transparent view of the Dutugemunu College Old Students' Association's current funds, the breakdown by fund, and recent transactions.")

@section('content')

@include('partials.page-hero', [
    'title'    => 'Funds',
    'crumb'    => 'Funds',
    'subtitle' => 'A transparent view of the funds held by the Association, published in the spirit of open accounts to every member and well-wisher.',
])

<section class="section section--cream">
    <div class="wrap wrap--narrow">
        <div class="form">
            <div class="fund-total">
                <div>
                    <strong>{{ $total }}</strong>
                </div>
                @if ($asOf)
                    <span>As of {{ $asOf }}</span>
                @endif
            </div>

            @if ($breakdown->isNotEmpty())
                <ul class="fund-list">
                    @foreach ($breakdown as $row)
                        <li><span>{{ $row->category }}</span><b>{{ \App\Support\Money::format($row->net) }}</b></li>
                    @endforeach
                </ul>
            @else
                <p class="muted">Fund figures will appear here once published.</p>
            @endif

            <h3 class="fund-history__heading">Funds Growth</h3>
            <div class="growth-charts" style="grid-template-columns:1fr">
                <div class="growth-chart">
                    @if (count($growth['labels']) < 2)
                        <p class="muted">Not enough data yet to plot a trend.</p>
                    @else
                        <div id="chart-funds-growth" class="growth-chart__canvas"
                             data-labels='@json($growth['labels'])'
                             data-values='@json($growth['values'])'
                             data-format="money" data-color="#6a1b2a"></div>
                        <noscript><p class="muted">Enable JavaScript to see this chart.</p></noscript>
                    @endif
                </div>
            </div>

            @push('head')
                <script src="{{ asset('vendor/echarts/echarts.min.js') }}" defer></script>
            @endpush

            <h3 class="fund-history__heading">Recent transactions</h3>
            @if ($transactions->isEmpty())
                <p class="muted">No transactions recorded yet.</p>
            @else
                <div class="fund-history">
                    <table class="fund-history__table">
                        <thead><tr><th>Date</th><th>Fund</th><th>Description</th><th>Amount</th></tr></thead>
                        <tbody>
                        @foreach ($transactions as $t)
                            <tr>
                                <td>{{ $t->date->format('j M Y') }}</td>
                                <td>{{ $t->category }}</td>
                                <td>{{ $t->title }}</td>
                                <td class="{{ $t->isAddition() ? 'is-in' : 'is-out' }}">
                                    {{ $t->isAddition() ? '+' : '−' }} {{ $t->amountFormatted() }}
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>

@endsection
