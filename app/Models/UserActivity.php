<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserActivity extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'activity_date',
        'metadata',
    ];

    protected $casts = [
        'activity_date' => 'date',
        'metadata' => 'array',
    ];

    // Activity types
    public const TYPE_FLASHCARD_REVIEW = 'flashcard_review';
    public const TYPE_QUIZ_COMPLETED = 'quiz_completed';
    public const TYPE_POMODORO_COMPLETED = 'pomodoro_completed';
    public const TYPE_SUMMARY_EDITED = 'summary_edited';
    public const TYPE_UPLOAD_CREATED = 'upload_created';
    public const TYPE_SUMMARY_VIEWED = 'summary_viewed';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Log user activity for a given date (today by default)
     */
    public static function log(int $userId, string $type, ?array $metadata = null, ?\DateTimeInterface $date = null): self
    {
        $date = $date ?? now();

        return static::updateOrCreate(
            [
                'user_id' => $userId,
                'type' => $type,
                'activity_date' => $date->format('Y-m-d'),
            ],
            [
                'metadata' => $metadata,
            ]
        );
    }
}
