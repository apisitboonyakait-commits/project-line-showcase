<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;

class LineUser extends Model
{
    protected $fillable = [
        'line_user_id',
        'display_name',
        'picture_url',
        'full_name',
        'phone',
        'is_following',
        'unfollowed_at',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'is_following' => 'boolean',
            'unfollowed_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public static function upsertFromProfile(
        string $lineUserId,
        ?string $displayName = null,
        ?string $pictureUrl = null,
        ?bool $isFollowing = null,
    ): self {
        $safePicture = is_string($pictureUrl) && str_starts_with($pictureUrl, 'https://') ? $pictureUrl : null;

        try {
            $user = static::query()->firstOrNew(['line_user_id' => $lineUserId]);
        } catch (UniqueConstraintViolationException) {
            $user = static::query()->where('line_user_id', $lineUserId)->firstOrFail();
        }

        $dirty = false;
        if (! $user->exists) {
            $user->last_seen_at = now();
            $dirty = true;
        } elseif (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinute())) {
            $user->last_seen_at = now();
            $dirty = true;
        }

        if ($displayName !== null && $displayName !== '' && $user->display_name !== $displayName) {
            $user->display_name = $displayName;
            $dirty = true;
        }
        if ($safePicture !== null && $user->picture_url !== $safePicture) {
            $user->picture_url = $safePicture;
            $dirty = true;
        }
        if ($isFollowing !== null) {
            if ($user->is_following !== $isFollowing) {
                $user->is_following = $isFollowing;
                $dirty = true;
            }
            $newUnfollowedAt = $isFollowing ? null : ($user->unfollowed_at ?? now());
            if ($user->unfollowed_at !== $newUnfollowedAt) {
                $user->unfollowed_at = $newUnfollowedAt;
                $dirty = true;
            }
        }

        if ($dirty) {
            try {
                $user->save();
            } catch (UniqueConstraintViolationException) {
                return static::query()->where('line_user_id', $lineUserId)->firstOrFail();
            }
        }

        return $user;
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(LineNotificationLog::class)->orderByDesc('id');
    }
}
