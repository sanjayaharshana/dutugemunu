<?php

use App\Mail\TicketConfirmation;
use App\Models\TicketBooking;
use App\Models\TicketBookingSeat;
use App\Models\TicketEvent;
use App\Models\TicketPayment;
use App\Models\User;
use App\Support\TicketBooker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config(['services.mastercard' => [
        'url' => 'https://gateway.test',
        'merchant_id' => 'DCOSA700',
        'api_password' => 'secret-password',
        'api_version' => '100',
        'currency' => 'LKR',
        'merchant_name' => 'Dutugemunu OSA',
        'webhook_secret' => 'webhook-secret',
    ], 'services.recaptcha' => ['site_key' => 'site-key', 'secret_key' => 'captcha-secret']]);
    Http::preventStrayRequests();
    Http::fake(['www.google.com/recaptcha/*' => fn (Request $request) => Http::response(['success' => $request['response'] === 'ticked'])]);

    $this->event = TicketEvent::factory()->withSeatMap()->create(['subtitle' => 'Test Show']);
    $this->booking = (new TicketBooker($this->event))->book(['VIP-1', 'VIP-2', 'BAL-5'], [
        'customer_name' => 'Kasun Perera',
        'phone' => '0712345678',
        'status' => TicketBooking::STATUS_PENDING,
        'source' => 'online',
    ]);
});

/** The gateway's answer to "Retrieve Order". */
function gatewayOrder(array $overrides = []): array
{
    return [
        'result' => 'SUCCESS',
        'status' => 'CAPTURED',
        'amount' => 5500.00,
        'currency' => 'LKR',
        'totalCapturedAmount' => 5500.00,
        'transaction' => [
            ['result' => 'SUCCESS', 'transaction' => ['type' => 'AUTHENTICATION']],
            ['result' => 'SUCCESS', 'transaction' => ['type' => 'PAYMENT', 'receipt' => '635211000123']],
        ],
        ...$overrides,
    ];
}

function unknownOrder(): array
{
    return ['result' => 'ERROR', 'error' => ['cause' => 'INVALID_REQUEST', 'explanation' => 'Unable to find order']];
}

function bookingUrl(TicketBooking $booking): string
{
    return URL::signedRoute('tickets.booking', ['booking' => $booking->reference]);
}

function payUrl(TicketBooking $booking): string
{
    return URL::signedRoute('tickets.pay', ['booking' => $booking->reference]);
}

/** What the "I'm not a robot" box adds to the form. */
function notARobot(string $answer = 'ticked'): array
{
    return ['g-recaptcha-response' => $answer];
}

test('card payment is not offered until the gateway and reCAPTCHA are configured', function (string $missing) {
    config([$missing => null]);

    $this->get(bookingUrl($this->booking))->assertOk()->assertDontSee('by card');
    $this->post(payUrl($this->booking), notARobot())->assertRedirect(bookingUrl($this->booking));

    expect(TicketPayment::count())->toBe(0);
})->with(['services.mastercard.api_password', 'services.mastercard.merchant_id', 'services.recaptcha.site_key', 'services.recaptcha.secret_key']);

test('the payment page only opens for someone who ticked the reCAPTCHA box', function (array $form) {
    $this->followingRedirects()->post(payUrl($this->booking), $form)
        ->assertOk()
        ->assertSee('before you pay')
        ->assertSee('data-sitekey="site-key"', false);

    expect(TicketPayment::count())->toBe(0)
        ->and($this->booking->fresh()->isPending())->toBeTrue();
})->with([
    'not ticked' => [[]],
    'refused by Google' => [['g-recaptcha-response' => 'forged']],
    'not a string' => [['g-recaptcha-response' => ['ticked']]],
]);

test('nothing is charged when Google cannot be asked', function () {
    Http::swap(new Factory);
    Http::fake(['*' => Http::failedConnection()]);

    $this->followingRedirects()->post(payUrl($this->booking), notARobot())->assertSee('The card payment page is not available right now');

    expect(TicketPayment::count())->toBe(0);
});

