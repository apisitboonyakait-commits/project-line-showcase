<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasLocalizedAttributes;

    public const MAX_GALLERY_IMAGES = 5;

    protected $fillable = [
        'slug',
        'slug_en',
        'name',
        'name_en',
        'subtitle',
        'subtitle_en',
        'description',
        'description_en',
        'price_per_night',
        'compare_at_price',
        'max_guests',
        'bed_type',
        'bed_type_en',
        'size_sqm',
        'image_url',
        'gallery_images',
        'amenities',
        'amenities_en',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_per_night' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'max_guests' => 'integer',
            'size_sqm' => 'integer',
            'gallery_images' => 'array',
            'amenities' => 'array',
            'amenities_en' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function localizedSlug(?string $locale = null): string
    {
        return (string) $this->localizedString('slug', $locale);
    }

    public function localizedName(?string $locale = null): string
    {
        return (string) $this->localizedString('name', $locale);
    }

    public function localizedSubtitle(?string $locale = null): ?string
    {
        return $this->localizedString('subtitle', $locale);
    }

    public function localizedDescription(?string $locale = null): ?string
    {
        return $this->localizedString('description', $locale);
    }

    public function localizedBedType(?string $locale = null): string
    {
        return (string) $this->localizedString('bed_type', $locale);
    }

    /**
     * @return array<int, string>
     */
    public function localizedAmenities(?string $locale = null): array
    {
        return $this->localizedArray('amenities', $locale);
    }

    /**
     * คืนรายการรูปภาพของห้องพักสูงสุด 5 รูป (รวมรูปหลัก image_url เป็นรูปแรกเสมอ)
     *
     * @return array<int, string>
     */
    public function galleryPhotos(): array
    {
        $photos = array_values(array_filter(
            array_unique(array_merge(
                [$this->image_url],
                is_array($this->gallery_images) ? $this->gallery_images : []
            ))
        ));

        return array_slice($photos, 0, self::MAX_GALLERY_IMAGES);
    }

    public function units(): HasMany
    {
        return $this->hasMany(RoomUnit::class)->orderBy('room_number');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
