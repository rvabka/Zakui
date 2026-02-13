<?php

namespace Database\Factories;

use App\Models\ProcessingJob;
use App\Models\Upload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProcessingJob>
 */
class ProcessingJobFactory extends Factory
{
    protected $model = ProcessingJob::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'upload_id' => Upload::factory(),
            'status' => 'pending',
            'extracted_text' => null,
            'ocr_metadata' => null,
            'error_message' => null,
            'error_details' => null,
            'processing_time' => null,
            'attempts' => 0,
            'started_at' => null,
            'completed_at' => null,
        ];
    }

    /**
     * ProcessingJob for specific upload
     */
    public function forUpload(Upload $upload): static
    {
        return $this->state(fn (array $attributes) => [
            'upload_id' => $upload->id,
        ]);
    }

    /**
     * Pending status
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'started_at' => null,
            'completed_at' => null,
        ]);
    }

    /**
     * Processing status
     */
    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'processing',
            'started_at' => now()->subMinutes(2),
            'completed_at' => null,
            'attempts' => 1,
        ]);
    }

    /**
     * Completed status
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'extracted_text' => fake()->paragraphs(10, true),
            'started_at' => now()->subMinutes(5),
            'completed_at' => now()->subMinutes(3),
            'processing_time' => 120,
            'attempts' => 1,
            'ocr_metadata' => [
                'confidence' => fake()->randomFloat(2, 80, 100),
                'pages' => fake()->numberBetween(1, 20),
            ],
        ]);
    }

    /**
     * Failed status
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'failed',
            'extracted_text' => null,
            'error_message' => 'Failed to process file',
            'error_details' => ['reason' => 'Timeout exceeded'],
            'started_at' => now()->subMinutes(10),
            'completed_at' => now()->subMinutes(5),
            'attempts' => 3,
        ]);
    }
}
