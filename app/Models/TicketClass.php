<?php

namespace App\Models;

use Database\Factories\TicketClassFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A ticket class / price tier of an event, e.g. "VIP Front — Rs. 2,500". */
class TicketClass extends Model
{
    /** @use HasFactory<TicketClassFactory> */
    use HasFactory;

    protected $fillable = ['name', 'name_si', 'price', 'tone', 'sort'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'sort'  => 'integer',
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
     * @return HasMany<TicketSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(TicketSection::class);
    }

    /** The class name shown to visitors: Sinhala first when there is one. */
    public function displayName(): string
    {
        return $this->name_si ?: $this->name;
    }
}