test('with the bank\'s test account only admins can pay by card', function () {
    config(['services.mastercard.merchant_id' => 'TEST700186410592']);
    Http::fake(['*/session' => Http::response(['result' => 'SUCCESS', 'session' => ['id' => 'SESSION1']], 201)]);

    $this->get(bookingUrl($this->booking))->assertOk()->assertDontSee('by card');
    $this->get(route('tickets.show', $this->event))->assertOk()->assertDontSee('pay by card')->assertDontSee('We accept Visa');
    $this->post(payUrl($this->booking), notARobot())->assertRedirect(bookingUrl($this->booking));
    expect(TicketPayment::count())->toBe(0);

    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $this->get(bookingUrl($this->booking))->assertSee('Test mode')->assertSee('Pay Rs. 5,500 by card');
    $this->post(payUrl($this->booking), notARobot())->assertOk()->assertSee('SESSION1');
});

test('the bank\'s test account can be opened to every visitor for testing', function () {
    config(['services.mastercard.merchant_id' => 'TEST700186410592', 'services.mastercard.test_payments_for_everyone' => true]);
    Http::fake(['*/session' => Http::response(['result' => 'SUCCESS', 'session' => ['id' => 'SESSION1']], 201)]);

    $this->get(route('tickets.show', $this->event))->assertOk()->assertSee('We accept Visa');

    $booking = bookOnline($this->event);

    expect($booking->isOnHold())->toBeTrue();
    $this->get(bookingUrl($booking))->assertOk()
        ->assertSee('open to every visitor for testing')
        ->assertDontSee('only signed-in admins')
        ->assertSee('Pay Rs. '.number_format($booking->total_amount).' by card');
    $this->post(payUrl($booking), notARobot())->assertOk()->assertSee('SESSION1');
    expect($this->isAuthenticated())->toBeFalse();
});

test('the logos the bank asks for are shown where card payment is offered', function () {
    $this->get(route('tickets.show', $this->event))->assertOk()->assertSee('images/payments/boc.png')->assertSee('images/payments/boc-ipg.png');
    $this->get(bookingUrl($this->booking))->assertSee('images/payments/boc.png')->assertDontSee('Test mode');
});

test('the pay link only works when signed', function () {
    $this->post(route('tickets.pay', ['booking' => $this->booking->reference]))->assertForbidden();
});

test('paying opens a checkout session for the amount of the booking', function () {
    Http::fake(['*/session' => Http::response(['result' => 'SUCCESS', 'session' => ['id' => 'SESSION0002776555072F1187121H96'], 'successIndicator' => 'abc'], 201)]);

    $this->get(bookingUrl($this->booking))->assertOk()->assertSee('Pay Rs. 5,500 by card');

    $this->post(payUrl($this->booking), notARobot())
        ->assertOk()
        ->assertSee('SESSION0002776555072F1187121H96')
        ->assertSee('https://gateway.test/static/checkout/checkout.min.js');

    $payment = TicketPayment::sole();

    expect($payment)
        ->status->toBe(TicketPayment::STATUS_STARTED)
        ->amount->toBe(5500)
        ->order_id->toStartWith($this->booking->reference.'-')
        ->and($this->booking->fresh()->isPending())->toBeTrue();

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->url() === 'https://gateway.test/api/rest/version/100/merchant/DCOSA700/session'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('merchant.DCOSA700:secret-password'))
        && $request['apiOperation'] === 'INITIATE_CHECKOUT'
        && $request['interaction']['operation'] === 'PURCHASE'
        && $request['interaction']['returnUrl'] === route('tickets.payment.return', $payment->token)
        && $request['order']['id'] === $payment->order_id
        && $request['order']['amount'] === '5500.00'
        && $request['order']['currency'] === 'LKR');
});

test('a payment the gateway reports as captured confirms the booking', function () {
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake(["*/order/{$payment->order_id}" => Http::response(gatewayOrder())]);

    $this->followingRedirects()
        ->get(route('tickets.payment.return', $payment->token).'?resultIndicator=abc')
        ->assertOk()
        ->assertSee('We received your payment')
        ->assertDontSee('Pay Rs.');

    expect($this->booking->fresh())
        ->status->toBe(TicketBooking::STATUS_CONFIRMED)
        ->payment_method->toBe('online')
        ->payment_reference->toBe($payment->order_id)
        ->paid_at->not->toBeNull()
        ->and($payment->fresh())
        ->status->toBe(TicketPayment::STATUS_PAID)
        ->receipt->toBe('635211000123');
});

