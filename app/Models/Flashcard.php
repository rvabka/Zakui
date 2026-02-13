<?php
// filepath: app/Models/Flashcard.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Flashcard extends Model
{
    use HasFactory;

    protected $fillable = [
        'upload_id',
        'user_id',
        'question',
        'answer',
        'category',
        'difficulty',
        'order',
        'is_user_created',
        'repetitions',
        'easiness_factor',
        'interval_days',
        'next_review_at',
        'last_reviewed_at',
    ];

    protected $casts = [
        'repetitions' => 'integer',
        'easiness_factor' => 'float',
        'interval_days' => 'integer',
        'order' => 'integer',
        'is_user_created' => 'boolean',
        'next_review_at' => 'datetime',
        'last_reviewed_at' => 'datetime',
    ];

    // ✅ Dodaj appends dla frontendu
    protected $appends = ['is_due', 'days_until_review'];

    // ==========================================
    // RELACJE
    // ==========================================

    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ==========================================
    // SCOPES
    // ==========================================

    /**
     * Fiszki do powtórki (dzisiaj lub wcześniej) - używa porównania dat
     */
    public function scopeDueForReview($query)
    {
        return $query->where(function($q) {
            $q->whereNull('next_review_at')
              ->orWhereDate('next_review_at', '<=', now()->toDateString());
        });
    }

    /**
     * Sortuj według next_review_at (najstarsze najpierw), ale grupuj po upload_id
     */
    public function scopeOrderByReview($query)
    {
        return $query->orderBy('upload_id', 'desc')
                     ->orderByRaw('next_review_at IS NULL DESC')
                     ->orderBy('next_review_at', 'asc');
    }

    /**
     * Tylko fiszki z określonej kategorii
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Tylko fiszki z określoną trudnością
     */
    public function scopeByDifficulty($query, string $difficulty)
    {
        return $query->where('difficulty', $difficulty);
    }

    // ==========================================
    // SPACED REPETITION LOGIC
    // ==========================================

    /**
     * User odpowiedział (uproszczony algorytm SM-2)
     *
     * @param string $quality 'again'|'hard'|'good'
     */
    public function recordReview(string $quality): void
    {
        $this->last_reviewed_at = now();

        switch ($quality) {
            case 'again':
                // Nie umiem - reset, powtórz jutro
                $this->repetitions = 0;
                $this->easiness_factor = max(1.3, $this->easiness_factor - 0.2);
                $this->interval_days = 1;
                $this->next_review_at = now()->addDay();
                break;

            case 'hard':
                // Średnio - pamiętam częściowo, krótszy interwał
                $this->repetitions++;
                $this->easiness_factor = max(1.3, $this->easiness_factor - 0.1);
                $this->interval_days = max(1, $this->calculateInterval(0.6));
                $this->next_review_at = now()->addDays($this->interval_days);
                break;

            case 'good':
                // Umiem - znam dobrze, normalny/dłuższy interwał
                $this->repetitions++;
                $this->easiness_factor = min(2.5, $this->easiness_factor + 0.1);
                $this->interval_days = $this->calculateInterval(1.0);
                $this->next_review_at = now()->addDays($this->interval_days);
                break;
        }

        $this->save();
    }

    /**
     * Oblicz interval według algorytmu SM-2
     * @param float $modifier Mnożnik interwału (0.6 dla hard, 1.0 dla good)
     */
    private function calculateInterval(float $modifier = 1.0): int
    {
        if ($this->repetitions === 1) {
            return max(1, (int)(1 * $modifier));
        } elseif ($this->repetitions === 2) {
            return max(1, (int)(3 * $modifier));
        } else {
            return max(1, (int) ceil($this->interval_days * $this->easiness_factor * $modifier));
        }
    }

    // ==========================================
    // AKCESORY (dla frontendu)
    // ==========================================

    /**
     * Czy fiszka jest do powtórki?
     */
    public function getIsDueAttribute(): bool
    {
        return $this->isDue();
    }

    /**
     * Za ile dni następna powtórka?
     */
    public function getDaysUntilReviewAttribute(): ?int
    {
        return $this->getDaysUntilReview();
    }

    // ==========================================
    // METODY POMOCNICZE
    // ==========================================

    /**
     * Czy fiszka jest do powtórki? (porównanie dat, nie datetime)
     */
    public function isDue(): bool
    {
        if ($this->next_review_at === null) {
            return true;
        }
        // Porównujemy tylko daty, nie datetime - fiszka jest "due" jeśli
        // next_review_at jest dzisiaj lub wcześniej
        return $this->next_review_at->startOfDay()->lte(now()->startOfDay());
    }

    /**
     * Za ile dni następna powtórka?
     */
    public function getDaysUntilReview(): ?int
    {
        if ($this->next_review_at === null) {
            return null;
        }
        return now()->diffInDays($this->next_review_at, false);
    }

    /**
     * Statystyki fiszki
     */
    public function getStats(): array
    {
        return [
            'repetitions' => $this->repetitions,
            'easiness_factor' => $this->easiness_factor,
            'interval_days' => $this->interval_days,
            'next_review_in_days' => $this->getDaysUntilReview(),
            'is_due' => $this->isDue(),
            'last_reviewed' => $this->last_reviewed_at?->diffForHumans(),
        ];
    }
}