<?php

use App\Models\TicketBooking;
use App\Models\TicketEvent;
use App\Models\User;
use App\Support\TicketBooker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
});

function eventPayload(array $overrides = []): array
{
    return [
        'title' => 'Annual Concert',
        'subtitle' => 'Music Night',
        'slug' => 'music-night',
        'kind' => 'Concert',
        'starts_at' => '2027-03-15T19:00',
        'venue' => 'College Auditorium',
        'hotlines' => '071 111 1111, 070 222 2222',
        'max_seats_per_booking' => 8,
        'reference_prefix' => 'mn',
        'is_published' => '1',
        'booking_open' => '1',
        'is_featured' => '0',
        ...$overrides,
    ];
}

test('only admins can manage ticketed events', function () {
    $this->get(route('admin.ticket-events.index'))->assertRedirect(route('admin.login'));

    $this->actingAs(User::factory()->create())->get(route('admin.ticket-events.index'))->assertForbidden();

    $event = TicketEvent::factory()->withSeatMap()->create();
    $this->actingAs($this->admin);

    $this->get(route('admin.ticket-events.index'))->assertOk()->assertSee($event->title);
    $this->get(route('admin.ticket-events.create'))->assertOk();
    $this->get(route('admin.ticket-events.show', $event))->assertOk();
    $this->get(route('admin.ticket-events.edit', $event))->assertOk();
    $this->get(route('admin.ticket-events.seat-map', $event))->assertOk();
});

test('an admin can create an event with a poster, entered in Sri Lanka time', function () {
    Storage::fake('public');

    $this->actingAs($this->admin)
        ->post(route('admin.ticket-events.store'), eventPayload(['poster' => UploadedFile::fake()->image('poster.jpg', 400, 500)]))
        ->assertRedirect();

    $event = TicketEvent::sole();

    expect($event)
        ->slug->toBe('music-night')
        ->reference_prefix->toBe('MN')
        ->hotlines->toBe(['071 111 1111', '070 222 2222'])
        ->is_published->toBeTrue()
        ->is_featured->toBeFalse()
        ->and($event->starts_at->utc()->format('Y-m-d H:i'))->toBe('2027-03-15 13:30')
        ->and($event->localStartsAt()->format('Y-m-d H:i'))->toBe('2027-03-15 19:00');

    Storage::disk('public')->assertExists(str_replace('storage/', '', $event->poster));
});

test('a new event can copy the seat map of another event', function () {
    $source = TicketEvent::factory()->withSeatMap()->create(['blocked_seats' => ['VIP-1']]);

    $this->actingAs($this->admin)
        ->post(route('admin.ticket-events.store'), eventPayload(['copy_layout_from' => $source->id]))
        ->assertRedirect();

    $copy = TicketEvent::where('slug', 'music-night')->sole();

    expect($copy->classes->pluck('price')->all())->toBe([2500, 1000, 500])
        ->and($copy->sections()->count())->toBe(3)
        ->and($copy->seats()->keys()->all())->toBe($source->seats()->keys()->all())
        ->and($copy->sections->pluck('ticket_class_id')->intersect($source->classes->pluck('id')))->toBeEmpty();
});

test('event details are validated', function () {
    TicketEvent::factory()->create(['slug' => 'taken']);

    $this->actingAs($this->admin)
        ->post(route('admin.ticket-events.store'), eventPayload(['slug' => 'taken', 'venue' => '', 'reference_prefix' => '12']))
        ->assertSessionHasErrors(['slug', 'venue', 'reference_prefix']);
});

test('an admin can update and delete an event, removing its bookings', function () {
    $event = TicketEvent::factory()->withSeatMap()->create();
    (new TicketBooker($event))->book(['VIP-1'], ['customer_name' => 'A', 'status' => 'pending', 'source' => 'admin']);

    $this->actingAs($this->admin)
        ->put(route('admin.ticket-events.update', $event), eventPayload(['slug' => $event->slug, 'is_published' => '0']))
        ->assertRedirect();

    expect($event->fresh())->title->toBe('Annual Concert')->is_published->toBeFalse();

    $this->delete(route('admin.ticket-events.destroy', $event))->assertRedirect(route('admin.ticket-events.index'));

    expect(TicketEvent::count())->toBe(0)->and(TicketBooking::count())->toBe(0);
});

test('an admin builds a seat map from ticket classes and sections', function () {
    $event = TicketEvent::factory()->create();
    $this->actingAs($this->admin);

    $this->post(route('admin.ticket-events.classes.store', $event), ['name' => 'Stalls', 'price' => 1500, 'tone' => 'blue'])
        ->assertSessionHasNoErrors();
    $class = $event->classes()->sole();

    $this->post(route('admin.ticket-events.sections.store', $event), [
        'name' => 'Stalls', 'ticket_class_id' => $class->id, 'prefix' => 'st', 'rows' => 3,
        'blocks' => '5, 6, 5', 'numbering' => 'per_row', 'row_labels' => 'letters', 'first_row' => 1,
    ])->assertSessionHasNoErrors();

    $seats = $event->refreshSeatLayout()->seats();

    expect($seats)->toHaveCount(48)
        ->and($seats->keys()->first())->toBe('ST-A-1')
        ->and($seats->keys()->last())->toBe('ST-C-16')
        ->and($seats->first()['price'])->toBe(1500);

    $this->put(route('admin.ticket-events.classes.update', [$event, $class]), ['name' => 'Stalls', 'price' => 1800, 'tone' => 'teal'])
        ->assertSessionHasNoErrors();

    expect($event->refreshSeatLayout()->seats()->first()['price'])->toBe(1800);
});

