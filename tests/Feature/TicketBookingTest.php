<?php

use App\Models\TicketBooking;
use App\Models\TicketBookingSeat;
use App\Models\TicketEvent;
use App\Models\User;
use App\Support\TicketBooker;
use Database\Seeders\OluHaluwoSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
 * The factory hall (TicketEventFactory::withSeatMap):
 *   VIP  2 rows × (4 + 4)  Rs. 2,500   VIP-1 … VIP-16
 *   BACK 3 rows × (4 + 4)  Rs. 1,000   BACK-1 … BACK-24
 *   BAL  2 rows × (4 + 4)  Rs.   500   BAL-1 … BAL-16
 */
beforeEach(function () {
    $this->event = TicketEvent::factory()->withSeatMap()->create(['slug' => 'test-show', 'reference_prefix' => 'TS']);
});

function bookSeats(TicketEvent $event, array $seats, array $attributes = []): TicketBooking
{
    return (new TicketBooker($event))->book($seats, [
        'customer_name' => 'Kasun Perera',
        'phone' => '0712345678',
        'status' => TicketBooking::STATUS_PENDING,
        'source' => 'online',
        ...$attributes,
    ]);
}

function admin(): User
{
    return User::factory()->create(['is_admin' => true]);
}

test('the event page shows its seat map with taken seats disabled', function () {
    bookSeats($this->event, ['VIP-1']);

    $this->get(route('tickets.show', $this->event))
        ->assertOk()
        ->assertSee($this->event->title)
        ->assertSee('value="VIP-2"', false)
        ->assertDontSee('value="VIP-1"', false);
});

test('the tickets page goes straight to the only event, or lists several', function () {
    $this->get(route('tickets'))->assertRedirect(route('tickets.show', $this->event));

    TicketEvent::factory()->withSeatMap()->create(['title' => 'Second Show']);

    $this->get(route('tickets'))->assertOk()->assertSee($this->event->title)->assertSee('Second Show');
});

test('draft events are hidden from visitors but previewable by admins', function () {
    $draft = TicketEvent::factory()->draft()->withSeatMap()->create();

    $this->get(route('tickets.show', $draft))->assertNotFound();
    $this->actingAs(admin())->get(route('tickets.show', $draft))->assertOk()->assertSee('Preview');
});

test('a visitor can reserve seats and is sent to their booking page', function () {
    $response = $this->post(route('tickets.store', $this->event), [
        'seats' => ['VIP-1', 'VIP-2', 'BAL-5'],
        'customer_name' => 'Nimali Silva',
        'phone' => '071 234 5678',
        'email' => 'nimali@example.com',
    ]);

    $booking = TicketBooking::sole();

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('/tickets/booking/'.$booking->reference)
        ->and($booking)
        ->ticket_event_id->toBe($this->event->id)
        ->status->toBe(TicketBooking::STATUS_PENDING)
        ->source->toBe('online')
        ->seat_count->toBe(3)
        ->total_amount->toBe(2500 + 2500 + 500)
        ->reference->toStartWith('TS')
        ->and($booking->seatCodes())->toBe(['VIP-1', 'VIP-2', 'BAL-5'])
        ->and(TicketBookingSeat::pluck('seat_code')->all())->toEqualCanonicalizing(['VIP-1', 'VIP-2', 'BAL-5']);

    $this->get($response->headers->get('Location'))
        ->assertOk()
        ->assertSee($booking->reference)
        ->assertSee('Rs. 5,500');
});

test('a seat that is already booked cannot be booked again', function () {
    bookSeats($this->event, ['VIP-3']);

    $this->from(route('tickets.show', $this->event))->post(route('tickets.store', $this->event), [
        'seats' => ['VIP-3', 'VIP-4'],
        'customer_name' => 'Second Person',
        'phone' => '0771234567',
    ])->assertSessionHasErrors('seats');

    expect(TicketBooking::count())->toBe(1)
        ->and(TicketBookingSeat::where('seat_code', 'VIP-4')->exists())->toBeFalse();
});

test('the same seat code can be booked once in each event', function () {
    $other = TicketEvent::factory()->withSeatMap()->create();

    bookSeats($this->event, ['VIP-5']);
    bookSeats($other, ['VIP-5']);

    expect(TicketBookingSeat::where('seat_code', 'VIP-5')->count())->toBe(2);
});

