<?php

namespace Database\Seeders;

use App\Models\TicketBooking;
use App\Models\TicketEvent;
use App\Support\TicketBooker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Creates the "ඔළුහැලුවෝ" (Olu Haluwo) stage drama as a ticketed event, with the
 * auditorium seat map from the printed plan and the seats already marked "Reserved"
 * on it (2 Dec 2026), so the website can never sell those seats again.
 *
 * Run once on each server:  php artisan db:seed --class=OluHaluwoSeeder --force
 * Running it again does nothing once the event exists.
 *
 * Everything it creates can be changed afterwards in Admin → Ticketed Events.
 */
class OluHaluwoSeeder extends Seeder
{
    public const SLUG = 'olu-haluwo';

    public const RESERVED_BOOKING_NAME = 'Reserved before online booking';

    /**
     * Seats marked "Reserved" on the printed seat map, as inclusive [from, to] ranges per section.
     *
     * @var array<string, list<array{0: int, 1: int}>>
     */
    protected const RESERVED = [
        'VIP'  => [[1, 128], [175, 192], [211, 216], [231, 250]],
        'BACK' => [[1, 128], [140, 144]],
        'BAL'  => [[1, 32]],
    ];

    public function run(): void
    {
        if (TicketEvent::where('slug', self::SLUG)->exists()) {
            $this->command?->info('The Olu Haluwo event already exists — nothing to do.');

            return;
        }

        // All or nothing: a half-created event would make the next run skip the reserved seats.
        [$event, $reserved] = DB::transaction(function () {
            $event = TicketEvent::create([
                'slug'                  => self::SLUG,
                'title'                 => 'ඔළුහැලුවෝ',
                'subtitle'              => 'Olu Haluwo',
                'kind'                  => 'වේදිකා නාට්‍යය · Stage Drama',
                'tagline'               => 'VIP ටිකට්වලින් 70%කට වඩා දැනටමත් විකිණිලා අවසන්!',
                'description'           => 'යාලුවොත් එක්ක ඉදිරි පෙළේ ඉඳන් නාට්‍යය රසවිඳින්න, ඔබේ ආසන අදම වෙන්කරගන්න!',
                'starts_at'             => Carbon::parse('2026-12-27 18:30', TicketEvent::timezone())->utc(),
                'date_label'            => 'දෙසැම්බර් 27 · සවස 6.30',
                'venue'                 => 'බුත්තල දුටුගැමුණු විද්‍යාලීය ශ්‍රවණාගාරය',
                'venue_note'            => 'Dutugemunu College Auditorium, Buttala',
                'poster'                => 'images/olu-haluwo-poster.jpg',
                'hotlines'              => ['071 270 38 28', '070 618 81 88'],
                'is_published'          => true,
                'booking_open'          => true,
                'is_featured'           => true,
                'max_seats_per_booking' => 10,
                'reference_prefix'      => 'OH',
            ]);

            // Ticket classes and the hall: three sections of 32 seats per row (16 + aisle + 16),
            // numbered back and forth exactly like the printed seat map.
            foreach ([
                ['VIP Front', 'VIP ඉදිරි පෙළ', 2500, 'gold', 'VIP', 8],
                ['Back Seats', 'පසුපස ආසන', 1000, 'silver', 'BACK', 24],
                ['Balcony', 'බැල්කනි ආසන', 500, 'bronze', 'BAL', 8],
            ] as $i => [$name, $nameSi, $price, $tone, $prefix, $rows]) {
                $class = $event->classes()->create([
                    'name'    => $name,
                    'name_si' => $nameSi,
                    'price'   => $price,
                    'tone'    => $tone,
                    'sort'    => $i + 1,
                ]);

                $event->sections()->create([
                    'ticket_class_id' => $class->id,
                    'name'            => $name,
                    'name_si'         => $nameSi,
                    'prefix'          => $prefix,
                    'rows'            => $rows,
                    'blocks'          => [16, 16],
                    'numbering'       => 'serpentine',
                    'row_labels'      => 'numbers',
                    'first_row'       => 1,
                    'sort'            => $i + 1,
                ]);
            }

            $reserved = (new TicketBooker($event->refreshSeatLayout()))->book(self::reservedSeatCodes(), [
                'customer_name' => self::RESERVED_BOOKING_NAME,
                'status'        => TicketBooking::STATUS_PENDING,
                'source'        => 'admin',
                'notes'         => 'Seats marked "Reserved" on the printed seat map of 2 Dec 2026, before online booking opened. '
                    .'To record a buyer, release their seats here first, then book them under the buyer\'s name on the seat chart.',
            ]);

            return [$event, $reserved];
        });

        $this->command?->info("Created “Olu Haluwo” with {$event->seats()->count()} seats; {$reserved->seat_count} reserved seats recorded as booking {$reserved->reference}.");
    }

    /**
     * @return list<string>
     */
    public static function reservedSeatCodes(): array
    {
        $codes = [];

        foreach (self::RESERVED as $prefix => $ranges) {
            foreach ($ranges as [$from, $to]) {
                foreach (range($from, $to) as $number) {
                    $codes[] = "{$prefix}-{$number}";
                }
            }
        }

        return $codes;
    }
}
