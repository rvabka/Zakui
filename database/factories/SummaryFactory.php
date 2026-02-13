<?php

namespace Database\Factories;

use App\Models\Summary;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Summary>
 */
class SummaryFactory extends Factory
{
    protected $model = Summary::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $content = fake()->paragraphs(5, true);

        return [
            'user_id' => User::factory(),
            'upload_id' => Upload::factory(),
            'content' => $content,
            'key_points' => [
                fake()->sentence(),
                fake()->sentence(),
                fake()->sentence(),
            ],
            'important_notes' => [
                fake()->sentence(),
                fake()->sentence(),
            ],
            'word_count' => str_word_count($content),
            'type' => 'medium',
            'generated_by' => 'ai',
            'confidence_score' => fake()->randomFloat(2, 70, 100),
            'version' => 1,
        ];
    }

    /**
     * Summary for specific user
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Summary for specific upload
     */
    public function forUpload(Upload $upload): static
    {
        return $this->state(fn (array $attributes) => [
            'upload_id' => $upload->id,
            'user_id' => $upload->user_id,
        ]);
    }

    /**
     * Short summary type
     */
    public function short(): static
    {
        $content = fake()->paragraphs(2, true);
        return $this->state(fn (array $attributes) => [
            'type' => 'short',
            'content' => $content,
            'word_count' => str_word_count($content),
        ]);
    }

    /**
     * Medium summary type
     */
    public function medium(): static
    {
        $content = fake()->paragraphs(5, true);
        return $this->state(fn (array $attributes) => [
            'type' => 'medium',
            'content' => $content,
            'word_count' => str_word_count($content),
        ]);
    }

    /**
     * Detailed summary type
     */
    public function detailed(): static
    {
        $content = fake()->paragraphs(10, true);
        return $this->state(fn (array $attributes) => [
            'type' => 'detailed',
            'content' => $content,
            'word_count' => str_word_count($content),
        ]);
    }

    /**
     * AI-generated summary
     */
    public function aiGenerated(): static
    {
        return $this->state(fn (array $attributes) => [
            'generated_by' => 'ai',
        ]);
    }

    /**
     * Manually created summary
     */
    public function manual(): static
    {
        return $this->state(fn (array $attributes) => [
            'generated_by' => 'manual',
        ]);
    }

    /**
     * Hybrid (AI + manual edits) summary
     */
    public function hybrid(): static
    {
        return $this->state(fn (array $attributes) => [
            'generated_by' => 'hybrid',
        ]);
    }
}
