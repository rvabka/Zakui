<?php

namespace Database\Seeders;

use App\Models\Achievement;
use Illuminate\Database\Seeder;

class AchievementSeeder extends Seeder
{
    public function run(): void
    {
        $achievements = [
            // Streak
            ['code' => 'streak_3', 'name' => 'Początkujący', 'description' => 'Ucz się 3 dni z rzędu', 'icon' => '🔥', 'category' => 'streak', 'threshold' => 3],
            ['code' => 'streak_7', 'name' => 'Tygodniowy wojownik', 'description' => 'Ucz się 7 dni z rzędu', 'icon' => '🔥', 'category' => 'streak', 'threshold' => 7],
            ['code' => 'streak_14', 'name' => 'Dwutygodniowa passa', 'description' => 'Ucz się 14 dni z rzędu', 'icon' => '🔥', 'category' => 'streak', 'threshold' => 14],
            ['code' => 'streak_30', 'name' => 'Mistrz miesiąca', 'description' => 'Ucz się 30 dni z rzędu', 'icon' => '🏆', 'category' => 'streak', 'threshold' => 30],

            // Uploads
            ['code' => 'uploads_1', 'name' => 'Pierwszy krok', 'description' => 'Dodaj pierwszy materiał', 'icon' => '📚', 'category' => 'uploads', 'threshold' => 1],
            ['code' => 'uploads_10', 'name' => 'Kolekcjoner', 'description' => 'Dodaj 10 materiałów', 'icon' => '📚', 'category' => 'uploads', 'threshold' => 10],
            ['code' => 'uploads_50', 'name' => 'Bibliotekarz', 'description' => 'Dodaj 50 materiałów', 'icon' => '📖', 'category' => 'uploads', 'threshold' => 50],
            ['code' => 'uploads_100', 'name' => 'Archiwista', 'description' => 'Dodaj 100 materiałów', 'icon' => '🏛️', 'category' => 'uploads', 'threshold' => 100],

            // Flashcards
            ['code' => 'flashcards_50', 'name' => 'Uczeń', 'description' => 'Przejrzyj 50 fiszek', 'icon' => '🧠', 'category' => 'flashcards', 'threshold' => 50],
            ['code' => 'flashcards_200', 'name' => 'Student', 'description' => 'Przejrzyj 200 fiszek', 'icon' => '🧠', 'category' => 'flashcards', 'threshold' => 200],
            ['code' => 'flashcards_500', 'name' => 'Ekspert', 'description' => 'Przejrzyj 500 fiszek', 'icon' => '🎓', 'category' => 'flashcards', 'threshold' => 500],
            ['code' => 'flashcards_1000', 'name' => 'Mistrz pamięci', 'description' => 'Przejrzyj 1000 fiszek', 'icon' => '🏆', 'category' => 'flashcards', 'threshold' => 1000],

            // Quizzes
            ['code' => 'quiz_first', 'name' => 'Debiutant', 'description' => 'Ukończ pierwszy quiz', 'icon' => '🎯', 'category' => 'quizzes', 'threshold' => 1],
            ['code' => 'quiz_10', 'name' => 'Quizowicz', 'description' => 'Ukończ 10 quizów', 'icon' => '🎯', 'category' => 'quizzes', 'threshold' => 10],
            ['code' => 'quiz_perfect', 'name' => 'Perfekcjonista', 'description' => 'Ukończ quiz ze 100% poprawnych', 'icon' => '💯', 'category' => 'quizzes', 'threshold' => 100],
            ['code' => 'quiz_streak_3', 'name' => 'Seria sukcesu', 'description' => 'Zdobądź >80% w 3 quizach z rzędu', 'icon' => '⚡', 'category' => 'quizzes', 'threshold' => 3],

            // Focus
            ['code' => 'focus_60', 'name' => 'Godzina skupienia', 'description' => 'Spędź łącznie 60 minut w trybie focus', 'icon' => '⏱️', 'category' => 'focus', 'threshold' => 60],
            ['code' => 'focus_300', 'name' => '5 godzin pracy', 'description' => 'Spędź łącznie 300 minut w trybie focus', 'icon' => '⏱️', 'category' => 'focus', 'threshold' => 300],
            ['code' => 'focus_600', 'name' => 'Maratończyk', 'description' => 'Spędź łącznie 600 minut w trybie focus', 'icon' => '🏃', 'category' => 'focus', 'threshold' => 600],

            // Special
            ['code' => 'early_bird', 'name' => 'Ranny ptaszek', 'description' => 'Ucz się przed godziną 7:00', 'icon' => '🐦', 'category' => 'special', 'threshold' => 1],
            ['code' => 'night_owl', 'name' => 'Nocny marek', 'description' => 'Ucz się po godzinie 23:00', 'icon' => '🦉', 'category' => 'special', 'threshold' => 1],
            ['code' => 'weekend_warrior', 'name' => 'Weekendowy wojownik', 'description' => 'Ucz się w weekend', 'icon' => '💪', 'category' => 'special', 'threshold' => 1],
        ];

        foreach ($achievements as $achievement) {
            Achievement::updateOrCreate(
                ['code' => $achievement['code']],
                $achievement
            );
        }
    }
}
