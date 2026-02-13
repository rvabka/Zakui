<?php

namespace Database\Factories;

use App\Models\AudioCast;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AudioCast>
 */
class AudioCastFactory extends Factory
{
    protected $model = AudioCast::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'file_path' => null,
            'status' => AudioCast::STATUS_PENDING,
            'script_json' => null,
            'source_id' => Upload::factory(),
            'source_type' => Upload::class,
            'duration_seconds' => null,
            'error_message' => null,
            'metadata' => [],
        ];
    }

    /**
     * State: for specific user
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }

    /**
     * State: for specific upload
     */
    public function forUpload(Upload $upload): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $upload->user_id,
            'source_id' => $upload->id,
            'source_type' => Upload::class,
            'title' => $upload->ai_title ?? $upload->filename,
        ]);
    }

    /**
     * State: pending
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AudioCast::STATUS_PENDING,
        ]);
    }

    /**
     * State: generating script
     */
    public function generatingScript(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AudioCast::STATUS_GENERATING_SCRIPT,
        ]);
    }

    /**
     * State: synthesizing
     */
    public function synthesizing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AudioCast::STATUS_SYNTHESIZING,
            'script_json' => $this->generateSampleScript(),
        ]);
    }

    /**
     * State: completed
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AudioCast::STATUS_COMPLETED,
            'file_path' => fake()->numberBetween(1, 100) . '/' . fake()->uuid() . '.mp3',
            'duration_seconds' => fake()->numberBetween(120, 600),
            'script_json' => $this->generateSampleScript(),
        ]);
    }

    /**
     * State: failed
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AudioCast::STATUS_FAILED,
            'error_message' => 'Failed to generate podcast: API error',
        ]);
    }

    /**
     * Generate sample dialogue script
     */
    private function generateSampleScript(): array
    {
        return [
            [
                'speaker' => 'A',
                'text' => 'Witamy w naszym podcaście! Dzisiaj porozmawiamy o ciekawym temacie.',
                'emotion' => 'excited',
            ],
            [
                'speaker' => 'B',
                'text' => 'Tak, nie mogę się doczekać! O czym dokładnie będziemy mówić?',
                'emotion' => 'curious',
            ],
            [
                'speaker' => 'A',
                'text' => 'Będziemy omawiać najnowsze trendy w technologii i ich wpływ na nasze życie.',
                'emotion' => 'neutral',
            ],
            [
                'speaker' => 'B',
                'text' => 'To brzmi fascynująco! Zacznijmy od podstaw.',
                'emotion' => 'excited',
            ],
        ];
    }
}
