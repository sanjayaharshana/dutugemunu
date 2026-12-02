<?php

namespace App\Support;

use App\Models\TicketEvent;
use App\Models\TicketSection;
use Illuminate\Support\Collection;

/**
 * Builds an event's seat map from its sections.
 *
 * Every seat gets a code that never changes as long as its section's prefix,
 * rows, blocks and numbering stay the same: "{prefix}-{number}" (e.g. "VIP-12"),
 * or "{prefix}-{row}-{number}" (e.g. "STALL-C-7") when numbering restarts on each row.
 *
 * A seat is in one of three states: available (for sale), blocked (shown but not
 * for sale) or hidden (no seat there — the space is left empty to shape the hall).
 *
 * @phpstan-type Seat array{code: string, row: string, number: int, class_id: int, price: int, section: string, state: string}
 */
class SeatLayout
{
    public const NUMBERING = [
        'serpentine' => 'Back and forth — row 1 left→right, row 2 right→left… (like a printed seat map)',
        'continuous' => 'Left to right on every row, carrying on from the row before',
        'per_row'    => 'Restart at 1 on each row (codes include the row, e.g. A-5)',
    ];

    public const ROW_LABELS = [
        'numbers' => '01, 02, 03…',
        'letters' => 'A, B, C… (skips I and O)',
    ];

    protected const LETTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    /** @var list<array<string, mixed>>|null */
    protected ?array $drawn = null;

    /**
     * @param  Collection<int, TicketSection>  $sections  in drawing order
     * @param  list<string>  $blocked
     * @param  list<string>  $hidden
     */
    public function __construct(
        protected Collection $sections,
        protected array $blocked = [],
        protected array $hidden = [],
    ) {}

    public static function forEvent(TicketEvent $event): self
    {
        return new self($event->sections()->with('ticketClass')->get(), $event->blocked_seats ?? [], $event->hidden_seats ?? []);
    }

    /**
     * The map ready for drawing: sections → rows → blocks → seats, left to right as seen from the audience.
     *
     * @return list<array{id: int|null, name: string, name_si: string|null, class_id: int, rows: list<array{label: string, blocks: list<list<Seat>>}>}>
     */
    public function sections(): array
    {
        if ($this->drawn !== null) {
            return $this->drawn;
        }

        $blocked = array_flip($this->blocked);
        $hidden = array_flip($this->hidden);
        $sections = [];

        foreach ($this->sections as $section) {
            $blocks = array_values(array_map('intval', $section->blocks ?? []));
            $perRow = array_sum($blocks);
            $price = (int) ($section->ticketClass?->price ?? 0);
            $rows = [];

            for ($r = 0; $r < $section->rows; $r++) {
                $label = self::rowLabel($section->first_row + $r, $section->row_labels);
                $position = 0;
                $drawnBlocks = [];

                foreach ($blocks as $size) {
                    $block = [];

                    for ($i = 0; $i < $size; $i++) {
                        $position++;
                        [$number, $code] = $this->numberSeat($section, $r, $position, $perRow, $label);

                        $block[] = [
                            'code'     => $code,
                            'row'      => $label,
                            'number'   => $number,
                            'class_id' => (int) $section->ticket_class_id,
                            'price'    => $price,
                            'section'  => $section->name,
                            'state'    => isset($hidden[$code]) ? 'hidden' : (isset($blocked[$code]) ? 'blocked' : 'available'),
                        ];
                    }

                    $drawnBlocks[] = $block;
                }

                $rows[] = ['label' => $label, 'blocks' => $drawnBlocks];
            }

            $sections[] = [
                'id'       => $section->id,
                'name'     => $section->name,
                'name_si'  => $section->name_si,
                'class_id' => (int) $section->ticket_class_id,
                'rows'     => $rows,
            ];
        }

        return $this->drawn = $sections;
    }

    /**
     * Seats that can be sold, keyed by code, section by section in seat-number order.
     *
     * @return Collection<string, Seat>
     */
    public function seats(): Collection
    {
        return $this->allSeats()->where('state', 'available');
    }

    /**
     * Every seat position on the map, whatever its state.
     *
     * @return Collection<string, Seat>
     */
    public function allSeats(): Collection
    {
        $seats = [];

        foreach ($this->sections() as $section) {
            $ordered = [];

            foreach ($section['rows'] as $rowIndex => $row) {
                foreach ($row['blocks'] as $block) {
                    foreach ($block as $seat) {
                        $ordered[$seat['number'] + $rowIndex * 100000] = $seat;
                    }
                }
            }

            ksort($ordered);

            foreach ($ordered as $seat) {
                $seats[$seat['code']] = $seat;
            }
        }

        return collect($seats);
    }

    /**
     * Seat codes that exist on the map (available or blocked — not hidden).
     *
     * @return list<string>
     */
    public function existingCodes(): array
    {
        return $this->allSeats()->where('state', '!=', 'hidden')->keys()->all();
    }

    /**
     * Seat codes that appear in more than one place (two sections sharing a prefix).
     *
     * @return list<string>
     */
    public function duplicateCodes(): array
    {
        $codes = [];

        foreach ($this->sections() as $section) {
            foreach ($section['rows'] as $row) {
                foreach ($row['blocks'] as $block) {
                    foreach ($block as $seat) {
                        $codes[] = $seat['code'];
                    }
                }
            }
        }

        return array_values(array_unique(array_diff_assoc($codes, array_unique($codes))));
    }

    /** "01", "02"… or "A", "B"… "Z", "AA", "AB"… (I and O are skipped to avoid confusion with 1 and 0). */
    public static function rowLabel(int $number, string $style): string
    {
        if ($style !== 'letters') {
            return str_pad((string) $number, 2, '0', STR_PAD_LEFT);
        }

        $count = strlen(self::LETTERS);
        $index = $number - 1;

        return $index < $count
            ? self::LETTERS[$index]
            : self::LETTERS[intdiv($index, $count) - 1].self::LETTERS[$index % $count];
    }

    /**
     * @return array{0: int, 1: string} seat number and code
     */
    protected function numberSeat(TicketSection $section, int $rowIndex, int $position, int $perRow, string $label): array
    {
        return match ($section->numbering) {
            'per_row'    => [$position, "{$section->prefix}-{$label}-{$position}"],
            'continuous' => [$n = $rowIndex * $perRow + $position, "{$section->prefix}-{$n}"],
            default      => [$n = $rowIndex * $perRow + ($rowIndex % 2 === 0 ? $position : $perRow - $position + 1), "{$section->prefix}-{$n}"],
        };
    }
}
