<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use HasLocalizedAttributes;

    protected $fillable = [
        'slug',
        'slug_en',
        'category',
        'title',
        'title_en',
        'excerpt',
        'excerpt_en',
        'content',
        'content_en',
        'cover_image',
        'reading_minutes',
        'published_at',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'content_en' => 'array',
            'reading_minutes' => 'integer',
            'published_at' => 'date',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function localizedSlug(?string $locale = null): string
    {
        return (string) $this->localizedString('slug', $locale);
    }

    public function localizedTitle(?string $locale = null): string
    {
        return (string) $this->localizedString('title', $locale);
    }

    public function localizedExcerpt(?string $locale = null): ?string
    {
        return $this->localizedString('excerpt', $locale);
    }

    /**
     * @return array<int, array{type: string, text: string}>
     */
    public function localizedContent(?string $locale = null): array
    {
        return $this->localizedArray('content', $locale);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
