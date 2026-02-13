<?php

namespace Database\Factories;

use App\Models\Flashcard;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Flashcard>
 */
class FlashcardFactory extends Factory
{
    protected $model = Flashcard::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'upload_id' => Upload::factory(),
            'question' => fake()->sentence() . '?',
            'answer' => fake()->paragraph(),
            'category' => fake()->randomElement(['Definicje', 'Pojęcia', 'Fakty', 'Daty', 'Formuły']),
            'difficulty' => fake()->randomElement(['easy', 'medium', 'hard']),
            'order' => fake()->numberBetween(1, 100),
            'is_user_created' => false,
            'repetitions' => 0,
            'easiness_factor' => 2.5,
            'interval_days' => 1,
            'next_review_at' => null,
            'last_reviewed_at' => null,
        ];
    }

    /**
     * Flashcard for specific user
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Flashcard for specific upload
     */
    public function forUpload(Upload $upload): static
    {
        return $this->state(fn (array $attributes) => [
            'upload_id' => $upload->id,
            'user_id' => $upload->user_id,
        ]);
    }

    /**
     * User-created flashcard
     */
    public function userCreated(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_user_created' => true,
            'category' => 'Własna',
        ]);
    }

    /**
     * Flashcard due for review
     */
    public function due(): static
    {
        return $this->state(fn (array $attributes) => [
            'next_review_at' => now()->subDay(),
            'last_reviewed_at' => now()->subDays(3),
            'repetitions' => fake()->numberBetween(1, 5),
        ]);
    }

    /**
     * Flashcard not due (future review)
     */
    public function notDue(): static
    {
        return $this->state(fn (array $attributes) => [
            'next_review_at' => now()->addDays(fake()->numberBetween(1, 7)),
            'last_reviewed_at' => now()->subDay(),
            'repetitions' => fake()->numberBetween(1, 5),
        ]);
    }

    /**
     * New flashcard (never reviewed)
     */
    public function neverReviewed(): static
    {
        return $this->state(fn (array $attributes) => [
            'next_review_at' => null,
            'last_reviewed_at' => null,
            'repetitions' => 0,
        ]);
    }

    /**
     * Easy difficulty
     */
    public function easy(): static
    {
        return $this->state(fn (array $attributes) => [
            'difficulty' => 'easy',
        ]);
    }

    /**
     * Medium difficulty
     */
    public function medium(): static
    {
        return $this->state(fn (array $attributes) => [
            'difficulty' => 'medium',
        ]);
    }

    /**
     * Hard difficulty
     */
    public function hard(): static
    {
        return $this->state(fn (array $attributes) => [
            'difficulty' => 'hard',
        ]);
    }
}
