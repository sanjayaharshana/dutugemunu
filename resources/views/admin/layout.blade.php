<!DOCTYPE html>
<html lang="en">
<head>
    @include('admin._head')
    <title>@yield('title', 'Admin') · {{ config('association.short_name', 'DCOSA') }} Admin</title>
    @stack('head')
</head>
<body>
@php($unreadMessages = \App\Models\ContactMessage::whereNull('read_at')->count())
@php($pendingTickets = \App\Models\TicketBooking::where('status', \App\Models\TicketBooking::STATUS_PENDING)->count())
@php($nav = [
    '' => [
        ['admin.dashboard', 'Dashboard', 'dashboard', ['admin.dashboard'], 0],
    ],
    'Daily work' => [
        ['admin.ticket-events.index', 'Ticketed Events', 'ticket', ['admin.ticket-events.*', 'admin.ticket-bookings.*'], $pendingTickets],
        ['admin.messages.index', 'Messages', 'mail', ['admin.messages.*'], $unreadMessages],
        ['admin.members.index', 'Members', 'members', ['admin.members.*'], 0],
        ['admin.funds.index', 'Funds', 'funds', ['admin.funds.*'], 0],
    ],
    'School' => [
        ['admin.olympiad.index', 'Olympiad Registrations', 'olympiad', ['admin.olympiad.*'], 0],
        ['admin.student-intake.index', 'New Student Intake', 'intake', ['admin.student-intake.*'], 0],
    ],
    'Website' => [
        ['admin.news.index', 'News', 'news', ['admin.news.*'], 0],
        ['admin.events.index', 'Events', 'calendar', ['admin.events.*'], 0],
        ['admin.media.index', 'Gallery & Hero', 'image', ['admin.media.*'], 0],
        ['admin.committee.index', 'Committee', 'committee', ['admin.committee.*'], 0],
        ['admin.settings.edit', 'Site Settings', 'settings', ['admin.settings.*'], 0],
    ],
])
@php($section = collect($nav)->flatten(1)->first(fn (array $item) => request()->routeIs($item[3])))
@php($account = auth()->user())
<a class="skip-link" href="#main">Skip to content</a>