test('section prefixes must be unique within an event', function () {
    $event = TicketEvent::factory()->withSeatMap()->create();

    $this->actingAs($this->admin)->post(route('admin.ticket-events.sections.store', $event), [
        'name' => 'More VIP', 'ticket_class_id' => $event->classes->first()->id, 'prefix' => 'VIP', 'rows' => 1,
        'blocks' => '4', 'numbering' => 'serpentine', 'row_labels' => 'numbers', 'first_row' => 1,
    ])->assertSessionHasErrorsIn('section', 'prefix');
});

test('seat map changes that would remove a booked seat are refused', function () {
    $event = TicketEvent::factory()->withSeatMap()->create();
    $vip = $event->sections()->where('prefix', 'VIP')->sole();
    (new TicketBooker($event))->book(['VIP-16'], ['customer_name' => 'A', 'status' => 'pending', 'source' => 'admin']);

    $this->actingAs($this->admin);

    // Shrinking VIP from 2 rows to 1 would remove VIP-16.
    $this->put(route('admin.ticket-events.sections.update', [$event, $vip]), [
        ...$vip->only(['name', 'ticket_class_id', 'prefix', 'numbering', 'row_labels', 'first_row']),
        'rows' => 1, 'blocks' => '4, 4',
    ])->assertSessionHasErrorsIn('section', 'rows');

    $this->delete(route('admin.ticket-events.sections.destroy', [$event, $vip]))->assertSessionHasErrorsIn('section', 'rows');
    $this->delete(route('admin.ticket-events.classes.destroy', [$event, $vip->ticket_class_id]))->assertSessionHasErrors('class');

    // Adding a row is fine: VIP-16 still exists.
    $this->put(route('admin.ticket-events.sections.update', [$event, $vip]), [
        ...$vip->only(['name', 'ticket_class_id', 'prefix', 'numbering', 'row_labels', 'first_row']),
        'rows' => 3, 'blocks' => '4, 4',
    ])->assertSessionHasNoErrors();

    expect($vip->fresh()->rows)->toBe(3);
});

test('admins can mark seats not for sale or remove them, but never a booked seat', function () {
    $event = TicketEvent::factory()->withSeatMap()->create();
    (new TicketBooker($event))->book(['BAL-1'], ['customer_name' => 'A', 'status' => 'pending', 'source' => 'admin']);

    $this->actingAs($this->admin);

    $this->put(route('admin.ticket-events.seat-map.seats', $event), [
        'blocked_seats' => json_encode(['VIP-1', 'NOPE-1']),
        'hidden_seats' => json_encode(['BACK-4', 'BACK-5']),
    ])->assertSessionHasNoErrors();

    $event->refresh()->refreshSeatLayout();

    expect($event->blocked_seats)->toBe(['VIP-1'])
        ->and($event->hidden_seats)->toBe(['BACK-4', 'BACK-5'])
        ->and($event->seats()->has('VIP-1'))->toBeFalse()
        ->and($event->seats()->has('BACK-4'))->toBeFalse()
        ->and($event->seats()->count())->toBe(56 - 3);

    $this->put(route('admin.ticket-events.seat-map.seats', $event), ['blocked_seats' => json_encode(['BAL-1'])])
        ->assertSessionHasErrors('seats');

    expect($event->fresh()->blocked_seats)->toBe(['VIP-1']);

    $this->post(route('tickets.store', $event), ['seats' => ['VIP-1'], 'customer_name' => 'B', 'phone' => '0712345678'])
        ->assertSessionHasErrors('seats.0');
});