test('anything other than a full captured payment leaves the booking pending with its seats held', function (array $order, int $httpStatus, string $paymentStatus) {
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake(['*' => Http::response($order, $httpStatus)]);

    // A made-up result in the link changes nothing: only the gateway's answer counts.
    $this->followingRedirects()
        ->get(route('tickets.payment.return', $payment->token).'?resultIndicator=forged')
        ->assertOk()
        ->assertSee('Your seats are still held')
        ->assertSee('Pay Rs. 5,500 by card');

    expect($this->booking->fresh()->isPending())->toBeTrue()
        ->and($payment->fresh()->status)->toBe($paymentStatus)
        ->and(TicketBookingSeat::count())->toBe(3);
})->with([
    'declined card' => [fn () => gatewayOrder(['result' => 'FAILURE', 'status' => 'FAILED', 'totalCapturedAmount' => 0]), 200, TicketPayment::STATUS_FAILED],
    'cancelled by payer' => [fn () => unknownOrder(), 400, TicketPayment::STATUS_STARTED],
    'only authorized' => [fn () => gatewayOrder(['status' => 'AUTHORIZED', 'totalCapturedAmount' => 0]), 200, TicketPayment::STATUS_STARTED],
    'smaller amount' => [fn () => gatewayOrder(['totalCapturedAmount' => 55.00]), 200, TicketPayment::STATUS_STARTED],
    'another currency' => [fn () => gatewayOrder(['currency' => 'JPY']), 200, TicketPayment::STATUS_STARTED],
    'gateway out of order' => [fn () => ['result' => 'ERROR', 'error' => ['cause' => 'SERVER_FAILED']], 500, TicketPayment::STATUS_STARTED],
    'wrong gateway details' => [fn () => ['result' => 'ERROR', 'error' => ['cause' => 'REQUEST_REJECTED']], 401, TicketPayment::STATUS_STARTED],
    'wrong API password' => [fn () => ['result' => 'ERROR', 'error' => ['cause' => 'INVALID_REQUEST', 'explanation' => 'Invalid credentials.']], 401, TicketPayment::STATUS_STARTED],
]);

test('the booking is kept when the payment page cannot be opened', function () {
    Http::fake(['*' => Http::failedConnection()]);

    $this->followingRedirects()->post(payUrl($this->booking), notARobot())
        ->assertOk()
        ->assertSee('The card payment page is not available right now');

    expect($this->booking->fresh()->isPending())->toBeTrue()
        ->and(TicketPayment::count())->toBe(0);
});

test('paying again first checks whether an earlier attempt went through', function () {
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake(["*/order/{$payment->order_id}" => Http::response(gatewayOrder())]);

    $this->post(payUrl($this->booking), notARobot())->assertRedirect(bookingUrl($this->booking));

    expect($this->booking->fresh()->isConfirmed())->toBeTrue()
        ->and(TicketPayment::count())->toBe(1);
});

test('a declined card can be followed by a new attempt with its own order ID', function () {
    $first = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake([
        '*/order/*' => Http::response(gatewayOrder(['result' => 'FAILURE', 'status' => 'FAILED', 'totalCapturedAmount' => 0])),
        '*/session' => Http::response(['result' => 'SUCCESS', 'session' => ['id' => 'SESSION2']], 201),
    ]);

    $this->post(payUrl($this->booking), notARobot())->assertOk()->assertSee('SESSION2');

    expect(TicketPayment::count())->toBe(2)
        ->and(TicketPayment::latest('id')->first()->order_id)->not->toBe($first->order_id);
});

