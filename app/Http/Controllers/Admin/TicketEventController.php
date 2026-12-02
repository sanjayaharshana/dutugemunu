<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TicketBooking;
use App\Models\TicketBookingSeat;
use App\Models\TicketEvent;
use App\Support\HandlesUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketEventController extends Controller
{
    use HandlesUploads;

    public function index(): View
    {
        $events = TicketEvent::with('classes')->orderByDesc('starts_at')->get();

        $held = TicketBookingSeat::query()
            ->join('ticket_bookings', 'ticket_bookings.id', '=', 'ticket_booking_seats.ticket_booking_id')
            ->selectRaw('ticket_booking_seats.ticket_event_id, ticket_bookings.status, count(*) as seats')
            ->groupBy('ticket_booking_seats.ticket_event_id', 'ticket_bookings.status')
            ->get()
            ->groupBy('ticket_event_id');

        $collected = TicketBooking::where('status', TicketBooking::STATUS_CONFIRMED)
            ->where(fn ($q) => $q->whereNull('payment_method')->orWhere('payment_method', '!=', 'complimentary'))
            ->selectRaw('ticket_event_id, sum(total_amount) as total')
            ->groupBy('ticket_event_id')
            ->pluck('total', 'ticket_event_id');

        $stats = $events->mapWithKeys(fn (TicketEvent $event) => [$event->id => [
            'capacity'  => $event->seats()->count(),
            'sold'      => (int) ($held->get($event->id)?->firstWhere('status', TicketBooking::STATUS_CONFIRMED)?->seats ?? 0),
            'reserved'  => (int) ($held->get($event->id)?->firstWhere('status', TicketBooking::STATUS_PENDING)?->seats ?? 0),
            'collected' => (int) ($collected[$event->id] ?? 0),
        ]]);

        return view('admin.ticket-events.index', ['events' => $events, 'stats' => $stats]);
    }

    public function create(): View
    {
        return view('admin.ticket-events.form', [
            'event' => new TicketEvent([
                'starts_at'             => now(TicketEvent::timezone())->addWeeks(2)->setTime(18, 30)->utc(),
                'booking_open'          => true,
                'max_seats_per_booking' => 10,
                'reference_prefix'      => 'TK',
            ]),
            'copyFrom' => TicketEvent::has('sections')->orderByDesc('starts_at')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $event = DB::transaction(function () use ($request, $data) {
            $event = TicketEvent::create($data);

            if ($source = TicketEvent::find($request->integer('copy_layout_from'))) {
                $this->copySeatMap($source, $event);
            }

            return $event;
        });

        return redirect()->route('admin.ticket-events.seat-map', $event)
            ->with('status', $event->sections()->exists()
                ? 'Event created with the seat map copied from another event. Check the prices and seats below.'
                : 'Event created. Now add ticket classes (prices) and seat sections to build the seat map.');
    }

    /** The event's dashboard: seats and money per ticket class, and its bookings. */
    public function show(Request $request, TicketEvent $event): View
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q'));

        $bookings = $event->bookings()
            ->when(array_key_exists((string) $status, TicketBooking::STATUSES), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('admin.ticket-events.show', [
            'event'        => $event->load('classes'),
            'bookings'     => $bookings,
            'status'       => $status,
            'search'       => $search,
            'classStats'   => $this->classStats($event),
            'statusCounts' => $event->bookings()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function edit(TicketEvent $event): View
    {
        return view('admin.ticket-events.form', ['event' => $event, 'copyFrom' => collect()]);
    }

    public function update(Request $request, TicketEvent $event): RedirectResponse
    {
        $event->update($this->validated($request, $event));

        return redirect()->route('admin.ticket-events.edit', $event)->with('status', 'Event details saved.');
    }

    public function destroy(TicketEvent $event): RedirectResponse
    {
        $title = $event->subtitle ?: $event->title;

        $this->deleteImage($event->poster);
        $event->delete();

        return redirect()->route('admin.ticket-events.index')->with('status', "“{$title}” and all its bookings were deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?TicketEvent $event = null): array
    {
        $request->merge([
            'slug'             => Str::slug((string) $request->input('slug')),
            'reference_prefix' => strtoupper((string) $request->input('reference_prefix')),
        ]);

        $data = $request->validate([
            'title'                 => ['required', 'string', 'max:160'],
            'subtitle'              => ['nullable', 'string', 'max:160'],
            'slug'                  => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', Rule::notIn(['booking']), Rule::unique('ticket_events', 'slug')->ignore($event)],
            'kind'                  => ['nullable', 'string', 'max:120'],
            'tagline'               => ['nullable', 'string', 'max:200'],
            'description'           => ['nullable', 'string', 'max:2000'],
            'starts_at'             => ['required', 'date'],
            'date_label'            => ['nullable', 'string', 'max:120'],
            'venue'                 => ['required', 'string', 'max:200'],
            'venue_note'            => ['nullable', 'string', 'max:200'],
            'hotlines'              => ['nullable', 'string', 'max:300'],
            'poster'                => ['nullable', 'image', 'max:5120'],
            'remove_poster'         => ['nullable', 'boolean'],
            'max_seats_per_booking' => ['required', 'integer', 'min:1', 'max:100'],
            'reference_prefix'      => ['required', 'regex:/^[A-Z]{1,4}$/'],
            'copy_layout_from'      => ['nullable', 'integer', 'exists:ticket_events,id'],
        ], [
            'slug.regex'             => 'The web address may only use lowercase letters, numbers and dashes.',
            'reference_prefix.regex' => 'The booking reference prefix must be 1–4 letters, e.g. OH.',
        ], [
            'slug'             => 'web address',
            'starts_at'        => 'date and time',
            'reference_prefix' => 'booking reference prefix',
        ]);

        $data['starts_at'] = Carbon::parse($data['starts_at'], TicketEvent::timezone())->utc();
        $data['hotlines'] = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', (string) ($data['hotlines'] ?? '')))));
        $data['is_published'] = $request->boolean('is_published');
        $data['booking_open'] = $request->boolean('booking_open');
        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('poster')) {
            $this->deleteImage($event?->poster);
            $data['poster'] = $this->storeImage($request->file('poster'), 'ticket-events');
        } elseif ($request->boolean('remove_poster')) {
            $this->deleteImage($event?->poster);
            $data['poster'] = null;
        } else {
            unset($data['poster']);
        }

        unset($data['remove_poster'], $data['copy_layout_from']);

        return $data;
    }

    /** Copy ticket classes, sections and seat changes from another event. */
    protected function copySeatMap(TicketEvent $from, TicketEvent $to): void
    {
        $classIds = [];

        foreach ($from->classes as $class) {
            $classIds[$class->id] = $to->classes()->create($class->only(['name', 'name_si', 'price', 'tone', 'sort']))->id;
        }

        foreach ($from->sections as $section) {
            $to->sections()->create([
                ...$section->only(['name', 'name_si', 'prefix', 'rows', 'blocks', 'numbering', 'row_labels', 'first_row', 'sort']),
                'ticket_class_id' => $classIds[$section->ticket_class_id],
            ]);
        }

        $to->update([
            'blocked_seats' => $from->blocked_seats,
            'hidden_seats'  => $from->hidden_seats,
        ]);
    }

    /**
     * Seats and money per ticket class.
     *
     * @return list<array{label: string, price: int, capacity: int, sold: int, reserved: int, available: int, collected: int, outstanding: int}>
     */
    protected function classStats(TicketEvent $event): array
    {
        $capacity = $event->capacityByClass();

        $held = $event->heldSeats()
            ->join('ticket_bookings', 'ticket_bookings.id', '=', 'ticket_booking_seats.ticket_booking_id')
            ->selectRaw('ticket_booking_seats.ticket_class_id, ticket_bookings.status, ticket_bookings.payment_method, count(*) as seats, sum(ticket_booking_seats.price) as amount')
            ->groupBy('ticket_booking_seats.ticket_class_id', 'ticket_bookings.status', 'ticket_bookings.payment_method')
            ->get();

        return $event->classes->map(function ($class) use ($capacity, $held) {
            $rows = $held->where('ticket_class_id', $class->id);
            $sold = $rows->where('status', TicketBooking::STATUS_CONFIRMED);
            $reserved = $rows->where('status', TicketBooking::STATUS_PENDING);
            $total = $capacity[$class->id] ?? 0;

            return [
                'label'       => $class->name,
                'tone'        => $class->tone,
                'price'       => $class->price,
                'capacity'    => $total,
                'sold'        => (int) $sold->sum('seats'),
                'reserved'    => (int) $reserved->sum('seats'),
                'available'   => max(0, $total - (int) $rows->sum('seats')),
                'collected'   => (int) $sold->where('payment_method', '!=', 'complimentary')->sum('amount'),
                'outstanding' => (int) $reserved->sum('amount'),
            ];
        })->all();
    }
}
