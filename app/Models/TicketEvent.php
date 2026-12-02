<?php

namespace App\Models;

use App\Support\SeatLayout;
use Database\Factories\TicketEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A show or other event that sells numbered seats online (e.g. the "ඔළුහැලුවෝ" stage drama).
 *
 * starts_at is stored in UTC; use localStartsAt() to show it in the event's time zone.
 */
class TicketEvent extends Model
{
    /** @use HasFactory<TicketEventFactory> */
    use HasFactory;

    protected $fillable = [
        'slug',
        'title',
        'subtitle',
        'kind',
        'tagline',
        'description',
        'starts_at',
        'date_label',
        'venue',
        'venue_note',
        'poster',
        'hotlines',
        'is_published',
        'booking_open',
        'is_featured',
        'max_seats_per_booking',
        'reference_prefix',
        'blocked_seats',
        'hidden_seats',
    ];

    protected ?SeatLayout $seatLayout = null;

    protected function casts(): array
    {
        return [
            'starts_at'             => 'datetime',
            'hotlines'              => 'array',
            'blocked_seats'         => 'array',
            'hidden_seats'          => 'array',
            'is_published'          => 'boolean',
            'booking_open'          => 'boolean',
            'is_featured'           => 'boolean',
            'max_seats_per_booking' => 'integer',
        ];
    }

    public static function timezone(): string
    {
        return config('tickets.timezone', config('app.timezone'));
    }

    /**
     * @return HasMany<TicketClass, $this>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(TicketClass::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * @return HasMany<TicketSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(TicketSection::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * @return HasMany<TicketBooking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(TicketBooking::class);
    }

    /**
     * @return HasMany<TicketBookingSeat, $this>
     */
    public function heldSeats(): HasMany
    {
        return $this->hasMany(TicketBookingSeat::class);
    }

    /**
     * @param  Builder<TicketEvent>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Events that have not finished yet (kept listed until the day after they start).
     *
     * @param  Builder<TicketEvent>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('starts_at', '>=', now()->subDay())->orderBy('starts_at');
    }

    /**
     * The event promoted in the site-wide banner and on the home page, if any.
     * Like SiteContent, the rest of the site keeps working before the ticketing tables are migrated.
     */
    public static function featured(): ?self
    {
        try {
            return static::published()
                ->where('is_featured', true)
                ->where('booking_open', true)
                ->where('starts_at', '>', now())
                ->orderBy('starts_at')
                ->first();
        } catch (QueryException) {
            return null;
        }
    }

    public function seatLayout(): SeatLayout
    {
        return $this->seatLayout ??= SeatLayout::forEvent($this);
    }

    /** Call after changing sections, classes or seat states so the map is rebuilt. */
    public function refreshSeatLayout(): static
    {
        $this->seatLayout = null;
        $this->unsetRelation('sections')->unsetRelation('classes');

        return $this;
    }

    /**
     * Seats that can be sold, keyed by seat code.
     *
     * @return Collection<string, array<string, mixed>>
     */
    public function seats(): Collection
    {
        return $this->seatLayout()->seats();
    }

    /**
     * Sellable seats per ticket class id.
     *
     * @return array<int, int>
     */
    public function capacityByClass(): array
    {
        return $this->seats()->countBy('class_id')->all();
    }

    public function localStartsAt(): Carbon
    {
        return $this->starts_at->copy()->timezone(self::timezone());
    }

    /** The date line shown to visitors: the custom label, or the formatted start time. */
    public function dateLabel(): string
    {
        return $this->date_label ?: $this->localStartsAt()->format('l j F Y · g.i a');
    }

    public function hasStarted(): bool
    {
        return $this->starts_at->isPast();
    }

    public function isBookingOpen(): bool
    {
        return $this->is_published && $this->booking_open && ! $this->hasStarted() && $this->seats()->isNotEmpty();
    }

    /**
     * @return list<string>
     */
    public function hotlineNumbers(): array
    {
        return array_values(array_filter($this->hotlines ?? []));
    }

    /** "071 270 38 28" → "tel:+94712703828" (Sri Lankan numbers). */
    public static function telLink(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number);

        return 'tel:'.(str_starts_with($number, '+') ? '+'.$digits : '+94'.ltrim($digits, '0'));
    }

    public function lowestPrice(): ?int
    {
        $prices = $this->classes->pluck('price');

        return $prices->isEmpty() ? null : (int) $prices->min();
    }
}
