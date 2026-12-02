<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TicketClass;
use App\Models\TicketEvent;
use App\Models\TicketSection;
use App\Support\SeatLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin seat map editor: ticket classes (prices), seat sections, and per-seat changes
 * (not for sale / no seat). Nothing here may remove or block a seat that is booked.
 */
class TicketSeatMapController extends Controller
{
    public function edit(TicketEvent $event): View
    {
        return view('admin.ticket-events.seat-map', [
            'event'      => $event->load('classes', 'sections.ticketClass'),
            'heldCodes'  => $event->heldSeats()->pluck('seat_code')->all(),
            'taken'      => $event->heldSeats()->pluck('seat_code')->flip()->map(fn () => true)->all(),
            'heldCount'  => $event->heldSeats()->count(),
        ]);
    }

    /* ------------------------------------------------------------ classes */

    public function storeClass(Request $request, TicketEvent $event): RedirectResponse
    {
        $event->classes()->create($this->validatedClass($request));

        return $this->back($event, 'Ticket class added.');
    }

    public function updateClass(Request $request, TicketEvent $event, TicketClass $class): RedirectResponse
    {
        $class->update($this->validatedClass($request));

        return $this->back($event, "“{$class->name}” saved. New prices apply to new bookings only.");
    }

    public function destroyClass(TicketEvent $event, TicketClass $class): RedirectResponse
    {
        if ($class->sections()->exists()) {
            return $this->back($event, null, ['class' => "“{$class->name}” is used by seat sections. Move or delete those sections first."]);
        }

        if ($event->heldSeats()->where('ticket_class_id', $class->id)->exists()) {
            return $this->back($event, null, ['class' => "“{$class->name}” has booked seats, so it can't be deleted."]);
        }

        $class->delete();

        return $this->back($event, 'Ticket class deleted.');
    }

    /* ----------------------------------------------------------- sections */

    public function storeSection(Request $request, TicketEvent $event): RedirectResponse
    {
        $data = $this->validatedSection($request, $event);

        $this->ensureBookedSeatsSurvive($event, $event->sections->push(new TicketSection($data)));

        $event->sections()->create($data);

        return $this->back($event, "Section “{$data['name']}” added.");
    }

    public function updateSection(Request $request, TicketEvent $event, TicketSection $section): RedirectResponse
    {
        $data = $this->validatedSection($request, $event, $section);

        $this->ensureBookedSeatsSurvive($event, $event->sections->map(
            fn (TicketSection $s) => $s->is($section) ? (clone $s)->fill($data) : $s,
        ));

        $section->update($data);

        return $this->back($event, "Section “{$section->name}” saved.");
    }

    public function destroySection(TicketEvent $event, TicketSection $section): RedirectResponse
    {
        $this->ensureBookedSeatsSurvive($event, $event->sections->reject(fn (TicketSection $s) => $s->is($section)));

        $section->delete();

        return $this->back($event, "Section “{$section->name}” deleted.");
    }

    /* ---------------------------------------------- per-seat changes (map) */

    public function updateSeats(Request $request, TicketEvent $event): RedirectResponse
    {
        $request->validate([
            'blocked_seats' => ['nullable', 'json'],
            'hidden_seats'  => ['nullable', 'json'],
        ]);

        $existing = array_flip($event->seatLayout()->allSeats()->keys()->all());
        $clean = fn (string $field) => array_values(array_unique(array_filter(
            (array) json_decode((string) $request->input($field, '[]'), true),
            fn ($code) => is_string($code) && isset($existing[$code]),
        )));

        $blocked = $clean('blocked_seats');
        $hidden = array_values(array_diff($clean('hidden_seats'), $blocked));
        $booked = array_values(array_intersect($event->heldSeats()->pluck('seat_code')->all(), [...$blocked, ...$hidden]));

        if ($booked !== []) {
            return $this->back($event, null, ['seats' => 'These seats are booked, so they must stay on sale: '.implode(', ', $booked).'. Release or cancel their bookings first.']);
        }

        $event->update(['blocked_seats' => $blocked, 'hidden_seats' => $hidden]);

        return $this->back($event, 'Seat changes saved: '.count($blocked).' not for sale, '.count($hidden).' removed.');
    }

