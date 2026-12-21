<?php

namespace App\Models;

use Database\Factories\TicketPaymentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * One attempt to pay for a booking by card on the bank's Mastercard payment page.
 *
 * order_id is the order number the bank sees ("OH7K2P9X-K3QD"); token is the
 * unguessable part of the link the payer comes back to. No card details are stored.
 *
 * The status only ever comes from asking the gateway: see App\Support\TicketCheckout.
 */
class TicketPayment extends Model
{
    /** @use HasFactory<TicketPaymentFactory> */
    use HasFactory;

    public const STATUS_STARTED = 'started';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_STARTED => 'Not completed',
        self::STATUS_PAID => 'Paid',
        self::STATUS_FAILED => 'Failed',
        self::STATUS_REFUNDED => 'Refunded',
    ];

    protected $fillable = [
        'order_id',
        'token',
        'amount',
        'currency',
        'status',
        'gateway_status',
        'receipt',
        'paid_at',
        'checked_at',
    ];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'checked_at' => 'datetime',
        ];
    }

    /** A new order number for a booking. The bank refuses one that was used before. */
    public static function generateOrderId(TicketBooking $booking): string
    {
        do {
            $orderId = $booking->reference.'-'.Str::upper(Str::random(5));
        } while (static::where('order_id', $orderId)->exists());

        return $orderId;
    }

    /**
     * @return BelongsTo<TicketBooking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(TicketBooking::class, 'ticket_booking_id');
    }

    /**
     * Money received that is not paying for a confirmed booking: the booking was cancelled,
     * changed or paid another way in the meantime. Someone has to refund it or sort it out.
     *
     * @param  Builder<TicketPayment>  $query
     */
    public function scopeUnapplied(Builder $query): void
    {
        $query->where('status', self::STATUS_PAID)->whereDoesntHave('booking', function (Builder $booking) {
            $booking->where('status', TicketBooking::STATUS_CONFIRMED)
                ->whereColumn('ticket_bookings.payment_reference', 'ticket_payments.order_id');
        });
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    /** See scopeUnapplied(). */
    public function isUnapplied(): bool
    {
        return $this->isPaid()
            && ! ($this->booking->isConfirmed() && $this->booking->payment_reference === $this->order_id);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
