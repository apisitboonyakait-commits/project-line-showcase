<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPayment extends Model
{
    public const TYPE_DEPOSIT = 'deposit';

    public const TYPE_BALANCE = 'balance';

    public const TYPE_FULL = 'full';

    public const TYPE_REFUND = 'refund';

    public const STATUS_FAILED_PRECHECK = 0;

    public const STATUS_PENDING_REVIEW = 1;

    public const STATUS_APPROVED = 2;

    public const STATUS_REJECTED = 3;

    protected $fillable = [
        'booking_id',
        'payment_type',
        'method',
        'amount',
        'slip_path',
        'image_sha256',
        'image_phash',
        'trans_ref',
        'sender_name',
        'sender_bank',
        'receiver_name',
        'receiver_account',
        'transferred_at',
        'python_status',
        'python_confidence',
        'python_payload',
        'python_note',
        'status',
        'verified_by',
        'verified_at',
        'reject_reason',
        'paid_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'python_confidence' => 'decimal:2',
            'python_payload' => 'array',
            'status' => 'integer',
            'transferred_at' => 'datetime',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'verified_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_FAILED_PRECHECK => 'ไม่ผ่านคัดกรอง',
            self::STATUS_PENDING_REVIEW => 'รอแอดมินตรวจ',
            self::STATUS_APPROVED => 'อนุมัติแล้ว',
            self::STATUS_REJECTED => 'ปฏิเสธแล้ว',
            default => 'ไม่ระบุ',
        };
    }
}
