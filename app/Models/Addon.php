<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Addon extends Model
{
    use SoftDeletes;

    public const CHARGE_PER_NIGHT = 'per_night';

    public const CHARGE_PER_BOOKING = 'per_booking';

    public const ICON_OPTIONS = [
        'bed' => 'เตียงเสริม / ห้องพัก',
        'cloche' => 'อาหาร / ดินเนอร์',
        'sparkles' => 'ตกแต่ง / พิเศษ',
        'plane' => 'รถรับ–ส่ง / เดินทาง',
        'lotus' => 'สปา / เวลเนส',
        'palm' => 'ทัวร์ / กิจกรรม',
        'sun' => 'ชมวิว / กลางแจ้ง',
        'diamond' => 'พรีเมียม / VIP',
        'clock' => 'เช็กอิน-เอาต์ / เวลา',
        'tag' => 'บริการทั่วไป',
    ];

    protected $fillable = [
        'name',
        'icon',
        'description',
        'price',
        'charge_type',
        'max_quantity',
        'show_on_liff',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'max_quantity' => 'integer',
            'show_on_liff' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function bookingCharges(): HasMany
    {
        return $this->hasMany(BookingCharge::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForLiff(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('show_on_liff', true);
    }

    public function chargeTypeLabel(): string
    {
        return $this->charge_type === self::CHARGE_PER_NIGHT ? 'ต่อคืน' : 'ต่อการจอง';
    }

    public function nightsMultiplier(int $nights): int
    {
        return $this->charge_type === self::CHARGE_PER_NIGHT ? max(1, $nights) : 1;
    }

    public function calculateTotal(int $quantity, int $nights, ?float $overrideUnitPrice = null): float
    {
        $unitPrice = $overrideUnitPrice ?? (float) $this->price;

        return round($unitPrice * max(1, $quantity) * $this->nightsMultiplier($nights), 2);
    }
}
