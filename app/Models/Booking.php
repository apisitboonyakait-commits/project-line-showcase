<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 0;

    public const STATUS_CONFIRMED = 1;

    public const STATUS_CHECKED_IN = 2;

    public const STATUS_CHECKED_OUT = 3;

    public const STATUS_CANCELLED = 4;

    public const ACTIVE_HOLD_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_CHECKED_IN,
    ];

    public const PAYMENT_UNPAID = 0;

    public const PAYMENT_PARTIAL = 1;

    public const PAYMENT_PAID = 2;

    public const PAYMENT_OVERPAID = 3;

    public const PAYMENT_REFUNDED = 4;

    protected $fillable = [
        'booking_code',
        'room_id',
        'room_unit_id',
        'line_user_id',
        'customer_name',
        'customer_phone',
        'source',
        'check_in_date',
        'check_out_date',
        'nights',
        'guests_count',
        'room_name_snapshot',
        'price_per_night_snapshot',
        'subtotal',
        'extras_amount',
        'discount_amount',
        'total_amount',
        'paid_amount',
        'booking_status',
        'payment_status',
        'expires_at',
        'cancel_reason',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'nights' => 'integer',
            'guests_count' => 'integer',
            'price_per_night_snapshot' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'extras_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'booking_status' => 'integer',
            'payment_status' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function roomUnit(): BelongsTo
    {
        return $this->belongsTo(RoomUnit::class);
    }

    public function lineUser(): BelongsTo
    {
        return $this->belongsTo(LineUser::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class)->orderByDesc('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BookingLog::class)->orderByDesc('id');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(BookingCharge::class)->orderBy('id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AdminNotification::class);
    }

    public function scopeHoldingRoom(Builder $query): Builder
    {
        return $query->whereIn('booking_status', self::ACTIVE_HOLD_STATUSES);
    }

    public function bookingStatusLabel(): string
    {
        return match ($this->booking_status) {
            self::STATUS_PENDING => 'รอยืนยัน',
            self::STATUS_CONFIRMED => 'ยืนยันแล้ว',
            self::STATUS_CHECKED_IN => 'เช็กอินแล้ว',
            self::STATUS_CHECKED_OUT => 'เช็กเอาต์แล้ว',
            self::STATUS_CANCELLED => 'ยกเลิก',
            default => 'ไม่ระบุ',
        };
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_UNPAID => 'ยังไม่ชำระ',
            self::PAYMENT_PARTIAL => 'ชำระบางส่วน',
            self::PAYMENT_PAID => 'ชำระครบแล้ว',
            self::PAYMENT_OVERPAID => 'ชำระเกินยอด',
            self::PAYMENT_REFUNDED => 'คืนเงินแล้ว',
            default => 'ไม่ระบุ',
        };
    }

    public function pendingAmount(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments
                ->where('status', BookingPayment::STATUS_PENDING_REVIEW)
                ->where('payment_type', '!=', BookingPayment::TYPE_REFUND)
                ->sum('amount');
        }

        return (float) $this->payments()
            ->where('status', BookingPayment::STATUS_PENDING_REVIEW)
            ->where('payment_type', '!=', BookingPayment::TYPE_REFUND)
            ->sum('amount');
    }

    public function needsRefund(): bool
    {
        return $this->booking_status === self::STATUS_CANCELLED && (float) $this->paid_amount > 0;
    }
}
