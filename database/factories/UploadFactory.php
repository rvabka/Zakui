<?php

namespace Database\Factories;

use App\Models\Upload;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Upload>
 */
class UploadFactory extends Factory
{
    protected $model = Upload::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $filename = fake()->uuid() . '.pdf';

        return [
            'user_id' => User::factory(),
            'folder_id' => null,
            'original_name' => fake()->sentence(3) . '.pdf',
            'filename' => $filename,
            'ai_title' => fake()->sentence(4),
            'categories' => ['education', 'notes'],
            'file_path' => 'uploads/' . $filename,
            'mime_type' => 'application/pdf',
            'file_size' => fake()->numberBetween(10000, 1000000),
            'status' => 'completed',
            'metadata' => [
                'pages' => fake()->numberBetween(1, 50),
                'extracted_text_length' => fake()->numberBetween(1000, 50000),
            ],
            'generate_summary' => false,
            'generate_flashcards' => false,
            'generate_quiz' => false,
        ];
    }

    /**
     * Upload with pending status
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
        ]);
    }

    /**
     * Upload with processing status
     */
    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'processing',
        ]);
    }

    /**
     * Upload with completed status
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
        ]);
    }

    /**
     * Upload with failed status
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'failed',
        ]);
    }

    /**
     * Upload that should generate a quiz
     */
    public function withQuiz(): static
    {
        return $this->state(fn (array $attributes) => [
            'generate_quiz' => true,
        ]);
    }

    /**
     * Upload that should generate flashcards
     */
    public function withFlashcards(): static
    {
        return $this->state(fn (array $attributes) => [
            'generate_flashcards' => true,
        ]);
    }

    /**
     * Upload that should generate a summary
     */
    public function withSummary(): static
    {
        return $this->state(fn (array $attributes) => [
            'generate_summary' => true,
        ]);
    }

    /**
     * Upload for specific user
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }
}
