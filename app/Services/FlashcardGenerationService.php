<?php

namespace App\Services;

use App\Models\Upload;
use App\Models\Flashcard;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class FlashcardGenerationService
{
    public function __construct(
        protected GeminiService $gemini
    ) {}

    public function generateFromUpload(Upload $upload, int $count = 15): array
    {
        Log::info('Starting flashcard generation', [
            'upload_id' => $upload->id,
            'user_id' => $upload->user_id,
            'requested_count' => $count,
        ]);

        // ✅ Pobierz wyciągnięty tekst (dostosowane do Twojej struktury)
        $text = $this->getExtractedText($upload);

        $this->validateText($text);

        try {
            $flashcardsData = $this->gemini->generateFlashcards($text, $count);

            $created = $this->saveFlashcards($upload, $flashcardsData);

            Log::info('Flashcards generated successfully', [
                'upload_id' => $upload->id,
                'generated_count' => count($created),
            ]);

            return $created;

        } catch (\Exception $e) {
            Log::error('Flashcard generation failed', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw new \RuntimeException(
                "Failed to generate flashcards for upload {$upload->id}: " . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /**
     * ✅ Dostosowane do Twojej struktury z ProcessingJob
     */
    private function getExtractedText(Upload $upload): string
    {
        // Sprawdź czy upload ma relację processingJob
        if (!$upload->relationLoaded('processingJob')) {
            $upload->load('processingJob');
        }

        $processingJob = $upload->processingJob;

        if (!$processingJob) {
            throw new \RuntimeException("Upload {$upload->id} has no processing job");
        }

        if ($processingJob->status !== 'completed') {
            throw new \RuntimeException(
                "Upload {$upload->id} processing not completed (status: {$processingJob->status})"
            );
        }

        $text = $processingJob->extracted_text;

        if (empty($text)) {
            throw new \RuntimeException("Upload {$upload->id} has no extracted text");
        }

        return $text;
    }

    private function validateText(string $text): void
    {
        $wordCount = str_word_count($text);
        $minWords = 50;

        if ($wordCount < $minWords) {
            throw new \RuntimeException(
                "Text too short for flashcard generation. Has {$wordCount} words, needs at least {$minWords}."
            );
        }

        Log::debug('Text validation passed', [
            'word_count' => $wordCount,
            'char_count' => strlen($text),
        ]);
    }

    private function saveFlashcards(Upload $upload, array $flashcardsData): array
    {
        $created = [];

        DB::transaction(function () use ($upload, $flashcardsData, &$created) {
            $order = 1;

            foreach ($flashcardsData as $data) {
                $flashcard = Flashcard::create([
                    'user_id' => $upload->user_id,
                    'upload_id' => $upload->id,
                    'question' => $data['question'],
                    'answer' => $data['answer'],
                    'category' => $data['category'] ?? 'general',
                    'difficulty' => $data['difficulty'] ?? 'medium',
                    'order' => $order++,
                    'repetitions' => 0,
                    'easiness_factor' => 2.5,
                    'interval_days' => 0,
                    'next_review_at' => now(),
                ]);

                $created[] = $flashcard;
            }
        });

        return $created;
    }

    public function getUserStats(int $userId): array
    {
        $query = Flashcard::where('user_id', $userId);

        return [
            'total' => $query->count(),
            // Użyj whereDate dla spójności z isDue() i scopeDueForReview()
            'due_today' => (clone $query)->where(function($q) {
                $q->whereNull('next_review_at')
                  ->orWhereDate('next_review_at', '<=', now()->toDateString());
            })->count(),
            'mastered' => (clone $query)->where('repetitions', '>=', 5)->count(),
            'new' => (clone $query)->where('repetitions', 0)->count(),
            'by_difficulty' => [
                'easy' => (clone $query)->where('difficulty', 'easy')->count(),
                'medium' => (clone $query)->where('difficulty', 'medium')->count(),
                'hard' => (clone $query)->where('difficulty', 'hard')->count(),
            ],
            'by_category' => (clone $query)
                ->select('category', DB::raw('count(*) as count'))
                ->groupBy('category')
                ->pluck('count', 'category')
                ->toArray(),
        ];
    }

    public function hasFlashcards(Upload $upload): bool
    {
        return $upload->flashcards()->exists();
    }

    public function countFlashcards(Upload $upload): int
    {
        return $upload->flashcards()->count();
    }
}