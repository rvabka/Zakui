<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudySession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'upload_id',
        'focus_minutes',
        'break_minutes',
        'completed_pomodoros',
        'session_date',
    ];

    protected $casts = [
        'session_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class);
    }

    /**
     * Get or create today's session for user and optional upload
     */
    public static function getOrCreateToday(int $userId, ?int $uploadId = null): self
    {
        return self::firstOrCreate([
            'user_id' => $userId,
            'upload_id' => $uploadId,
            'session_date' => now()->toDateString(),
        ], [
            'focus_minutes' => 0,
            'break_minutes' => 0,
            'completed_pomodoros' => 0,
        ]);
    }

    /**
     * Add focus time to session
     */
    public function addFocusTime(int $minutes): self
    {
        $this->increment('focus_minutes', $minutes);
        return $this;
    }

    /**
     * Add break time to session
     */
    public function addBreakTime(int $minutes): self
    {
        $this->increment('break_minutes', $minutes);
        return $this;
    }

    /**
     * Increment completed pomodoros
     */
    public function completePomodoro(): self
    {
        $this->increment('completed_pomodoros');
        return $this;
    }
}