test('the database refuses a second hold on the same seat of an event', function () {
    $booking = bookSeats($this->event, ['VIP-6']);

    expect(fn () => $booking->heldSeats()->create(['ticket_event_id' => $this->event->id, 'seat_code' => 'VIP-6', 'price' => 2500]))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('booking rejects unknown seats, too many seats and a bad phone number', function (array $payload, string $errorField) {
    $this->post(route('tickets.store', $this->event), [
        'seats' => ['VIP-1'],
        'customer_name' => 'Test Person',
        'phone' => '0712345678',
        ...$payload,
    ])->assertSessionHasErrors($errorField);

    expect(TicketBooking::count())->toBe(0);
})->with([
    'unknown seat' => [['seats' => ['VIP-999']], 'seats.0'],
    'no seats' => [['seats' => []], 'seats'],
    'too many seats' => [['seats' => array_map(fn ($n) => "BACK-{$n}", range(1, 11))], 'seats'],
    'invalid phone' => [['phone' => 'call me'], 'phone'],
    'missing name' => [['customer_name' => ''], 'customer_name'],
]);

test('online booking is refused once the event has started or booking is switched off', function () {
    $payload = ['seats' => ['VIP-1'], 'customer_name' => 'Late Person', 'phone' => '0712345678'];

    $this->event->update(['booking_open' => false]);
    $this->post(route('tickets.store', $this->event), $payload)->assertSessionHasErrors('seats');

    $this->event->update(['booking_open' => true]);
    $this->travelTo($this->event->starts_at->addMinute());
    $this->post(route('tickets.store', $this->event), $payload)->assertSessionHasErrors('seats');

    expect(TicketBooking::count())->toBe(0);
});

test('the booking page needs the signed link', function () {
    $booking = bookSeats($this->event, ['BACK-1']);

    $this->get(route('tickets.booking', ['booking' => $booking->reference]))->assertForbidden();
    $this->get(URL::signedRoute('tickets.booking', ['booking' => $booking->reference]))->assertOk();
});

test('availability lists the seats of that event that are currently held', function () {
    bookSeats($this->event, ['BACK-7', 'BACK-8']);
    bookSeats(TicketEvent::factory()->withSeatMap()->create(), ['BACK-9']);

    $this->getJson(route('tickets.availability', $this->event))
        ->assertOk()
        ->assertExactJson(['taken' => ['BACK-7', 'BACK-8']]);
});

test('an admin can record a paid phone booking on the seat chart', function () {
    $this->actingAs(admin())->get(route('admin.ticket-events.bookings.create', $this->event))
        ->assertOk()
        ->assertSee('<dialog class="modal" id="add-booking"', false)
        ->assertSee('data-modal-open="add-booking"', false)
        ->assertDontSee('id="add-booking" aria-labelledby="add-booking-title" data-modal-autoopen>', false);

    $this->actingAs(admin())->post(route('admin.ticket-events.bookings.store', $this->event), [
        'seats' => ['VIP-10', 'VIP-11'],
        'customer_name' => 'Phone Buyer',
        'phone' => '0706188188',
        'status' => TicketBooking::STATUS_CONFIRMED,
        'payment_method' => 'cash',
        'payment_reference' => 'R-001',
    ])->assertRedirect();

    expect(TicketBooking::sole())
        ->status->toBe(TicketBooking::STATUS_CONFIRMED)
        ->source->toBe('admin')
        ->payment_method->toBe('cash')
        ->payment_reference->toBe('R-001')
        ->paid_at->not->toBeNull()
        ->total_amount->toBe(5000);
});

test('an admin can mark a pending booking as paid', function () {
    $booking = bookSeats($this->event, ['BACK-20']);

    $this->actingAs(admin())->get(route('admin.ticket-bookings.show', $booking))->assertOk();
    $this->actingAs(admin())
        ->post(route('admin.ticket-bookings.confirm', $booking), ['payment_method' => 'bank_transfer'])
        ->assertRedirect();

    expect($booking->fresh())
        ->status->toBe(TicketBooking::STATUS_CONFIRMED)
        ->payment_method->toBe('bank_transfer');
});

test('cancelling a booking releases its seats for someone else', function () {
    $booking = bookSeats($this->event, ['BAL-10', 'BAL-11']);

    $this->actingAs(admin())->post(route('admin.ticket-bookings.cancel', $booking))->assertRedirect();

    expect($booking->fresh())
        ->status->toBe(TicketBooking::STATUS_CANCELLED)
        ->seatCodes()->toBe(['BAL-10', 'BAL-11'])
        ->and(TicketBookingSeat::count())->toBe(0)
        ->and(bookSeats($this->event, ['BAL-10'])->seatCodes())->toBe(['BAL-10']);

    $this->actingAs(admin())
        ->post(route('admin.ticket-bookings.confirm', $booking), ['payment_method' => 'cash'])
        ->assertSessionHasErrors('status');
});

test('an admin can release some seats and keep the rest of the booking', function () {
    $booking = bookSeats($this->event, ['VIP-12', 'VIP-13', 'BACK-15']);

    $this->actingAs(admin())
        ->post(route('admin.ticket-bookings.release', $booking), ['release_seats' => 'vip-13, BACK-15'])
        ->assertSessionHasNoErrors();

    expect($booking->fresh())
        ->seatCodes()->toBe(['VIP-12'])
        ->total_amount->toBe(2500)
        ->notes->toContain('Released VIP-13, BACK-15')
        ->and(TicketBookingSeat::pluck('seat_code')->all())->toBe(['VIP-12']);

    $this->actingAs(admin())
        ->post(route('admin.ticket-bookings.release', $booking), ['release_seats' => 'VIP-1'])
        ->assertSessionHasErrors('release_seats');

    $this->actingAs(admin())->post(route('admin.ticket-bookings.release', $booking), ['release_seats' => 'VIP-12']);

    expect($booking->fresh()->status)->toBe(TicketBooking::STATUS_CANCELLED);
});

test('the Olu Haluwo seeder builds the real hall and records the reserved seats once', function () {
    $this->seed(OluHaluwoSeeder::class);
    $this->seed(OluHaluwoSeeder::class);

    $event = TicketEvent::where('slug', OluHaluwoSeeder::SLUG)->sole();
    $classes = $event->classes->pluck('id', 'name');

    expect($event->capacityByClass())->toBe([$classes['VIP Front'] => 256, $classes['Back Seats'] => 768, $classes['Balcony'] => 256])
        ->and($event->bookings()->sole())
        ->seat_count->toBe(337)
        ->status->toBe(TicketBooking::STATUS_PENDING)
        ->and($event->localStartsAt()->format('Y-m-d H:i'))->toBe('2026-12-27 18:30');
});

test('a mistyped phone number is caught in the browser with the same rule as the server', function () {
    $this->get(route('tickets.show', $this->event))
        ->assertOk()
        ->assertSee('pattern="\+?[0-9][0-9\s\-]{8,18}"', false)
        ->assertSee('Please enter a valid phone number, e.g. 071 234 5678.');

    foreach (['071 234 5678', '+94 71 234 5678', '071-234-5678'] as $accepted) {
        expect(preg_match('/^\+?[0-9][0-9\s\-]{8,18}$/', $accepted))->toBe(1);
    }
});

test('a rejected phone number is shown at the phone field, keeping the chosen seats and details', function () {
    $this->from(route('tickets.show', $this->event))
        ->followingRedirects()
        ->post(route('tickets.store', $this->event), ['seats' => ['VIP-1'], 'customer_name' => 'Test Person', 'phone' => '12345'])
        ->assertOk()
        ->assertSee('aria-invalid="true" aria-describedby="phone_error"', false)
        ->assertSee('<p class="tk-field-error" id="phone_error">Please enter a valid phone number, e.g. 071 234 5678.</p>', false)
        ->assertDontSee('Please check the following')
        ->assertSee('value="Test Person"', false)
        ->assertSee('value="12345"', false);

    expect(TicketBooking::count())->toBe(0);
});

test('seat problems are still listed above the seat map', function () {
    $this->from(route('tickets.show', $this->event))
        ->followingRedirects()
        ->post(route('tickets.store', $this->event), ['seats' => [], 'customer_name' => 'Test Person', 'phone' => '0712345678'])
        ->assertSee('Please check the following')
        ->assertSee('Please select at least one seat')
        ->assertDontSee('tk-field-error');
});

test('the add booking dialog opens again with the problems when a booking is not saved', function () {
    $chart = route('admin.ticket-events.bookings.create', $this->event);

    $this->actingAs(admin())->from($chart)->followingRedirects()->post(route('admin.ticket-events.bookings.store', $this->event), [
        'seats' => ['VIP-10'],
        'customer_name' => 'Phone Buyer',
        'status' => TicketBooking::STATUS_CONFIRMED,
    ])
        ->assertOk()
        ->assertSee('id="add-booking" aria-labelledby="add-booking-title" data-modal-autoopen>', false)
        ->assertSee('<div class="flash flash--err modal__errors" role="alert">', false)
        ->assertSee('Choose how this booking was paid.')
        ->assertSee('value="Phone Buyer"', false);

    expect(TicketBooking::count())->toBe(0);
});
