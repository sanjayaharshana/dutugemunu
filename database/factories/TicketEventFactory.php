<?php

namespace Database\Factories;

use App\Models\TicketEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TicketEvent>
 */
class TicketEventFactory extends Factory
{
    /**
     * Define the model's default state: a published event, open for booking, with no seat map yet.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(2, true));

        return [
            'slug'                  => Str::slug($title),
            'title'                 => $title,
            'subtitle'              => null,
            'kind'                  => 'Stage Drama',
            'starts_at'             => now()->addWeeks(3),
            'venue'                 => 'Dutugemunu College Auditorium',
            'hotlines'              => ['071 270 38 28'],
            'is_published'          => true,
            'booking_open'          => true,
            'is_featured'           => false,
            'max_seats_per_booking' => 10,
            'reference_prefix'      => 'TK',
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['is_published' => false]);
    }

    /**
     * A small hall: VIP (2 rows × 4+4, Rs. 2,500), BACK (3 rows × 4+4, Rs. 1,000)
     * and BAL (2 rows × 4+4, Rs. 500), all numbered back and forth.
     */
    public function withSeatMap(): static
    {
        return $this->afterCreating(function (TicketEvent $event) {
            foreach ([
                ['VIP Front', 2500, 'gold', 'VIP', 2],
                ['Back', 1000, 'silver', 'BACK', 3],
                ['Balcony', 500, 'bronze', 'BAL', 2],
            ] as $i => [$name, $price, $tone, $prefix, $rows]) {
                $class = $event->classes()->create(['name' => $name, 'price' => $price, 'tone' => $tone, 'sort' => $i]);

                $event->sections()->create([
                    'ticket_class_id' => $class->id,
                    'name'            => $name,
                    'prefix'          => $prefix,
                    'rows'            => $rows,
                    'blocks'          => [4, 4],
                    'numbering'       => 'serpentine',
                    'row_labels'      => 'numbers',
                    'first_row'       => 1,
                    'sort'            => $i,
                ]);
            }
        });
    }
}
