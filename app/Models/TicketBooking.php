<?php

namespace App\Models;

use Database\Factories\TicketBookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A seat reservation for a ticketed event, made online or entered by an admin.
 *
 * Pending bookings hold their seats until an admin confirms payment or cancels them, except
 * online bookings made while card payment is offered: those are released when hold_expires_at
 * passes unpaid. Card payments confirm bookings automatically: see App\Support\TicketCheckout.
 *
 * seat_details keeps what was bought at the time (seat, class name, price), so later
 * price or seat-map changes never alter an existing booking.
 *
 * @property array<int, array{code: string, class_id: int, class: string, price: int}> $seat_details
 */
class TicketBooking extends Model
{
    /** @use HasFactory<TicketBookingFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending payment',
        self::STATUS_CONFIRMED => 'Paid & confirmed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    /** Minutes an online buyer has to pay by card before the seats go back on sale. */
    public const HOLD_MINUTES = 20;

    public const PAYMENT_METHODS = [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
        'online' => 'Online payment',
        'complimentary' => 'Complimentary',
    ];

    protected $fillable = [
        'ticket_event_id',
        'reference',
        'customer_name',
        'phone',
        'email',
        'seat_details',
        'seat_count',
        'total_amount',
        'status',
        'hold_expires_at',
        'source',
        'payment_method',
        'payment_reference',
        'paid_at',
        'ticket_emailed_at',
        'cancelled_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'seat_details' => 'array',
            'seat_count' => 'integer',
            'total_amount' => 'integer',
            'hold_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'ticket_emailed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TicketBooking $booking) {
            $booking->reference ??= static::generateReference($booking->event?->reference_prefix ?: 'TK');
        });
    }

    /** A short, unambiguous code people can read out over the phone, e.g. "OH7K2P9X". */
    public static function generateReference(string $prefix = 'TK'): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = $prefix;

            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::where('reference', $code)->exists());

        return $code;
    }

    /**
     * @return BelongsTo<TicketEvent, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(TicketEvent::class, 'ticket_event_id');
    }

    /**
     * @return HasMany<TicketBookingSeat, $this>
     */
    public function heldSeats(): HasMany
    {
        return $this->hasMany(TicketBookingSeat::class);
    }

    /**
     * Card payment attempts, oldest first.
     *
     * @return HasMany<TicketPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(TicketPayment::class)->orderBy('id');
    }

    /**
     * Bookings that still hold their seats.
     *
     * @param  Builder<TicketBooking>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', '!=', self::STATUS_CANCELLED);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /** Whether the seats are only held for a while, until the booking is paid. */
    public function isOnHold(): bool
    {
        return $this->isPending() && $this->hold_expires_at !== null;
    }

    /** Whether the time to pay has run out (the seats may not have been released yet). */
    public function isHoldExpired(): bool
    {
        return $this->isOnHold() && $this->hold_expires_at->isPast();
    }

    /** Whether the booking was cancelled because it was not paid in time. */
    public function wasReleasedUnpaid(): bool
    {
        return $this->isCancelled() && $this->hold_expires_at !== null
            && $this->cancelled_at !== null && $this->cancelled_at->gte($this->hold_expires_at);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function paymentMethodLabel(): ?string
    {
        return $this->payment_method ? (self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method) : null;
    }

    /**
     * @return list<string>
     */
    public function seatCodes(): array
    {
        return array_column($this->seat_details ?? [], 'code');
    }

    /**
     * Seats grouped by ticket class, in the order the event lists its classes.
     *
     * @return array<int, array{label: string, tone: string, codes: list<string>, count: int, price: int, subtotal: int}>
     */
    public function seatsByClass(): array
    {
        $classes = $this->event?->classes->keyBy('id') ?? collect();
        $groups = [];

        foreach ($this->seat_details ?? [] as $seat) {
            $id = (int) ($seat['class_id'] ?? 0);
            $class = $classes->get($id);

            $groups[$id] ??= [
                'label' => $class?->displayName() ?? ($seat['class'] ?? 'Seats'),
                'name' => $class?->name ?? ($seat['class'] ?? 'Seats'),
                'tone' => $class?->tone ?? 'gold',
                'sort' => $class?->sort ?? PHP_INT_MAX,
                'codes' => [],
                'count' => 0,
                'price' => (int) $seat['price'],
                'subtotal' => 0,
            ];

            $groups[$id]['codes'][] = $seat['code'];
            $groups[$id]['count']++;
            $groups[$id]['subtotal'] += (int) $seat['price'];
        }

        uasort($groups, fn (array $a, array $b) => $a['sort'] <=> $b['sort']);

        return $groups;
    }

    public function markAsPaid(string $paymentMethod, ?string $paymentReference = null): void
    {
        $this->update([
            'status' => self::STATUS_CONFIRMED,
            'payment_method' => $paymentMethod,
            'payment_reference' => $paymentReference,
            'paid_at' => $this->paid_at ?? now(),
        ]);
    }

    /**
     * Put some of this booking's seats back on sale and keep the rest. The total is
     * recalculated and a line is added to the admin notes. Releasing every seat
     * cancels the booking instead.
     *
     * @param  list<string>  $codes
     * @return list<string> the seats actually released
     */
    public function releaseSeats(array $codes): array
    {
        $codes = array_values(array_intersect($this->seatCodes(), $codes));

        if ($codes === [] || $this->isCancelled()) {
            return [];
        }

        if (count($codes) === count($this->seatCodes())) {
            $this->cancel();

            return $codes;
        }

        DB::transaction(function () use ($codes) {
            $this->heldSeats()->whereIn('seat_code', $codes)->delete();

            $remaining = array_values(array_filter(
                $this->seat_details,
                fn (array $seat) => ! in_array($seat['code'], $codes, true),
            ));
            $note = 'Released '.implode(', ', $codes).' on '.now(TicketEvent::timezone())->format('j M Y, g:ia').'.';

            $this->update([
                'seat_details' => $remaining,
                'seat_count' => count($remaining),
                'total_amount' => array_sum(array_column($remaining, 'price')),
                'notes' => trim(($this->notes ?? '')."\n".$note),
            ]);
        });

        return $codes;
    }

    /** Cancel the booking and put its seats back on sale. */
    /**
     * Remove the booking for good, with its seat holds and card payment records (e.g. a test or
     * duplicate booking). Check TicketCheckout::whyNotDeletable() first.
     */
    public function deleteForGood(): void
    {
        DB::transaction(function () {
            $this->heldSeats()->delete();
            $this->payments()->delete();
            $this->delete();
        });
    }

    public function cancel(): void
    {
        DB::transaction(function () {
            $this->heldSeats()->delete();

            $this->update([
                'status' => self::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ]);
        });
    }
}
