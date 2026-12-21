<?php

use App\Models\TicketBooking;
use App\Models\TicketEvent;
use App\Models\TicketPayment;
use App\Models\User;
use App\Support\TicketBooker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
});

function dashboardBooking(TicketEvent $event, array $seats, array $attributes = []): TicketBooking
{
    return (new TicketBooker($event))->book($seats, [
        'customer_name' => 'Kasun Perera',
        'phone' => '0712345678',
        'status' => TicketBooking::STATUS_PENDING,
        'source' => 'online',
        ...$attributes,
    ]);
}

test('the dashboard shows the seats and money of the next event', function () {
    $this->travelTo('2026-12-18 12:00:00');
    TicketEvent::factory()->withSeatMap()->create(['title' => 'Later Show', 'starts_at' => '2027-02-01 13:00:00']);
    $event = TicketEvent::factory()->withSeatMap()->create(['title' => 'Next Show', 'starts_at' => '2026-12-27 13:00:00']);

    dashboardBooking($event, ['VIP-1', 'VIP-2'], ['status' => TicketBooking::STATUS_CONFIRMED, 'payment_method' => 'cash']);
    dashboardBooking($event, ['BAL-1'], ['status' => TicketBooking::STATUS_CONFIRMED, 'payment_method' => 'complimentary']);
    dashboardBooking($event, ['BACK-1', 'BACK-2']);

    $show = $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Next Show')
        ->assertSee('9 days to go')
        ->assertSee('Bookings waiting for payment')
        ->viewData('show');

    expect($show)->toMatchArray(['capacity' => 56, 'sold' => 3, 'reserved' => 2, 'collected' => 5000]);
});

test('a card payment that needs a refund is the first thing on the dashboard', function () {
    $booking = dashboardBooking(TicketEvent::factory()->withSeatMap()->create(), ['VIP-1']);
    TicketPayment::factory()->for($booking, 'booking')->paid()->create();
    $booking->cancel();

    $this->get(route('admin.dashboard'))
        ->assertSee('Card payments to check or refund')
        ->assertSee(route('admin.ticket-bookings.show', $booking));
});

test('the dashboard works with nothing in it', function () {
    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('No ticketed event coming up')
        ->assertSee('All caught up');
});

test('every section of the admin panel opens and is marked in the menu', function (string $route) {
    $this->get(route($route))->assertOk()->assertSee('<a href="'.route($route).'" class="is-active"', false);
})->with([
    'admin.dashboard', 'admin.ticket-events.index', 'admin.messages.index', 'admin.members.index', 'admin.funds.index',
    'admin.olympiad.index', 'admin.student-intake.index', 'admin.news.index', 'admin.events.index', 'admin.media.index',
    'admin.committee.index', 'admin.settings.edit',
]);

test('the sign-in page opens', function () {
    auth()->logout();

    $this->get(route('admin.login'))->assertOk()->assertSee('Sign in to the admin panel');
});

test('the top bar shows the signed-in account, where you are and a way to sign out', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true, 'name' => 'Nimal Silva', 'email' => 'nimal@example.test']));

    $this->get(route('admin.news.create'))
        ->assertOk()
        ->assertSee('Signed in as Nimal Silva')
        ->assertSee('nimal@example.test')
        ->assertSee('action="'.route('admin.logout').'"', false)
        ->assertSee('<a href="'.route('admin.news.index').'">News</a>', false);

    $this->get(route('admin.news.index'))->assertSee('<span aria-current="page">News</span>', false);
});