test('the webhook needs the secret', function (?string $configured, array $headers) {
    config(['services.mastercard.webhook_secret' => $configured]);
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();

    $this->postJson(route('payments.mastercard.webhook'), ['order' => ['id' => $payment->order_id, 'status' => 'CAPTURED']], $headers)
        ->assertForbidden();

    Http::assertNothingSent();
    expect($this->booking->fresh()->isPending())->toBeTrue();
})->with([
    'missing' => ['webhook-secret', []],
    'wrong' => ['webhook-secret', ['X-Notification-Secret' => 'guess']],
    'not configured' => [null, ['X-Notification-Secret' => '']],
]);

test('the webhook confirms a payment when the payer never came back, however often it is sent', function () {
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake(["*/order/{$payment->order_id}" => Http::response(gatewayOrder())]);

    foreach (range(1, 2) as $attempt) {
        $this->postJson(route('payments.mastercard.webhook'), ['order' => ['id' => $payment->order_id]], ['X-Notification-Secret' => 'webhook-secret'])->assertOk();
    }

    $this->postJson(route('payments.mastercard.webhook'), ['order' => ['id' => 'SOMETHING-ELSE']], ['X-Notification-Secret' => 'webhook-secret'])->assertOk();

    expect($this->booking->fresh()->isConfirmed())->toBeTrue()
        ->and($payment->fresh()->isPaid())->toBeTrue();
});

test('the webhook asks to be called again when the gateway cannot be reached', function () {
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake(['*' => Http::failedConnection()]);

    $this->postJson(route('payments.mastercard.webhook'), ['order' => ['id' => $payment->order_id]], ['X-Notification-Secret' => 'webhook-secret'])
        ->assertStatus(503);
});

test('money received for a booking that was cancelled or already paid is flagged, not applied', function (Closure $change, string $bookingStatus) {
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    $change($this->booking);
    Http::fake(["*/order/{$payment->order_id}" => Http::response(gatewayOrder())]);

    $this->followingRedirects()->get(route('tickets.payment.return', $payment->token))
        ->assertOk()
        ->assertSee('does not match this booking any more');

    expect($this->booking->fresh()->status)->toBe($bookingStatus)
        ->and($payment->fresh())->isPaid()->toBeTrue()->isUnapplied()->toBeTrue();

    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)->get(route('admin.ticket-events.show', $this->event))->assertSee('Card payments that need attention');
    $this->actingAs($admin)->get(route('admin.ticket-bookings.show', $this->booking))->assertSee('needs attention');
})->with([
    'cancelled' => [fn (TicketBooking $booking) => $booking->cancel(), TicketBooking::STATUS_CANCELLED],
    'paid in cash' => [fn (TicketBooking $booking) => $booking->markAsPaid('cash', 'R-001'), TicketBooking::STATUS_CONFIRMED],
    'seats released' => [fn (TicketBooking $booking) => $booking->releaseSeats(['BAL-5']), TicketBooking::STATUS_PENDING],
]);