<div class="admin" data-admin>
    <div class="sidebar-scrim" data-nav-close></div>
    <aside class="sidebar" id="admin-nav">
        <div class="sidebar__top">
            <a href="{{ route('admin.dashboard') }}" class="sidebar__brand">
                <img src="{{ asset('images/logo-256.png') }}" alt="" width="40" height="40">
                <span><b>{{ config('association.short_name', 'DCOSA') }}</b> Admin panel</span>
            </a>
            <button type="button" class="sidebar__close" aria-label="Close menu" data-nav-close>@include('admin._icon', ['name' => 'close'])</button>
        </div>

        <nav aria-label="Admin">
            @foreach ($nav as $group => $items)
                @if ($group !== '')<p class="sidebar__group">{{ $group }}</p>@endif
                @foreach ($items as [$route, $label, $icon, $patterns, $badge])
                    @php($active = request()->routeIs($patterns))
                    <a href="{{ route($route) }}" @class(['is-active' => $active]) @if ($active) aria-current="page" @endif>
                        @include('admin._icon', ['name' => $icon])
                        {{ $label }}
                        @if ($badge > 0)<span class="sidebar__badge">{{ $badge }}</span>@endif
                    </a>
                @endforeach
            @endforeach
        </nav>
    </aside>

    <div class="content">
        <header class="navbar">
            <button type="button" class="navbar__menu" aria-label="Menu" aria-expanded="false" aria-controls="admin-nav" data-nav-toggle>
                @include('admin._icon', ['name' => 'menu'])
            </button>
            <a href="{{ route('admin.dashboard') }}" class="navbar__brand">
                <img src="{{ asset('images/logo-256.png') }}" alt="" width="32" height="32">
                <b>{{ config('association.short_name', 'DCOSA') }} Admin</b>
            </a>
            <nav class="crumbs" aria-label="Breadcrumb">
                @if ($section === null || $section[0] === 'admin.dashboard')
                    <span aria-current="page">Dashboard</span>
                @else
                    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                    <i aria-hidden="true">/</i>
                    @if (request()->fullUrlIs(route($section[0])))
                        <span aria-current="page">{{ $section[1] }}</span>
                    @else
                        <a href="{{ route($section[0]) }}">{{ $section[1] }}</a>
                    @endif
                @endif
            </nav>

            <a href="{{ route('home') }}" class="navbar__site" target="_blank" rel="noopener" aria-label="View website">
                @include('admin._icon', ['name' => 'external']) <span>View website</span>
            </a>
            <details class="account" data-account>
                <summary aria-label="Signed in as {{ $account->name }}">
                    <i aria-hidden="true">{{ mb_strtoupper(mb_substr($account->name, 0, 1)) }}</i>
                    <span class="account__who"><b>{{ $account->name }}</b><small>{{ $account->email }}</small></span>
                    @include('admin._icon', ['name' => 'chevron'])
                </summary>
                <div class="account__menu">
                    <p class="account__who"><b>{{ $account->name }}</b><small>{{ $account->email }}</small></p>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit">@include('admin._icon', ['name' => 'signout']) Sign out</button>
                    </form>
                </div>
            </details>
        </header>

        <main class="main" id="main">
            <div class="topline">
                <div>
                    <h1>@yield('heading', 'Dashboard')</h1>
                    @hasSection('subheading')<p>@yield('subheading')</p>@endif
                </div>
                <div class="topline__actions">@yield('actions')</div>
            </div>

            @if (session('status'))
                <div class="flash flash--ok" role="status">@include('admin._icon', ['name' => 'check']) {{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="flash flash--err" role="alert">
                    Please fix the following:
                    <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    // The sidebar is a slide-out menu on phones and tablets.
    (function () {
        var admin = document.querySelector('[data-admin]');
        var toggle = document.querySelector('[data-nav-toggle]');
        var set = function (open) {
            if (open === admin.classList.contains('is-nav-open')) return;
            admin.classList.toggle('is-nav-open', open);
            document.documentElement.classList.toggle('is-nav-locked', open);
            toggle.setAttribute('aria-expanded', String(open));
            if (open) { admin.querySelector('.sidebar__close').focus(); } else { toggle.focus(); }
        };
        toggle.addEventListener('click', function () { set(true); });
        document.querySelectorAll('[data-nav-close]').forEach(function (el) { el.addEventListener('click', function () { set(false); }); });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape') set(false); });
    })();

    // Modal windows are <dialog class="modal"> elements: [data-modal-open="its id"] opens one,
    // [data-modal-close], Escape or a click outside it closes it, and [data-modal-autoopen] opens
    // it straight away (e.g. to show what to fix after saving failed).
    (function () {
        var pressedOn = null;
        document.addEventListener('pointerdown', function (event) { pressedOn = event.target; });
        document.addEventListener('click', function (event) {
            var opener = event.target.closest('[data-modal-open]');
            if (opener) {
                var dialog = document.getElementById(opener.getAttribute('data-modal-open'));
                if (dialog && !dialog.open) {
                    event.preventDefault();
                    dialog.showModal();
                }
                return;
            }
            var closer = event.target.closest('[data-modal-close]');
            if (closer && closer.closest('dialog')) {
                closer.closest('dialog').close();
                return;
            }
            // A click on the dimmed backdrop lands on the <dialog> itself (its content fills it).
            if (event.target.matches('dialog.modal') && pressedOn === event.target) event.target.close();
        });
        document.querySelectorAll('dialog.modal[data-modal-autoopen]').forEach(function (dialog) { dialog.showModal(); });
    })();

    // The account menu closes on Escape or a click anywhere else.
    (function () {
        var account = document.querySelector('[data-account]');
        document.addEventListener('click', function (event) { if (!account.contains(event.target)) account.open = false; });
        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape' || !account.open) return;
            account.open = false;
            account.querySelector('summary').focus();
        });
    })();
</script>
@stack('scripts')
</body>
</html>
