<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcessingJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'upload_id',
        'status',
        'extracted_text',
        'ocr_metadata',
        'error_message',
        'error_details',
        'processing_time',
        'attempts',
        'started_at',
        'completed_at',
    ];

    /**
     * Konwersja typów
     */
    protected $casts = [
        'ocr_metadata' => 'array',
        'error_details' => 'array',
        'processing_time' => 'integer',
        'attempts' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    // ==========================================
    // RELACJE
    // ==========================================

    /**
     * ProcessingJob należy do Upload (N:1)
     *
     * UŻYCIE:
     * $job->upload                // Pobierz upload
     * $job->upload->original_name // Nazwa pliku
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class);
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeProcessing($query)
    {
        return $query->where('status', 'processing');
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Czy job się nie powiódł?
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Czy tekst został wyciągnięty?
     */
    public function hasExtractedText(): bool
    {
        return !empty($this->extracted_text);
    }

    /**
     * Liczba słów w wyciągniętym tekście
     */
    public function getWordCount(): int
    {
        if (!$this->hasExtractedText()) {
            return 0;
        }
        return str_word_count($this->extracted_text);
    }

    /**
     * Confidence score z OCR metadata (jeśli dostępne)
     */
    public function getConfidenceScore(): ?float
    {
        return $this->ocr_metadata['confidence'] ?? null;
    }
}