test('an admin cannot cancel a booking the customer has just paid by card', function () {
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake(["*/order/{$payment->order_id}" => Http::response(gatewayOrder())]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.ticket-bookings.cancel', $this->booking))
        ->assertSessionHasErrors('payment');

    expect($this->booking->fresh()->isConfirmed())->toBeTrue()
        ->and(TicketBookingSeat::count())->toBe(3);
});

test('an admin can check a payment with the bank and sees refunds', function () {
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    $admin = User::factory()->create(['is_admin' => true]);
    Http::fake(["*/order/{$payment->order_id}" => Http::sequence()
        ->push(gatewayOrder())
        ->push(gatewayOrder(['status' => 'REFUNDED']))]);

    $this->post(route('admin.ticket-bookings.payments.check', [$this->booking, $payment]))->assertRedirect(route('admin.login'));

    $this->actingAs($admin)->post(route('admin.ticket-bookings.payments.check', [$this->booking, $payment]))->assertSessionHasNoErrors();
    expect($this->booking->fresh()->isConfirmed())->toBeTrue();

    $this->actingAs($admin)->post(route('admin.ticket-bookings.payments.check', [$this->booking, $payment]))->assertSessionHasNoErrors();
    expect($payment->fresh()->status)->toBe(TicketPayment::STATUS_REFUNDED);
});

test('payments whose payer never came back are checked until their payment page has expired', function () {
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake(["*/order/{$payment->order_id}" => Http::sequence()
        ->push(unknownOrder(), 400)
        ->push(['result' => 'ERROR'], 500)
        ->push(gatewayOrder())]);

    $check = function (int $minutes) {
        $this->travel($minutes)->minutes();
        $this->artisan('tickets:check-payments')->assertSuccessful();

        return $this->booking->fresh()->isConfirmed();
    };

    expect($check(1))->toBeFalse(); // too early: the payer is probably still on the payment page
    Http::assertNothingSent();

    expect($check(9))->toBeFalse() // the bank has no payment yet
        ->and($check(10))->toBeFalse() // the bank cannot be reached
        ->and($check(60))->toBeTrue() // paid
        ->and($check(5))->toBeTrue();
    Http::assertSentCount(3);
});

test('an abandoned payment is left alone after a last check', function () {
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake(["*/order/{$payment->order_id}" => Http::response(unknownOrder(), 400)]);

    foreach (range(1, 2) as $run) {
        $this->travel(60)->minutes();
        $this->artisan('tickets:check-payments')->assertSuccessful();
    }

    Http::assertSentCount(1);
    expect($this->booking->fresh()->isPending())->toBeTrue();
});

test('a wrong API password is reported, not taken for a payment that has not happened yet', function () {
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake(['*' => Http::response(['result' => 'ERROR', 'error' => ['cause' => 'INVALID_REQUEST', 'explanation' => 'Invalid credentials.']], 401)]);

    $this->followingRedirects()->get(route('tickets.payment.return', $payment->token))
        ->assertSee('We could not check your payment with the bank yet');

    expect($payment->fresh()->checked_at)->toBeNull();
});

/** Book seats on the website, as a visitor does. */
function bookOnline(TicketEvent $event, array $seats = ['BACK-1', 'BACK-2']): TicketBooking
{
    test()->post(route('tickets.store', $event), ['seats' => $seats, 'customer_name' => 'Nimali Silva', 'phone' => '0712345678'])->assertRedirect();

    return TicketBooking::latest('id')->first();
}

test('an online booking holds its seats for 20 minutes while card payment is offered', function () {
    $this->freezeTime();
    $booking = bookOnline($this->event);

    expect(now()->addMinutes(20)->diffInSeconds($booking->hold_expires_at, true))->toBeLessThan(1.0);

    $this->get(bookingUrl($booking))
        ->assertSee('Your seats are held until')
        ->assertSee('go back on sale')
        ->assertDontSee('Our team will call you');
    $this->get(route('tickets.show', $this->event))->assertSee('within 20 minutes');
});

test('without card payment an online booking keeps its seats until an admin acts', function () {
    config(['services.mastercard.api_password' => null]);
    $booking = bookOnline($this->event);

    $this->travel(2)->days();
    $this->get(route('tickets.show', $this->event))->assertOk();
    $this->artisan('tickets:check-payments')->assertSuccessful();

    expect($booking->hold_expires_at)->toBeNull()
        ->and($booking->fresh()->isPending())->toBeTrue();
});

test('unpaid seats go back on sale when the time to pay runs out', function () {
    $booking = bookOnline($this->event);

    $this->travel(19)->minutes();
    $this->get(route('tickets.availability', $this->event))->assertJsonFragment(['BACK-1']);
    expect($booking->fresh()->isPending())->toBeTrue();

    $this->travel(2)->minutes();
    $this->get(route('tickets.availability', $this->event))->assertJsonMissing(['BACK-1']);

    expect($booking->fresh())->isCancelled()->toBeTrue()->wasReleasedUnpaid()->toBeTrue()
        ->and($booking->fresh()->notes)->toContain('not paid within 20 minutes');
    Http::assertNothingSent();

    $this->get(bookingUrl($booking))->assertSee('went back on sale')->assertDontSee('by card');
    $this->post(payUrl($booking), notARobot())->assertRedirect(bookingUrl($booking));
    expect(TicketPayment::count())->toBe(0);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.ticket-bookings.show', $booking))->assertSee('Released automatically');

    expect(bookOnline($this->event)->seatCodes())->toBe(['BACK-1', 'BACK-2']);
});

test('a booking with no time left cannot start paying, even before its seats are released', function () {
    $booking = bookOnline($this->event);
    TicketPayment::factory()->for($booking, 'booking')->create(['status' => TicketPayment::STATUS_FAILED]);
    $this->travel(21)->minutes();

    $this->get(bookingUrl($booking))->assertSee('The time to pay has run out')->assertDontSee('Pay Rs.');
    $this->post(payUrl($booking), notARobot())->assertRedirect(bookingUrl($booking));

    expect(TicketPayment::count())->toBe(1);
});

test('starting to pay keeps the seats for the bank\'s whole payment window, then the bank decides', function (array $bankAnswer, int $status, bool $confirmed) {
    $booking = bookOnline($this->event);
    $this->travel(15)->minutes();
    Http::fake([
        '*/session' => Http::response(['result' => 'SUCCESS', 'session' => ['id' => 'SESSION1']], 201),
        // Not paid yet when first asked; the final answer after that.
        '*/order/*' => Http::sequence()->push(unknownOrder(), 400)->whenEmpty(Http::response($bankAnswer, $status)),
    ]);
    $this->post(payUrl($booking), notARobot())->assertOk();

    expect(now()->addMinutes(35)->diffInSeconds($booking->fresh()->hold_expires_at, true))->toBeLessThan(1.0);

    $this->travel(30)->minutes(); // past the first 20 minutes, still inside the bank's window
    $this->get(route('tickets.show', $this->event))->assertOk();
    $this->artisan('tickets:check-payments')->assertSuccessful();
    expect($booking->fresh()->isPending())->toBeTrue();

    $this->travel(10)->minutes();
    $this->get(route('tickets.show', $this->event))->assertOk(); // does not release: a payment was started
    expect($booking->fresh()->isPending())->toBeTrue();

    $this->artisan('tickets:check-payments')->assertSuccessful();
    expect($booking->fresh()->isConfirmed())->toBe($confirmed)
        ->and($booking->fresh()->isCancelled())->toBe(! $confirmed);
})->with([
    'paid at the last minute' => [fn () => gatewayOrder(['amount' => 2000.00, 'totalCapturedAmount' => 2000.00]), 200, true],
    'never paid' => [fn () => unknownOrder(), 400, false],
]);

test('seats are not released while the bank cannot be asked about a started payment', function () {
    $booking = bookOnline($this->event);
    TicketPayment::factory()->for($booking, 'booking')->create();
    Http::fake(['*/order/*' => Http::failedConnection()]);

    $this->travel(1)->hours();
    $this->artisan('tickets:check-payments')->assertSuccessful();

    expect($booking->fresh()->isPending())->toBeTrue();
});

test('bookings entered by an admin never run out of time', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)->post(route('admin.ticket-events.bookings.store', $this->event), [
        'seats' => ['BAL-1'], 'customer_name' => 'Phone Booking', 'status' => TicketBooking::STATUS_PENDING,
    ])->assertSessionHasNoErrors();

    $this->travel(3)->days();
    $this->artisan('tickets:check-payments')->assertSuccessful();

    expect(TicketBooking::where('customer_name', 'Phone Booking')->sole())
        ->hold_expires_at->toBeNull()
        ->isPending()->toBeTrue();
});

