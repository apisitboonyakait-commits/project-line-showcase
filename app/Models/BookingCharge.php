<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookingCharge extends Model
{
    use SoftDeletes;

    public const CATEGORY_ADDON = 'addon';

    public const CATEGORY_DAMAGE = 'damage';

    public const CATEGORY_OTHER = 'other';

    protected $fillable = [
        'booking_id',
        'addon_id',
        'category',
        'title_snapshot',
        'unit_price',
        'quantity',
        'nights_multiplier',
        'total_price',
        'note',
        'evidence_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'quantity' => 'integer',
            'nights_multiplier' => 'integer',
            'total_price' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function addon(): BelongsTo
    {
        return $this->belongsTo(Addon::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            self::CATEGORY_ADDON => 'บริการเสริม',
            self::CATEGORY_DAMAGE => 'ค่าเสียหาย / ปรับ',
            default => 'ค่าใช้จ่ายอื่น',
        };
    }
}
