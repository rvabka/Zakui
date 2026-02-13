<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Upload extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'folder_id',
        'original_name',
        'filename',
        'ai_title',
        'categories',
        'file_path',
        'mime_type',
        'file_size',
        'status',
        'metadata',
        'generate_summary',
        'generate_flashcards',
        'generate_quiz',
        'generate_podcast',
        'flashcards_processing_at',
        'summary_processing_at',
        // YouTube support
        'source_type',
        'youtube_video_id',
        'youtube_url',
        'youtube_thumbnail_url',
        'youtube_channel',
        'youtube_duration',
        'content_text',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'metadata' => 'array',
        'categories' => 'array',
        'generate_summary' => 'boolean',
        'generate_flashcards' => 'boolean',
        'generate_quiz' => 'boolean',
        'generate_podcast' => 'boolean',
        'flashcards_processing_at' => 'datetime',
        'summary_processing_at' => 'datetime',
        'youtube_duration' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function processingJob(): HasOne
    {
        return $this->hasOne(ProcessingJob::class);
    }

    public function flashcards(): HasMany
    {
        return $this->hasMany(Flashcard::class);
    }

    public function summaries(): HasMany
    {
        return $this->hasMany(Summary::class);
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function audioCasts(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(AudioCast::class, 'source');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->whereJsonContains('categories', $category);
    }

    public function getDisplayTitle(): string
    {
        return $this->ai_title ?? $this->filename;
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function getFileSizeHumanAttribute(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];

        for ($i = 0; $bytes > 1024 && $i < 3; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function getDownloadUrlAttribute(): string
    {
        return route('uploads.download', $this->id);
    }

    public function getUrlAttribute(): ?string
    {
        return null;
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    public function isYouTube(): bool
    {
        return $this->source_type === 'youtube';
    }

    public function isFile(): bool
    {
        return $this->source_type === 'file' || $this->source_type === null;
    }

    public function getYouTubeEmbedUrl(): ?string
    {
        if (!$this->isYouTube() || !$this->youtube_video_id) {
            return null;
        }
        return "https://www.youtube.com/embed/{$this->youtube_video_id}";
    }

    public function getYouTubeWatchUrl(): ?string
    {
        if (!$this->isYouTube() || !$this->youtube_video_id) {
            return null;
        }
        return "https://www.youtube.com/watch?v={$this->youtube_video_id}";
    }

    public function getYouTubeDurationFormatted(): ?string
    {
        if (!$this->youtube_duration) {
            return null;
        }

        $minutes = floor($this->youtube_duration / 60);
        $seconds = $this->youtube_duration % 60;

        if ($minutes >= 60) {
            $hours = floor($minutes / 60);
            $minutes = $minutes % 60;
            return sprintf('%d:%02d:%02d', $hours, $minutes, $seconds);
        }

        return sprintf('%d:%02d', $minutes, $seconds);
    }

    public function isPublic(): bool
    {
        return false;
    }

    public function getFullPath(): string
    {
        return Storage::disk('uploads')->path($this->file_path);
    }

    public function getContents(): string
    {
        return Storage::disk('uploads')->get($this->file_path);
    }

    public function deleteFile(): bool
    {
        return Storage::disk('uploads')->delete($this->file_path);
    }

       protected static function boot()
    {
        parent::boot();
        static::deleting(function ($upload) {
            if ($upload->isForceDeleting()) {
                $upload->flashcards()->forceDelete();
                $upload->summaries()->forceDelete();
                $upload->quizzes()->forceDelete();
                $upload->processingJob()->forceDelete();
                // Delete associated podcasts and their files
                foreach ($upload->audioCasts as $audioCast) {
                    if ($audioCast->file_path) {
                        \Illuminate\Support\Facades\Storage::disk('podcasts')->delete($audioCast->file_path);
                    }
                    $audioCast->forceDelete();
                }
                $upload->deleteFile();
            } else {
                $upload->flashcards()->delete();
                $upload->summaries()->delete();
                $upload->quizzes()->delete();
                $upload->processingJob()->delete();
                // Soft delete associated podcasts
                $upload->audioCasts()->delete();
            }
        });

        static::restored(function ($upload) {
            $upload->flashcards()->restore();
            $upload->summaries()->restore();
            $upload->quizzes()->restore();
            $upload->processingJob()->restore();
            // Restore associated podcasts
            $upload->audioCasts()->restore();
        });
    }
}