/*
 * The e-ticket email.
 */

/** The payer comes back from the bank after paying this booking in full. */
function payInFull(TicketBooking $booking): TicketPayment
{
    $payment = TicketPayment::factory()->for($booking, 'booking')->create();
    Http::fake(["*/order/{$payment->order_id}" => Http::response(gatewayOrder())]);

    return $payment;
}

test('paying by card emails the ticket to the buyer', function () {
    Mail::fake();
    $this->booking->update(['email' => 'kasun@example.com']);
    $payment = payInFull($this->booking);

    $this->followingRedirects()
        ->get(route('tickets.payment.return', $payment->token))
        ->assertOk()
        ->assertSee('We have also emailed your ticket to')
        ->assertSee('kasun@example.com');

    Mail::assertSent(TicketConfirmation::class, fn (TicketConfirmation $mail) => $mail->hasTo('kasun@example.com')
        && $mail->booking->is($this->booking));
    expect($this->booking->fresh()->ticket_emailed_at)->not->toBeNull();
});

test('the ticket is emailed once, however often the bank reports the payment', function () {
    Mail::fake();
    $this->booking->update(['email' => 'kasun@example.com']);
    $payment = payInFull($this->booking);

    foreach (range(1, 2) as $attempt) {
        $this->postJson(route('payments.mastercard.webhook'), ['order' => ['id' => $payment->order_id]], ['X-Notification-Secret' => 'webhook-secret'])->assertOk();
    }
    $this->get(route('tickets.payment.return', $payment->token))->assertRedirect();

    Mail::assertSentCount(1);
});

