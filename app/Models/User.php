<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar_path',
        'bio',
        'preferences',
        'onboarding_completed',
    ];

    protected $appends = ['avatar_url'];

    /**
     * Get the full URL to the user's avatar.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if (!$this->avatar_path) {
            return null;
        }

        return Storage::disk('public')->url($this->avatar_path);
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'preferences' => 'array',
            'onboarding_completed' => 'boolean',
        ];
    }

    /**
     * Get a specific preference value
     */
    public function getPreference(string $key, $default = null)
    {
        return $this->preferences[$key] ?? $default;
    }

    /**
     * Check if user has completed onboarding
     */
    public function hasCompletedOnboarding(): bool
    {
        return $this->onboarding_completed === true;
    }

    // ==========================================
    // DODAJ TE RELACJE
    // ==========================================

    /**
     * User ma wiele Uploads (1:N)
     *
     * UŻYCIE:
     * $user->uploads                    // Collection wszystkich uploadów
     * $user->uploads()->count()         // Ile uploadów?
     * $user->uploads()->completed()->get()  // Tylko completed
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class);
    }

    /**
     * User ma wiele Flashcards (1:N)
     *
     * UŻYCIE:
     * $user->flashcards                      // Wszystkie fiszki
     * $user->flashcards()->dueForReview()    // Fiszki do powtórki
     */
    public function flashcards(): HasMany
    {
        return $this->hasMany(Flashcard::class);
    }

    /**
     * User ma wiele Summaries (1:N)
     */
    public function summaries(): HasMany
    {
        return $this->hasMany(Summary::class);
    }

    /**
     * User ma wiele Quizzes (1:N)
     */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    /**
     * User ma wiele Folders (1:N)
     */
    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class);
    }

    /**
     * User ma wiele StudySessions (1:N)
     */
    public function studySessions(): HasMany
    {
        return $this->hasMany(StudySession::class);
    }

    /**
     * User ma wiele Achievements (M:N)
     */
    public function achievements(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Achievement::class, 'user_achievements')
            ->withPivot('unlocked_at')
            ->withTimestamps();
    }

    /**
     * Check if user has achievement
     */
    public function hasAchievement(string $code): bool
    {
        return $this->achievements()->where('code', $code)->exists();
    }

    /**
     * Unlock achievement for user
     */
    public function unlockAchievement(string $code): bool
    {
        $achievement = Achievement::where('code', $code)->first();
        if (!$achievement || $this->hasAchievement($code)) {
            return false;
        }

        $this->achievements()->attach($achievement->id, [
            'unlocked_at' => now(),
        ]);

        return true;
    }

    // ==========================================
    // METODY POMOCNICZE (statystyki)
    // ==========================================

    /**
     * Ile uploadów user ma?
     */
    public function getTotalUploadsCount(): int
    {
        return $this->uploads()->count();
    }

    /**
     * Ile fiszek do powtórki dzisiaj?
     */
    public function getFlashcardsDueCount(): int
    {
        return $this->flashcards()->dueForReview()->count();
    }

    /**
     * Średni wynik z quizów
     */
    public function getAverageQuizScore(): float
    {
        return $this->quizzes()
                    ->completed()
                    ->avg('percentage') ?? 0;
    }

    /**
     * Statystyki użytkownika (dashboard)
     */
    public function getDashboardStats(): array
    {
        return [
            'total_uploads' => $this->getTotalUploadsCount(),
            'completed_uploads' => $this->uploads()->completed()->count(),
            'pending_uploads' => $this->uploads()->pending()->count(),
            'total_flashcards' => $this->flashcards()->count(),
            'due_flashcards' => $this->getFlashcardsDueCount(),
            'total_quizzes' => $this->quizzes()->count(),
            'completed_quizzes' => $this->quizzes()->completed()->count(),
            'average_quiz_score' => $this->getAverageQuizScore(),
        ];
    }
}