<?php
// filepath: app/Jobs/GenerateFlashcards.php

namespace App\Jobs;

use App\Models\Upload;
use App\Services\FlashcardGenerationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateFlashcards implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 2;
    public $timeout = 180;

    public function __construct(
        public Upload $upload,
        public int $count = 15
    ) {}

    public function handle(FlashcardGenerationService $service): void
    {
        Log::info('Starting flashcard generation job', [
            'upload_id' => $this->upload->id,
            'user_id' => $this->upload->user_id,
            'count' => $this->count,
            'attempt' => $this->attempts(),
        ]);

        try {
            // ✅ Sprawdź czy ProcessingJob istnieje i jest completed
            // (dostosowane do Twojej struktury)
            $processingJob = $this->upload->processingJob;

            if (!$processingJob) {
                Log::warning('Upload has no processing job', [
                    'upload_id' => $this->upload->id,
                ]);
                return;
            }

            if ($processingJob->status !== 'completed') {
                Log::warning('Upload processing not completed', [
                    'upload_id' => $this->upload->id,
                    'status' => $processingJob->status,
                ]);
                return;
            }

            // ✅ Sprawdź czy już ma fiszki (nie duplikujemy)
            if ($service->hasFlashcards($this->upload)) {
                $existingCount = $service->countFlashcards($this->upload);

                Log::info('Upload already has flashcards, skipping', [
                    'upload_id' => $this->upload->id,
                    'existing_count' => $existingCount,
                ]);

                return;
            }

            // ✅ Wygeneruj fiszki
            $flashcards = $service->generateFromUpload($this->upload, $this->count);

            // Clear processing timestamp on success
            $this->upload->update(['flashcards_processing_at' => null]);

            Log::info('Flashcard generation job completed', [
                'upload_id' => $this->upload->id,
                'generated_count' => count($flashcards),
            ]);

        } catch (\Exception $e) {
            Log::error('Flashcard generation job failed', [
                'upload_id' => $this->upload->id,
                'attempt' => $this->attempts(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Flashcard generation job failed permanently', [
            'upload_id' => $this->upload->id,
            'user_id' => $this->upload->user_id,
            'error' => $exception->getMessage(),
        ]);

        // Clear processing timestamp on failure
        $this->upload->update([
            'flashcards_processing_at' => null,
            'generate_flashcards' => false,
        ]);
    }
}