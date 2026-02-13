<?php

namespace App\Services;

use App\Models\User;
use App\Models\Achievement;

class AchievementService
{
    /**
     * Get achievement progress for user
     */
    public function getProgressForUser(User $user): array
    {
        $achievements = Achievement::all();
        $userAchievements = $user->achievements->pluck('code')->toArray();

        $progress = [];

        foreach ($achievements as $achievement) {
            $currentValue = $this->getCurrentValue($user, $achievement);
            $isUnlocked = in_array($achievement->code, $userAchievements);

            $progress[] = [
                'id' => $achievement->id,
                'code' => $achievement->code,
                'name' => $achievement->name,
                'description' => $achievement->description,
                'icon' => $achievement->icon,
                'category' => $achievement->category,
                'threshold' => $achievement->threshold,
                'current' => $currentValue,
                'progress' => min(100, round(($currentValue / $achievement->threshold) * 100)),
                'is_unlocked' => $isUnlocked,
                'unlocked_at' => $isUnlocked
                    ? $user->achievements->firstWhere('code', $achievement->code)?->pivot->unlocked_at
                    : null,
            ];
        }

        return $progress;
    }

    /**
     * Get current value for achievement
     */
    protected function getCurrentValue(User $user, Achievement $achievement): int
    {
        return match ($achievement->code) {
            // Streak
            'streak_3', 'streak_7', 'streak_14', 'streak_30' => $this->getStreak($user),

            // Uploads
            'uploads_1', 'uploads_10', 'uploads_50', 'uploads_100' => $user->uploads()->count(),

            // Flashcards (total reviews)
            'flashcards_50', 'flashcards_200', 'flashcards_500', 'flashcards_1000' => $user->flashcards()->sum('repetitions'),

            // Quizzes
            'quiz_first', 'quiz_10' => $user->quizzes()->where('status', 'completed')->count(),
            'quiz_perfect' => $user->quizzes()->where('percentage', 100)->exists() ? 100 : 0,
            'quiz_streak_3' => $this->getQuizStreak($user),

            // Focus
            'focus_60', 'focus_300', 'focus_600' => $user->studySessions()->sum('focus_minutes'),

            // Special
            'early_bird' => $this->hasStudiedBefore7am($user) ? 1 : 0,
            'night_owl' => $this->hasStudiedAfter11pm($user) ? 1 : 0,
            'weekend_warrior' => $this->hasStudiedOnWeekend($user) ? 1 : 0,

            default => 0,
        };
    }

    /**
     * Get current streak (using UserActivity or fallback to pomodoros)
     */
    protected function getStreak(User $user): int
    {
        // Try UserActivity table first (comprehensive tracking)
        try {
            $activityDates = \App\Models\UserActivity::where('user_id', $user->id)
                ->where('activity_date', '>=', now()->subDays(365))
                ->selectRaw('activity_date')
                ->groupBy('activity_date')
                ->orderByDesc('activity_date')
                ->pluck('activity_date')
                ->toArray();

            if (!empty($activityDates)) {
                return $this->calculateStreakFromDates($activityDates);
            }
        } catch (\Exception $e) {
            // Table doesn't exist - fallback
        }

        // Fallback: Check study sessions with pomodoros
        $streak = 0;
        $checkDate = now()->startOfDay();

        while (true) {
            $hasSession = $user->studySessions()
                ->whereDate('session_date', $checkDate)
                ->where('completed_pomodoros', '>', 0)
                ->exists();

            // Also check flashcard reviews
            $hasFlashcard = $user->flashcards()
                ->whereDate('last_reviewed_at', $checkDate)
                ->exists();

            // Also check quiz completions
            $hasQuiz = $user->quizzes()
                ->where('status', 'completed')
                ->whereDate('updated_at', $checkDate)
                ->exists();

            if ($hasSession || $hasFlashcard || $hasQuiz) {
                $streak++;
                $checkDate->subDay();
            } else {
                break;
            }
        }

        return $streak;
    }

    /**
     * Calculate streak from array of dates
     */
    protected function calculateStreakFromDates(array $dates): int
    {
        if (empty($dates)) {
            return 0;
        }

        $streak = 0;
        $today = now()->startOfDay();
        $yesterday = $today->copy()->subDay();

        $sortedDates = collect($dates)
            ->map(fn($d) => \Carbon\Carbon::parse($d)->format('Y-m-d'))
            ->unique()
            ->sort()
            ->reverse()
            ->values()
            ->toArray();

        $lastDate = \Carbon\Carbon::parse($sortedDates[0]);

        if (!$lastDate->isSameDay($today) && !$lastDate->isSameDay($yesterday)) {
            return 0;
        }

        $checkDate = $lastDate->isSameDay($today) ? $today : $yesterday;
        $streak = 1;

        for ($i = 1; $i < count($sortedDates); $i++) {
            $currentDate = \Carbon\Carbon::parse($sortedDates[$i]);
            $expectedDate = $checkDate->copy()->subDays($i);

            if ($currentDate->isSameDay($expectedDate)) {
                $streak++;
            } else {
                break;
            }
        }

        return $streak;
    }

    /**
     * Get quiz streak (consecutive quizzes with >80%)
     */
    protected function getQuizStreak(User $user): int
    {
        $quizzes = $user->quizzes()
            ->where('status', 'completed')
            ->orderByDesc('updated_at')
            ->take(10)
            ->get();

        $streak = 0;
        foreach ($quizzes as $quiz) {
            if ($quiz->percentage >= 80) {
                $streak++;
            } else {
                break;
            }
        }

        return $streak;
    }

    /**
     * Check special achievements
     */
    protected function hasStudiedBefore7am(User $user): bool
    {
        return $user->studySessions()
            ->whereRaw('EXTRACT(HOUR FROM created_at) < 7')
            ->exists();
    }

    protected function hasStudiedAfter11pm(User $user): bool
    {
        return $user->studySessions()
            ->whereRaw('EXTRACT(HOUR FROM created_at) >= 23')
            ->exists();
    }

    protected function hasStudiedOnWeekend(User $user): bool
    {
        return $user->studySessions()
            ->whereRaw('EXTRACT(DOW FROM session_date) IN (0, 6)')
            ->exists();
    }

    /**
     * Check and unlock achievements for user
     */
    public function checkAndUnlock(User $user): array
    {
        $unlocked = [];
        $achievements = Achievement::all();

        foreach ($achievements as $achievement) {
            if ($user->hasAchievement($achievement->code)) {
                continue;
            }

            $currentValue = $this->getCurrentValue($user, $achievement);

            if ($currentValue >= $achievement->threshold) {
                $user->unlockAchievement($achievement->code);
                $unlocked[] = $achievement;
            }
        }

        return $unlocked;
    }
}