test('a booking without an email address is confirmed without an email', function () {
    Mail::fake();
    $payment = payInFull($this->booking);

    $this->followingRedirects()->get(route('tickets.payment.return', $payment->token))
        ->assertSee('We received your payment')
        ->assertDontSee('emailed your ticket');

    Mail::assertNothingSent();
    expect($this->booking->fresh()->isConfirmed())->toBeTrue();
});

test('a mail server problem never undoes a card payment', function () {
    Exceptions::fake();
    Mail::shouldReceive('to')->andThrow(new TransportException('Connection to mail.example.test refused'));
    $this->booking->update(['email' => 'kasun@example.com']);
    $payment = payInFull($this->booking);

    $this->followingRedirects()->get(route('tickets.payment.return', $payment->token))
        ->assertOk()
        ->assertSee('We received your payment')
        ->assertDontSee('emailed your ticket');

    Exceptions::assertReported(TransportException::class);
    expect($this->booking->fresh())
        ->isConfirmed()->toBeTrue()
        ->ticket_emailed_at->toBeNull()
        ->and($payment->fresh()->isPaid())->toBeTrue();
});

test('the ticket email shows the event, booking reference, seats, payment and a link to the ticket', function () {
    $this->event->update(['title' => 'ඔළුහැලුවෝ', 'kind' => 'Stage Drama', 'venue' => 'College Auditorium', 'hotlines' => ['071 270 38 28']]);
    $this->booking->update(['email' => 'kasun@example.com']);
    $this->booking->markAsPaid('online', 'ORDER-1');
    TicketPayment::factory()->for($this->booking, 'booking')->create(['status' => TicketPayment::STATUS_PAID, 'receipt' => '635211000123']);

    $mail = new TicketConfirmation($this->booking->fresh());

    $mail->assertHasSubject("Your tickets for Test Show · {$this->booking->reference}");
    $mail->assertSeeInOrderInHtml(['Your tickets are confirmed', 'ඔළුහැලුවෝ', 'Test Show', 'College Auditorium', $this->booking->reference, 'VIP-1', 'VIP-2', 'BAL-5', 'Rs. 5,500']);
    $mail->assertSeeInHtml('card payment');
    $mail->assertSeeInHtml('Card, through Bank of Ceylon');
    $mail->assertSeeInHtml('635211000123');
    $mail->assertSeeInHtml('071 270 38 28');
    $mail->assertSeeInHtml(bookingUrl($this->booking), false);
    $mail->assertSeeInText($this->booking->reference);
    $mail->assertSeeInText('VIP-1, VIP-2');
    $mail->assertSeeInText(bookingUrl($this->booking));
});

test('the pay box asks where to email the ticket and keeps the answer', function () {
    Http::fake(['*/session' => Http::response(['result' => 'SUCCESS', 'session' => ['id' => 'SESSION1']], 201)]);

    $this->get(bookingUrl($this->booking))->assertSee('Email my ticket to');

    $this->post(payUrl($this->booking), [...notARobot(), 'email' => 'not-an-email'])
        ->assertRedirect(bookingUrl($this->booking))
        ->assertSessionHasErrors('email');
    expect(TicketPayment::count())->toBe(0);

    $this->post(payUrl($this->booking), [...notARobot(), 'email' => 'kasun@example.com'])->assertOk()->assertSee('SESSION1');
    expect($this->booking->fresh()->email)->toBe('kasun@example.com');
});