test('an admin can delete a booking, putting its seats back on sale', function () {
    $event = TicketEvent::factory()->withSeatMap()->create();
    $booker = new TicketBooker($event);
    $first = $booker->book(['VIP-1', 'VIP-2'], ['customer_name' => 'Test Booking', 'status' => 'pending', 'source' => 'admin']);
    $second = $booker->book(['VIP-3'], ['customer_name' => 'Duplicate', 'status' => 'confirmed', 'source' => 'admin']);

    $this->get(route('admin.ticket-bookings.show', $first))->assertRedirect();
    $this->delete(route('admin.ticket-bookings.destroy', $first))->assertRedirect();
    expect(TicketBooking::count())->toBe(2);

    $this->actingAs($this->admin)
        ->get(route('admin.ticket-events.show', $event))
        ->assertSee(route('admin.ticket-bookings.destroy', $first));
    $this->get(route('admin.ticket-bookings.show', $first))->assertSee('Delete booking');

    // From the booking's own page: back to the event's bookings.
    $this->from(route('admin.ticket-bookings.show', $first))
        ->delete(route('admin.ticket-bookings.destroy', $first))
        ->assertRedirect(route('admin.ticket-events.show', $event))
        ->assertSessionHas('status', "Booking {$first->reference} deleted — its 2 seats are back on sale.");

    // From the list: stay on the list.
    $list = route('admin.ticket-events.show', ['event' => $event, 'q' => 'Dup']);
    $this->from($list)->delete(route('admin.ticket-bookings.destroy', $second))->assertRedirect($list);

    expect(TicketBooking::count())->toBe(0)
        ->and($event->heldSeats()->count())->toBe(0);

    $again = $booker->book(['VIP-1', 'VIP-2', 'VIP-3'], ['customer_name' => 'New Buyer', 'status' => 'pending', 'source' => 'admin']);
    expect($again->seat_count)->toBe(3);
});

test('an admin can clear the cancelled, unpaid or all bookings of an event at once', function () {
    $event = TicketEvent::factory()->withSeatMap()->create();
    $other = TicketEvent::factory()->withSeatMap()->create();
    $booker = new TicketBooker($event);
    $cancelled = $booker->book(['VIP-1'], ['customer_name' => 'Gone', 'status' => 'pending', 'source' => 'admin']);
    $cancelled->cancel();
    $booker->book(['VIP-2', 'VIP-3'], ['customer_name' => 'Unpaid', 'status' => 'pending', 'source' => 'admin']);
    $booker->book(['VIP-4'], ['customer_name' => 'Paid', 'status' => 'confirmed', 'source' => 'admin', 'payment_method' => 'cash', 'paid_at' => now()]);
    $elsewhere = (new TicketBooker($other))->book(['VIP-1'], ['customer_name' => 'Other Show', 'status' => 'pending', 'source' => 'admin']);

    $this->delete(route('admin.ticket-events.bookings.clear', $event), ['scope' => 'all', 'confirm' => 'DELETE'])->assertRedirect();
    expect(TicketBooking::count())->toBe(4);

    $this->actingAs($this->admin)
        ->get(route('admin.ticket-events.show', $event))
        ->assertSee('data-modal-open="clear-bookings"', false)
        ->assertSee(route('admin.ticket-events.bookings.clear', $event))
        ->assertSee('Includes 1 paid booking');

    // Nothing goes without typing DELETE, and the dialog opens again to say so.
    $this->get(route('admin.ticket-events.show', $event))
        ->assertDontSee('id="clear-bookings" aria-labelledby="clear-bookings-title" data-modal-autoopen>', false);
    $this->from(route('admin.ticket-events.show', $event))->followingRedirects()
        ->delete(route('admin.ticket-events.bookings.clear', $event), ['scope' => 'all', 'confirm' => 'yes'])
        ->assertOk()
        ->assertSee('id="clear-bookings" aria-labelledby="clear-bookings-title" data-modal-autoopen>', false)
        ->assertSee('Type DELETE in the box to confirm.');
    $this->delete(route('admin.ticket-events.bookings.clear', $event), ['scope' => 'paid', 'confirm' => 'DELETE'])
        ->assertSessionHasErrors('scope');
    expect(TicketBooking::count())->toBe(4);

    $this->delete(route('admin.ticket-events.bookings.clear', $event), ['scope' => 'cancelled', 'confirm' => ' delete '])
        ->assertRedirect(route('admin.ticket-events.show', $event))
        ->assertSessionHas('status', 'Deleted 1 booking.');
    expect(TicketBooking::find($cancelled->id))->toBeNull()
        ->and($event->bookings()->count())->toBe(2);

    $this->delete(route('admin.ticket-events.bookings.clear', $event), ['scope' => 'pending', 'confirm' => 'DELETE'])
        ->assertSessionHas('status', 'Deleted 1 booking — 2 seats are back on sale.');
    $this->delete(route('admin.ticket-events.bookings.clear', $event), ['scope' => 'pending', 'confirm' => 'DELETE'])
        ->assertSessionHas('status', 'There were no unpaid bookings to delete.');

    $this->delete(route('admin.ticket-events.bookings.clear', $event), ['scope' => 'all', 'confirm' => 'DELETE'])
        ->assertSessionHas('status', 'Deleted 1 booking — 1 seat is back on sale.');

    expect($event->bookings()->count())->toBe(0)
        ->and($event->heldSeats()->count())->toBe(0)
        ->and($elsewhere->fresh())->not->toBeNull();

    $this->get(route('admin.ticket-events.show', $event))->assertDontSee('data-modal-open="clear-bookings"', false);
    expect($booker->book(['VIP-1', 'VIP-2', 'VIP-3', 'VIP-4'], ['customer_name' => 'New', 'status' => 'pending', 'source' => 'admin'])->seat_count)->toBe(4);
});
