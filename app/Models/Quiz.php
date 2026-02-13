<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quiz extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'upload_id',
        'user_id',
        'title',
        'description',
        'questions',
        'user_answers',
        'score',
        'max_score',
        'percentage',
        'time_spent',
        'status',
        'time_limit',
        'shuffle_questions',
        'shuffle_options',
        'show_correct_answers',
        'passing_score',
        'feedback',
        'weak_areas',
        'started_at',
        'completed_at',
    ];

    /**
     * Konwersja typów
     *
     * WAŻNE:
     * - questions i user_answers to JSON → automatyczna konwersja do array
     * - started_at, completed_at to timestamps → Carbon instances
     */
    protected $casts = [
        'questions' => 'array',
        'user_answers' => 'array',
        'weak_areas' => 'array',
        'score' => 'integer',
        'max_score' => 'integer',
        'percentage' => 'float',
        'time_spent' => 'integer',
        'time_limit' => 'integer',
        'passing_score' => 'integer',
        'shuffle_questions' => 'boolean',
        'shuffle_options' => 'boolean',
        'show_correct_answers' => 'boolean',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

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
     * Tylko completed quizy
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Tylko draft quizy (nie rozpoczęte)
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Tylko in progress quizy
     */
    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    /**
     * Sortuj po dacie ukończenia (najnowsze najpierw)
     */
    public function scopeRecentlyCompleted($query)
    {
        return $query->where('status', 'completed')
                     ->orderBy('completed_at', 'desc');
    }

    // ==========================================
    // QUIZ LOGIC
    // ==========================================

    /**
     * Rozpocznij quiz
     */
    public function start(): void
    {
        if ($this->status !== 'draft') {
            throw new \Exception('Quiz already started');
        }

        $this->status = 'in_progress';
        $this->started_at = now();
        $this->save();
    }

    /**
     * Zapisz odpowiedź użytkownika na pytanie
     *
     * @param int $questionId ID pytania
     * @param mixed $answer Odpowiedź (int, bool, string - zależy od typu pytania)
     */
    public function saveAnswer(int $questionId, $answer): void
    {
        $userAnswers = $this->user_answers ?? [];
        $userAnswers[$questionId] = $answer;
        $this->user_answers = $userAnswers;
        $this->save();
    }

    /**
     * Oblicz wynik i ukończ quiz
     */
    public function complete(): void
    {
        if ($this->status === 'completed') {
            throw new \Exception('Quiz already completed');
        }

        // Oblicz czas spędzony (musi być int >= 0)
        if ($this->started_at) {
            $seconds = now()->diffInSeconds($this->started_at, false);
            $this->time_spent = (int) max(0, $seconds);
        } else {
            $this->time_spent = 0;
        }

        // Oblicz wynik
        $this->calculateScore();

        // Wygeneruj feedback
        $this->generateFeedback();

        // Zmień status
        $this->status = 'completed';
        $this->completed_at = now();
        $this->save();
    }

    /**
     * Oblicz wynik (score, max_score, percentage)
     */
    private function calculateScore(): void
    {
        $score = 0;
        $maxScore = 0;

        foreach ($this->questions as $question) {
            $questionId = $question['id'];
            $points = $question['points'] ?? 1;
            $maxScore += $points;

            // Sprawdź czy user odpowiedział
            $userAnswer = $this->user_answers[$questionId] ?? null;

            if ($userAnswer === null) {
                continue;
            }

            // Sprawdź czy odpowiedź jest poprawna
            $correctAnswer = $question['correct_answer'];

            if ($userAnswer === $correctAnswer) {
                $score += $points;
            }
        }

        $this->score = $score;
        $this->max_score = $maxScore;
        $this->percentage = $maxScore > 0 ? ($score / $maxScore) * 100 : 0;
    }

    /**
     * Wygeneruj automatyczny feedback
     */
    private function generateFeedback(): void
    {
        $percentage = $this->percentage;

        if ($percentage >= 90) {
            $this->feedback = "Doskonale! Świetnie opanowałeś materiał. Tak trzymaj!";
        } elseif ($percentage >= 70) {
            $this->feedback = "Dobrze! Masz solidne podstawy, ale jeszcze trochę poćwicz te tematy.";
        } elseif ($percentage >= 50) {
            $this->feedback = "Nieźle! Potrzebujesz więcej nauki w niektórych obszarach.";
        } else {
            $this->feedback = "Potrzebujesz więcej czasu na naukę. Przejrzyj materiał jeszcze raz.";
        }

        // Zidentyfikuj słabe obszary
        $this->identifyWeakAreas();
    }

    /**
     * Zidentyfikuj tematy gdzie user miał problemy
     */
    private function identifyWeakAreas(): void
    {
        // Tu możesz dodać logikę analizy błędnych odpowiedzi
        // i grupowania ich po kategoriach/tematach

        // Na razie prosty przykład:
        $weakAreas = [];

        // TODO: Implementacja analizy słabych obszarów

        $this->weak_areas = $weakAreas;
    }

    // ==========================================
    // METODY POMOCNICZE
    // ==========================================

    /**
     * Liczba pytań w quizie
     */
    public function getQuestionsCount(): int
    {
        return count($this->questions ?? []);
    }

    /**
     * Liczba odpowiedzi użytkownika
     */
    public function getAnsweredCount(): int
    {
        return count($this->user_answers ?? []);
    }

    /**
     * Procent wypełnienia (ile pytań user odpowiedział)
     */
    public function getProgressPercentage(): float
    {
        $total = $this->getQuestionsCount();

        if ($total === 0) {
            return 0;
        }

        $answered = $this->getAnsweredCount();
        return ($answered / $total) * 100;
    }

    /**
     * Czy quiz jest ukończony?
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Czy quiz jest w trakcie?
     */
    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    /**
     * Czy quiz jest zdany?
     */
    public function isPassed(): bool
    {
        if (!$this->isCompleted() || $this->passing_score === null) {
            return false;
        }

        return $this->percentage >= $this->passing_score;
    }

    /**
     * Czy quiz ma limit czasu?
     */
    public function hasTimeLimit(): bool
    {
        return $this->time_limit !== null;
    }

    /**
     * Pozostały czas (w sekundach)
     */
    public function getRemainingTime(): ?int
    {
        if (!$this->hasTimeLimit() || !$this->started_at) {
            return null;
        }

        $elapsed = now()->diffInSeconds($this->started_at);
        $remaining = $this->time_limit - $elapsed;

        return max(0, $remaining);
    }

    /**
     * Czy czas minął?
     */
    public function isTimeExpired(): bool
    {
        if (!$this->hasTimeLimit()) {
            return false;
        }

        return $this->getRemainingTime() === 0;
    }

    /**
     * Statystyki quizu
     */
    public function getStats(): array
    {
        return [
            'questions_count' => $this->getQuestionsCount(),
            'answered_count' => $this->getAnsweredCount(),
            'progress_percentage' => $this->getProgressPercentage(),
            'score' => $this->score,
            'max_score' => $this->max_score,
            'percentage' => $this->percentage,
            'is_passed' => $this->isPassed(),
            'time_spent' => $this->time_spent,
            'time_limit' => $this->time_limit,
            'remaining_time' => $this->getRemainingTime(),
        ];
    }
}