    /* ------------------------------------------------------------ helpers */

    /**
     * @return array<string, mixed>
     */
    protected function validatedClass(Request $request): array
    {
        return $request->validateWithBag('class', [
            'name'    => ['required', 'string', 'max:80'],
            'name_si' => ['nullable', 'string', 'max:80'],
            'price'   => ['required', 'integer', 'min:0', 'max:10000000'],
            'tone'    => ['required', Rule::in(array_keys(config('tickets.tones')))],
            'sort'    => ['nullable', 'integer', 'min:0', 'max:999'],
        ]) + ['sort' => 0];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedSection(Request $request, TicketEvent $event, ?TicketSection $section = null): array
    {
        $request->merge(['prefix' => strtoupper(trim((string) $request->input('prefix')))]);

        $data = $request->validateWithBag('section', [
            'name'            => ['required', 'string', 'max:80'],
            'name_si'         => ['nullable', 'string', 'max:80'],
            'ticket_class_id' => ['required', Rule::exists('ticket_classes', 'id')->where('ticket_event_id', $event->id)],
            'prefix'          => [
                'required', 'regex:/^[A-Z0-9]{1,8}$/',
                Rule::unique('ticket_sections', 'prefix')->where('ticket_event_id', $event->id)->ignore($section),
            ],
            'rows'       => ['required', 'integer', 'min:1', 'max:80'],
            'blocks'     => ['required', 'string', 'max:60', 'regex:/^\s*\d+(\s*,\s*\d+)*\s*$/'],
            'numbering'  => ['required', Rule::in(array_keys(SeatLayout::NUMBERING))],
            'row_labels' => ['required', Rule::in(array_keys(SeatLayout::ROW_LABELS))],
            'first_row'  => ['required', 'integer', 'min:1', 'max:200'],
            'sort'       => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'prefix.regex' => 'The seat code prefix must be 1–8 letters or numbers, e.g. VIP.',
            'blocks.regex' => 'Write the seats in each block separated by commas, e.g. 16, 16.',
        ], [
            'ticket_class_id' => 'ticket class',
            'prefix'          => 'seat code prefix',
        ]);

        $data['blocks'] = array_map('intval', preg_split('/\s*,\s*/', trim($data['blocks'])));

        if (min($data['blocks']) < 1 || count($data['blocks']) > 8 || array_sum($data['blocks']) > 120) {
            throw ValidationException::withMessages(['blocks' => 'Use 1–8 blocks, each with at least 1 seat and at most 120 seats per row in total.'])
                ->errorBag('section');
        }

        $data['sort'] ??= 0;

        return $data;
    }

    /**
     * Refuse a change to the sections when a booked seat would no longer exist.
     *
     * @param  Collection<int, TicketSection>  $sections
     */
    protected function ensureBookedSeatsSurvive(TicketEvent $event, Collection $sections): void
    {
        $sections->loadMissing('ticketClass');
        $layout = new SeatLayout($sections->sortBy([['sort', 'asc'], ['id', 'asc']])->values(), $event->blocked_seats ?? [], $event->hidden_seats ?? []);

        if ($duplicates = $layout->duplicateCodes()) {
            throw ValidationException::withMessages(['prefix' => 'Two sections would share seat codes ('.implode(', ', array_slice($duplicates, 0, 5)).'…). Use a different prefix.'])
                ->errorBag('section');
        }

        $missing = array_values(array_diff($event->heldSeats()->pluck('seat_code')->all(), $layout->existingCodes()));

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'rows' => 'This change would remove booked seats: '.implode(', ', array_slice($missing, 0, 12)).(count($missing) > 12 ? ' and '.(count($missing) - 12).' more' : '')
                    .'. Release or cancel those bookings first.',
            ])->errorBag('section');
        }
    }

    /**
     * @param  array<string, string>  $errors
     */
    protected function back(TicketEvent $event, ?string $status, array $errors = []): RedirectResponse
    {
        $redirect = redirect()->route('admin.ticket-events.seat-map', $event);

        return $errors ? $redirect->withErrors($errors)->withInput() : $redirect->with('status', $status);
    }
}
