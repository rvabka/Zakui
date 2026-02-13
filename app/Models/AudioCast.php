<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AudioCast extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'title',
        'file_path',
        'status',
        'script_json',
        'source_id',
        'source_type',
        'duration_seconds',
        'error_message',
        'metadata',
    ];

    protected $casts = [
        'script_json' => 'array',
        'metadata' => 'array',
        'duration_seconds' => 'integer',
    ];

    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_GENERATING_SCRIPT = 'generating_script';
    public const STATUS_SYNTHESIZING = 'synthesizing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    /**
     * Get the user that owns the audio cast.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the source model (Upload, Summary, etc.)
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope: Pending audio casts
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope: Completed audio casts
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope: Failed audio casts
     */
    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    /**
     * Scope: Processing (script generation or synthesis)
     */
    public function scopeProcessing($query)
    {
        return $query->whereIn('status', [
            self::STATUS_GENERATING_SCRIPT,
            self::STATUS_SYNTHESIZING,
        ]);
    }

    /**
     * Check if audio cast is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if audio cast is processing
     */
    public function isProcessing(): bool
    {
        return in_array($this->status, [
            self::STATUS_GENERATING_SCRIPT,
            self::STATUS_SYNTHESIZING,
        ]);
    }

    /**
     * Check if audio cast failed
     */
    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /**
     * Get formatted duration
     */
    public function getFormattedDurationAttribute(): ?string
    {
        if (!$this->duration_seconds) {
            return null;
        }

        $minutes = floor($this->duration_seconds / 60);
        $seconds = $this->duration_seconds % 60;

        return sprintf('%d:%02d', $minutes, $seconds);
    }

    /**
     * Mark as generating script
     */
    public function markAsGeneratingScript(): void
    {
        $this->update(['status' => self::STATUS_GENERATING_SCRIPT]);
    }

    /**
     * Mark as synthesizing
     */
    public function markAsSynthesizing(): void
    {
        $this->update(['status' => self::STATUS_SYNTHESIZING]);
    }

    /**
     * Mark as completed
     */
    public function markAsCompleted(string $filePath, int $durationSeconds): void
    {
        $this->update([
            'status' => self::STATUS_COMPLETED,
            'file_path' => $filePath,
            'duration_seconds' => $durationSeconds,
        ]);
    }

    /**
     * Mark as failed
     */
    public function markAsFailed(string $errorMessage): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'error_message' => $errorMessage,
        ]);
    }
}