test('an admin can email a paid ticket, also one paid another way', function () {
    Mail::fake();
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $this->booking->update(['email' => 'kasun@example.com']);

    $this->post(route('admin.ticket-bookings.email', $this->booking))->assertSessionHasErrors('status');
    Mail::assertNothingSent();

    $this->booking->markAsPaid('cash', 'R-77');
    $this->get(route('admin.ticket-bookings.show', $this->booking))->assertSee('Not emailed yet')->assertSee('Email the ticket');

    $this->post(route('admin.ticket-bookings.email', $this->booking))->assertSessionHas('status', 'Ticket emailed to kasun@example.com.');

    Mail::assertSent(TicketConfirmation::class, fn (TicketConfirmation $mail) => $mail->hasTo('kasun@example.com'));
    $this->get(route('admin.ticket-bookings.show', $this->booking))->assertSee('Emailed to')->assertSee('Email the ticket again');

    $mail = new TicketConfirmation($this->booking->fresh());
    $mail->assertSeeInHtml('We received your payment');
    $mail->assertDontSeeInHtml('Bank of Ceylon');
    $mail->assertSeeInHtml('Cash');
});

test('a booking is not deleted while its customer may still be paying by card', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake(["*/order/{$payment->order_id}" => Http::response(unknownOrder(), 400)]);

    $this->delete(route('admin.ticket-bookings.destroy', $this->booking))->assertSessionHasErrors('payment');
    expect(TicketBooking::whereKey($this->booking->id)->exists())->toBeTrue();

    $this->travel(31)->minutes();
    $this->delete(route('admin.ticket-bookings.destroy', $this->booking))->assertSessionHasNoErrors();

    expect(TicketBooking::whereKey($this->booking->id)->exists())->toBeFalse()
        ->and(TicketPayment::count())->toBe(0);
});

test('a booking the customer has just paid is only deleted at a second, informed try', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $payment = payInFull($this->booking);

    $this->delete(route('admin.ticket-bookings.destroy', $this->booking))->assertSessionHasErrors('payment');
    expect($this->booking->fresh()->isConfirmed())->toBeTrue();

    $this->get(route('admin.ticket-bookings.show', $this->booking))->assertSee('Deleting it does not refund the money');
    $this->delete(route('admin.ticket-bookings.destroy', $this->booking))->assertSessionHasNoErrors();

    expect(TicketBooking::count())->toBe(0)->and(TicketPayment::whereKey($payment->id)->exists())->toBeFalse();
});

test('a booking is not deleted when the bank cannot be asked about its started payment', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create(['created_at' => now()->subHour()]);
    Http::fake(["*/order/{$payment->order_id}" => Http::response(['error' => ['cause' => 'SERVER_BUSY']], 503)]);

    $this->delete(route('admin.ticket-bookings.destroy', $this->booking))->assertSessionHasErrors('payment');
    expect(TicketBooking::whereKey($this->booking->id)->exists())->toBeTrue();
});

test('clearing unpaid bookings skips one whose customer may still be paying by card', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $payment = TicketPayment::factory()->for($this->booking, 'booking')->create();
    Http::fake(["*/order/{$payment->order_id}" => Http::response(unknownOrder(), 400)]);
    $unpaid = (new TicketBooker($this->event))->book(['BACK-1'], ['customer_name' => 'Phone', 'status' => 'pending', 'source' => 'admin']);

    $this->delete(route('admin.ticket-events.bookings.clear', $this->event), ['scope' => 'pending', 'confirm' => 'DELETE'])
        ->assertSessionHas('status', 'Deleted 1 booking — 1 seat is back on sale.')
        ->assertSessionHasErrors(['clear' => "Not deleted, because a card payment for it is going through or was just made: {$this->booking->reference}. Open it to check, or try again later."]);

    expect(TicketBooking::whereKey($unpaid->id)->exists())->toBeFalse()
        ->and(TicketBooking::whereKey($this->booking->id)->exists())->toBeTrue()
        ->and(TicketPayment::count())->toBe(1);
});
