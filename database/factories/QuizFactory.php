<?php

namespace Database\Factories;

use App\Models\Quiz;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Quiz>
 */
class QuizFactory extends Factory
{
    protected $model = Quiz::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'upload_id' => Upload::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'questions' => $this->generateQuestions(),
            'user_answers' => null,
            'score' => null,
            'max_score' => null,
            'percentage' => null,
            'time_spent' => null,
            'status' => 'draft',
            'time_limit' => null,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'show_correct_answers' => true,
            'passing_score' => 60,
            'feedback' => null,
            'weak_areas' => null,
            'started_at' => null,
            'completed_at' => null,
        ];
    }

    /**
     * Generate sample quiz questions
     */
    private function generateQuestions(int $count = 5): array
    {
        $questions = [];

        for ($i = 0; $i < $count; $i++) {
            $questions[] = [
                'id' => $i,
                'question' => fake()->sentence() . '?',
                'options' => [
                    fake()->sentence(3),
                    fake()->sentence(3),
                    fake()->sentence(3),
                    fake()->sentence(3),
                ],
                'correct_answer' => fake()->numberBetween(0, 3),
                'points' => 1,
            ];
        }

        return $questions;
    }

    /**
     * Quiz in draft status (default)
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'draft',
            'user_answers' => null,
            'started_at' => null,
            'completed_at' => null,
        ]);
    }

    /**
     * Quiz in progress
     */
    public function inProgress(): static
    {
        return $this->state(function (array $attributes) {
            $questions = $attributes['questions'] ?? $this->generateQuestions();
            $partialAnswers = [];

            // Answer about half of the questions
            $answerCount = (int) ceil(count($questions) / 2);
            for ($i = 0; $i < $answerCount; $i++) {
                $partialAnswers[$questions[$i]['id']] = fake()->numberBetween(0, 3);
            }

            return [
                'status' => 'in_progress',
                'user_answers' => $partialAnswers,
                'started_at' => now()->subMinutes(5),
                'completed_at' => null,
            ];
        });
    }

    /**
     * Completed quiz with passed score
     */
    public function completed(): static
    {
        return $this->state(function (array $attributes) {
            $questions = $attributes['questions'] ?? $this->generateQuestions();
            $userAnswers = [];
            $score = 0;

            foreach ($questions as $question) {
                // 70% chance of correct answer
                $isCorrect = fake()->boolean(70);
                $userAnswers[$question['id']] = $isCorrect
                    ? $question['correct_answer']
                    : ($question['correct_answer'] + 1) % 4;

                if ($isCorrect) {
                    $score += $question['points'] ?? 1;
                }
            }

            $maxScore = count($questions);
            $percentage = ($score / $maxScore) * 100;

            return [
                'status' => 'completed',
                'user_answers' => $userAnswers,
                'score' => $score,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'time_spent' => fake()->numberBetween(60, 600),
                'started_at' => now()->subMinutes(15),
                'completed_at' => now()->subMinutes(5),
                'feedback' => $percentage >= 70
                    ? 'Dobrze! Masz solidne podstawy.'
                    : 'Potrzebujesz więcej nauki.',
            ];
        });
    }

    /**
     * Completed quiz with all correct answers (100%)
     */
    public function perfect(): static
    {
        return $this->state(function (array $attributes) {
            $questions = $attributes['questions'] ?? $this->generateQuestions();
            $userAnswers = [];

            foreach ($questions as $question) {
                $userAnswers[$question['id']] = $question['correct_answer'];
            }

            $maxScore = count($questions);

            return [
                'status' => 'completed',
                'user_answers' => $userAnswers,
                'score' => $maxScore,
                'max_score' => $maxScore,
                'percentage' => 100,
                'time_spent' => fake()->numberBetween(60, 300),
                'started_at' => now()->subMinutes(10),
                'completed_at' => now()->subMinutes(5),
                'feedback' => 'Doskonale! Świetnie opanowałeś materiał!',
            ];
        });
    }

    /**
     * Completed quiz with failed score (below passing)
     */
    public function failed(): static
    {
        return $this->state(function (array $attributes) {
            $questions = $attributes['questions'] ?? $this->generateQuestions();
            $userAnswers = [];
            $score = 0;

            foreach ($questions as $question) {
                // Only 30% chance of correct answer
                $isCorrect = fake()->boolean(30);
                $userAnswers[$question['id']] = $isCorrect
                    ? $question['correct_answer']
                    : ($question['correct_answer'] + 1) % 4;

                if ($isCorrect) {
                    $score += $question['points'] ?? 1;
                }
            }

            $maxScore = count($questions);
            $percentage = ($score / $maxScore) * 100;

            return [
                'status' => 'completed',
                'user_answers' => $userAnswers,
                'score' => $score,
                'max_score' => $maxScore,
                'percentage' => min($percentage, 50), // Ensure it's below passing
                'time_spent' => fake()->numberBetween(60, 600),
                'started_at' => now()->subMinutes(15),
                'completed_at' => now()->subMinutes(5),
                'feedback' => 'Potrzebujesz więcej czasu na naukę.',
            ];
        });
    }

    /**
     * Quiz with custom number of questions
     */
    public function withQuestions(int $count): static
    {
        return $this->state(fn (array $attributes) => [
            'questions' => $this->generateQuestions($count),
        ]);
    }

    /**
     * Quiz with time limit
     */
    public function withTimeLimit(int $minutes = 30): static
    {
        return $this->state(fn (array $attributes) => [
            'time_limit' => $minutes * 60,
        ]);
    }

    /**
     * Quiz for specific user
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Quiz for specific upload
     */
    public function forUpload(Upload $upload): static
    {
        return $this->state(fn (array $attributes) => [
            'upload_id' => $upload->id,
            'user_id' => $upload->user_id,
        ]);
    }
}
