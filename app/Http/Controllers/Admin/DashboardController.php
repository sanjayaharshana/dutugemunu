<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommitteeMember;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\FundTransaction;
use App\Models\MediaItem;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\TicketBooking;
use App\Models\TicketEvent;
use App\Models\TicketPayment;
use App\Support\Money;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $event = TicketEvent::published()->upcoming()->first();

        return view('admin.dashboard', [
            'show' => $event ? $this->showStats($event) : null,
            'todo' => $this->todo($event),
            'counts' => [
                'registered' => Member::count(),
                'office_bearers' => CommitteeMember::officeBearers()->count(),
                'members' => CommitteeMember::members()->count(),
                'news' => NewsArticle::count(),
                'events' => Event::count(),
                'gallery' => MediaItem::where('collection', 'gallery')->count(),
                'hero' => MediaItem::where('collection', 'hero')->count(),
            ],
            'fundBalance' => Money::abbreviate(FundTransaction::totalBalance()),
            'fundBalanceExact' => Money::format(FundTransaction::totalBalance()),
            'recentBookings' => TicketBooking::latest()->latest('id')->take(5)->get(),
            'recentNews' => NewsArticle::newest()->take(5)->get(),
        ]);
    }

    /**
     * Seats and money of the next ticketed event.
     *
     * @return array{event: TicketEvent, countdown: string, capacity: int, sold: int, reserved: int, collected: int}
     */
    protected function showStats(TicketEvent $event): array
    {
        $held = $event->heldSeats()
            ->join('ticket_bookings', 'ticket_bookings.id', '=', 'ticket_booking_seats.ticket_booking_id')
            ->selectRaw('ticket_bookings.status, count(*) as seats')
            ->groupBy('ticket_bookings.status')
            ->pluck('seats', 'status');

        $days = (int) now(TicketEvent::timezone())->startOfDay()->diffInDays($event->localStartsAt()->startOfDay());

        return [
            'event' => $event,
            'countdown' => match (true) {
                $event->hasStarted() => 'Started',
                $days === 0 => 'Today',
                $days === 1 => 'Tomorrow',
                default => "{$days} days to go",
            },
            'capacity' => $event->seats()->count(),
            'sold' => (int) ($held[TicketBooking::STATUS_CONFIRMED] ?? 0),
            'reserved' => (int) ($held[TicketBooking::STATUS_PENDING] ?? 0),
            'collected' => (int) $event->bookings()
                ->where('status', TicketBooking::STATUS_CONFIRMED)
                ->where(fn ($q) => $q->whereNull('payment_method')->orWhere('payment_method', '!=', 'complimentary'))
                ->sum('total_amount'),
        ];
    }

    /**
     * Things waiting for someone to act, most urgent first.
     *
     * @return list<array{label: string, count: int, icon: string, url: string, urgent: bool}>
     */
    protected function todo(?TicketEvent $event): array
    {
        $unapplied = TicketPayment::unapplied()->with('booking')->oldest('id')->get();

        return [
            [
                'label' => 'Card payments to check or refund',
                'count' => $unapplied->count(),
                'icon' => 'card',
                'url' => $unapplied->isEmpty() ? route('admin.ticket-events.index') : route('admin.ticket-bookings.show', $unapplied->first()->booking),
                'urgent' => true,
            ],
            [
                'label' => 'Bookings waiting for payment',
                'count' => $event ? $event->bookings()->where('status', TicketBooking::STATUS_PENDING)->count() : 0,
                'icon' => 'ticket',
                'url' => $event ? route('admin.ticket-events.show', [$event, 'status' => TicketBooking::STATUS_PENDING]) : route('admin.ticket-events.index'),
                'urgent' => false,
            ],
            [
                'label' => 'Unread messages',
                'count' => ContactMessage::whereNull('read_at')->count(),
                'icon' => 'mail',
                'url' => route('admin.messages.index'),
                'urgent' => false,
            ],
        ];
    }
}
