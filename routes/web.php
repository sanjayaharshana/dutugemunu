<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\Member;
use App\Http\Controllers\MemberJoinController;
use App\Http\Controllers\OlympiadRegistrationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\TicketBookingController;
use App\Http\Controllers\TicketPaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
*/
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/committee', [PageController::class, 'committee'])->name('committee');
Route::get('/funds', [PageController::class, 'funds'])->name('funds');
Route::get('/news', [PageController::class, 'news'])->name('news');
Route::get('/news/{slug}', [PageController::class, 'newsShow'])->name('news.show');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [ContactMessageController::class, 'store'])->name('contact.store');
Route::get('/downloads', [PageController::class, 'downloads'])->name('downloads');
Route::get('/new-student-intake', [PageController::class, 'studentIntake'])->name('student-intake');
Route::get('/privacy-policy', [PageController::class, 'privacyPolicy'])->name('privacy-policy');
Route::get('/refund-policy', [PageController::class, 'refundPolicy'])->name('refund-policy');

Route::get('/join', [MemberJoinController::class, 'create'])->name('join');
Route::post('/join', [MemberJoinController::class, 'store'])->name('join.store');

Route::get('/olympiad-registration', [OlympiadRegistrationController::class, 'create'])->name('olympiad.create');
Route::post('/olympiad-registration', [OlympiadRegistrationController::class, 'store'])->name('olympiad.store');

// Ticketed events: seat booking
Route::get('/tickets', [TicketBookingController::class, 'index'])->name('tickets');
Route::get('/tickets/booking/{booking:reference}', [TicketBookingController::class, 'booking'])->middleware('signed')->name('tickets.booking');
Route::post('/tickets/booking/{booking:reference}/pay', [TicketPaymentController::class, 'store'])->middleware(['signed', 'throttle:10,1'])->name('tickets.pay');
Route::get('/tickets/payment/{payment:token}/return', [TicketPaymentController::class, 'complete'])->name('tickets.payment.return');
Route::post('/payments/mastercard/webhook', [TicketPaymentController::class, 'webhook'])->name('payments.mastercard.webhook');
Route::get('/tickets/{event:slug}', [TicketBookingController::class, 'show'])->name('tickets.show');
Route::post('/tickets/{event:slug}', [TicketBookingController::class, 'store'])->middleware('throttle:10,1')->name('tickets.store');
Route::get('/tickets/{event:slug}/availability', [TicketBookingController::class, 'availability'])->name('tickets.availability');

/*
|--------------------------------------------------------------------------
| Member area
|--------------------------------------------------------------------------
*/
Route::prefix('member')->name('member.')->group(function () {
    Route::get('login', [Member\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Member\AuthController::class, 'login'])->name('login.attempt');
    Route::post('logout', [Member\AuthController::class, 'logout'])->name('logout');

    Route::middleware('auth:member')->group(function () {
        Route::get('/', [Member\DashboardController::class, 'index'])->name('dashboard');
        Route::get('profile', [Member\DashboardController::class, 'editProfile'])->name('profile.edit');
        Route::put('profile', [Member\DashboardController::class, 'updateProfile'])->name('profile.update');
    });
});

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->name('login.attempt');
    Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::post('committee/reorder', [Admin\CommitteeController::class, 'reorder'])->name('committee.reorder');
        Route::resource('committee', Admin\CommitteeController::class)->except('show');
        Route::resource('news', Admin\NewsController::class)->except('show');
        Route::resource('events', Admin\EventController::class)->except('show');
        Route::resource('funds', Admin\FundTransactionController::class)->except('show');

        Route::get('media', [Admin\MediaController::class, 'index'])->name('media.index');
        Route::post('media', [Admin\MediaController::class, 'store'])->name('media.store');
        Route::put('media/{medium}', [Admin\MediaController::class, 'update'])->name('media.update');
        Route::delete('media/{medium}', [Admin\MediaController::class, 'destroy'])->name('media.destroy');

        Route::get('members', [Admin\MemberController::class, 'index'])->name('members.index');
        Route::get('members/{member}', [Admin\MemberController::class, 'show'])->name('members.show');
        Route::delete('members/{member}', [Admin\MemberController::class, 'destroy'])->name('members.destroy');

        Route::get('olympiad-registrations', [Admin\OlympiadRegistrationController::class, 'index'])->name('olympiad.index');
        Route::delete('olympiad-registrations/{olympiadRegistration}', [Admin\OlympiadRegistrationController::class, 'destroy'])->name('olympiad.destroy');

        // Ticketed events: details, seat map editor, seat chart and bookings
        Route::resource('ticket-events', Admin\TicketEventController::class)->parameters(['ticket-events' => 'event']);
        Route::prefix('ticket-events/{event}')->name('ticket-events.')->scopeBindings()->group(function () {
            Route::get('seat-map', [Admin\TicketSeatMapController::class, 'edit'])->name('seat-map');
            Route::put('seat-map/seats', [Admin\TicketSeatMapController::class, 'updateSeats'])->name('seat-map.seats');
            Route::post('classes', [Admin\TicketSeatMapController::class, 'storeClass'])->name('classes.store');
            Route::put('classes/{class}', [Admin\TicketSeatMapController::class, 'updateClass'])->name('classes.update');
            Route::delete('classes/{class}', [Admin\TicketSeatMapController::class, 'destroyClass'])->name('classes.destroy');
            Route::post('sections', [Admin\TicketSeatMapController::class, 'storeSection'])->name('sections.store');
            Route::put('sections/{section}', [Admin\TicketSeatMapController::class, 'updateSection'])->name('sections.update');
            Route::delete('sections/{section}', [Admin\TicketSeatMapController::class, 'destroySection'])->name('sections.destroy');
            Route::get('bookings/create', [Admin\TicketBookingController::class, 'create'])->name('bookings.create');
            Route::post('bookings', [Admin\TicketBookingController::class, 'store'])->name('bookings.store');
            Route::delete('bookings', [Admin\TicketBookingController::class, 'clear'])->name('bookings.clear');
        });
        Route::prefix('ticket-bookings/{booking}')->name('ticket-bookings.')->group(function () {
            Route::get('/', [Admin\TicketBookingController::class, 'show'])->name('show');
            Route::put('/', [Admin\TicketBookingController::class, 'update'])->name('update');
            Route::delete('/', [Admin\TicketBookingController::class, 'destroy'])->name('destroy');
            Route::post('confirm', [Admin\TicketBookingController::class, 'confirm'])->name('confirm');
            Route::post('release', [Admin\TicketBookingController::class, 'release'])->name('release');
            Route::post('cancel', [Admin\TicketBookingController::class, 'cancel'])->name('cancel');
            Route::post('email', [Admin\TicketBookingController::class, 'emailTicket'])->name('email');
            Route::post('payments/{payment}/check', [Admin\TicketBookingController::class, 'checkPayment'])->scopeBindings()->name('payments.check');
        });

        Route::resource('student-intake', Admin\StudentIntakeController::class)
            ->except('show')
            ->parameters(['student-intake' => 'result']);

        Route::get('messages', [Admin\ContactMessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [Admin\ContactMessageController::class, 'show'])->name('messages.show');
        Route::delete('messages/{message}', [Admin\ContactMessageController::class, 'destroy'])->name('messages.destroy');

        Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
    });
});
