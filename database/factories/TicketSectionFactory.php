<?php

namespace Database\Factories;

use App\Models\TicketClass;
use App\Models\TicketSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketSection>
 */
class TicketSectionFactory extends Factory
{
    /**
     * Define the model's default state. The ticket class decides the event.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_class_id' => TicketClass::factory(),
            'ticket_event_id' => fn (array $attributes) => TicketClass::find($attributes['ticket_class_id'])->ticket_event_id,
            'name'            => 'Section',
            'prefix'          => strtoupper(fake()->unique()->lexify('???')),
            'rows'            => 2,
            'blocks'          => [4, 4],
            'numbering'       => 'serpentine',
            'row_labels'      => 'numbers',
            'first_row'       => 1,
            'sort'            => 0,
        ];
    }
}
