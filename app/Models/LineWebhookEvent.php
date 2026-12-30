<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LineWebhookEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'webhook_event_id',
        'event_type',
        'line_user_id',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
