<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Summary extends Model
{
    use HasFactory;

    protected $fillable = [
        'upload_id',
        'user_id',
        'content',
        'key_points',
        'important_notes',
        'examples',
        'questions',
        'word_count',
        'type',
        'generated_by',
        'confidence_score',
        'version',
    ];

    /**
     * Konwersja typów
     *
     * DLACZEGO?
     * - key_points to JSON array → automatyczna konwersja do PHP array
     * - Możesz robić: $summary->key_points[0] zamiast json_decode()
     */
    protected $casts = [
        'key_points' => 'array',
        'important_notes' => 'array',
        'word_count' => 'integer',
        'confidence_score' => 'float',
        'version' => 'integer',
    ];

    // ==========================================
    // RELACJE
    // ==========================================

    /**
     * Summary należy do Upload
     *
     * UŻYCIE:
     * $summary->upload                 // Pobierz upload
     * $summary->upload->original_name  // Nazwa pliku
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class);
    }

    /**
     * Summary należy do User
     *
     * DLACZEGO user_id?
     * - User może edytować streszczenie (personalizacja)
     * - Każdy user ma swoją wersję (w przyszłości: współdzielenie)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ==========================================
    // SCOPES
    // ==========================================

    /**
     * Tylko najnowsze wersje
     *
     * UŻYCIE:
     * Summary::latest()->get()  // Sortuj po created_at DESC
     */
    public function scopeLatestVersion($query)
    {
        return $query->orderBy('version', 'desc');
    }

    /**
     * Filtruj po typie streszczenia
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Tylko streszczenia wygenerowane przez AI
     */
    public function scopeAiGenerated($query)
    {
        return $query->where('generated_by', 'ai');
    }

    /**
     * Tylko streszczenia napisane ręcznie
     */
    public function scopeManual($query)
    {
        return $query->where('generated_by', 'manual');
    }

    // ==========================================
    // METODY POMOCNICZE
    // ==========================================

    /**
     * Czy streszczenie ma key points?
     */
    public function hasKeyPoints(): bool
    {
        return !empty($this->key_points);
    }

    /**
     * Czy streszczenie ma important notes?
     */
    public function hasImportantNotes(): bool
    {
        return !empty($this->important_notes);
    }

    /**
     * Liczba key points
     */
    public function getKeyPointsCount(): int
    {
        return count($this->key_points ?? []);
    }

    /**
     * Czy confidence score jest wysoki?
     */
    public function hasHighConfidence(): bool
    {
        return $this->confidence_score !== null && $this->confidence_score >= 80.0;
    }

    /**
     * Czas czytania (szacunkowy, ~200 słów/minutę)
     */
    public function getReadingTimeMinutes(): int
    {
        if (!$this->word_count) {
            return 0;
        }
        return (int) ceil($this->word_count / 200);
    }

    /**
     * Procentowy stosunek długości: streszczenie / oryginalny tekst
     *
     * Jeśli mamy processing job z extracted_text
     */
    public function getCompressionRatio(): ?float
    {
        $processingJob = $this->upload->processingJob;

        if (!$processingJob || !$processingJob->hasExtractedText()) {
            return null;
        }

        $originalWords = str_word_count($processingJob->extracted_text);

        if ($originalWords === 0) {
            return null;
        }

        return round(($this->word_count / $originalWords) * 100, 2);
    }

    /**
     * Statystyki streszczenia
     */
    public function getStats(): array
    {
        return [
            'word_count' => $this->word_count,
            'reading_time' => $this->getReadingTimeMinutes(),
            'key_points_count' => $this->getKeyPointsCount(),
            'has_important_notes' => $this->hasImportantNotes(),
            'confidence_score' => $this->confidence_score,
            'compression_ratio' => $this->getCompressionRatio(),
            'version' => $this->version,
        ];
    }
}