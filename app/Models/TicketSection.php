<?php

namespace App\Models;

use Database\Factories\TicketSectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A block of seats on an event's seat map (e.g. "VIP Front": 8 rows of 16 + 16 seats),
 * all sold at one ticket class's price. See App\Support\SeatLayout for how seats are numbered.
 */
class TicketSection extends Model
{
    /** @use HasFactory<TicketSectionFactory> */
    use HasFactory;

    protected $fillable = [
        'ticket_class_id',
        'name',
        'name_si',
        'prefix',
        'rows',
        'blocks',
        'numbering',
        'row_labels',
        'first_row',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'blocks'    => 'array',
            'rows'      => 'integer',
            'first_row' => 'integer',
            'sort'      => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TicketEvent, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(TicketEvent::class, 'ticket_event_id');
    }

    /**
     * @return BelongsTo<TicketClass, $this>
     */
    public function ticketClass(): BelongsTo
    {
        return $this->belongsTo(TicketClass::class);
    }

    public function seatCount(): int
    {
        return $this->rows * array_sum($this->blocks ?? []);
    }

    /** "16, 16" — how the blocks are typed in the admin form. */
    public function blocksText(): string
    {
        return implode(', ', $this->blocks ?? []);
    }
}
