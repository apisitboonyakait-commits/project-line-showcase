<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoDailyStat extends Model
{
    protected $table = 'seo_daily_stats';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'seo_page_id',
        'stat_date',
        'source',
        'device',
        'views',
        'unique_visitors',
        'line_clicks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'views' => 'integer',
            'unique_visitors' => 'integer',
            'line_clicks' => 'integer',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(SeoPage::class, 'seo_page_id');
    }
}
