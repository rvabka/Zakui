<?php

namespace App\Jobs;

use App\Models\Upload;
use App\Models\ProcessingJob;
use App\Services\TextExtractionService;
use App\Services\GeminiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessUploadedFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 300;
    public $backoff = [10, 30, 60];

    public Upload $upload;

    public function __construct(Upload $upload)
    {
        $this->upload = $upload;
    }

    public function handle(
        TextExtractionService $extractor,
        GeminiService $gemini
    ): void {
        Log::info('🚀 Processing upload started', [
            'upload_id' => $this->upload->id,
            'filename' => $this->upload->original_name,
            'attempt' => $this->attempts(),
        ]);

        // ✅ ZMIANA: updateOrCreate zamiast create (rozwiązuje duplicate key!)
        $processingJob = ProcessingJob::updateOrCreate(
            ['upload_id' => $this->upload->id], // WHERE clause
            [
                'status' => 'processing',
                'started_at' => now(),
                'attempts' => $this->attempts(),
            ]
        );

        $this->upload->update(['status' => 'processing']);

        try {
            $startTime = microtime(true);

            // 1️⃣ Ekstrakcja tekstu
            $result = $extractor->extract($this->upload);

            if (!isset($result['text']) || empty($result['text'])) {
                throw new \RuntimeException('No text extracted from file');
            }

            if (!$extractor->validateText($result['text'])) {
                throw new \RuntimeException('Extracted text is too short (min 50 chars)');
            }

            $extractedText = $result['text'];
            $processingTime = round(microtime(true) - $startTime, 2);

            Log::info('📄 Text extraction successful', [
                'upload_id' => $this->upload->id,
                'text_length' => strlen($extractedText),
                'processing_time' => $processingTime . 's',
            ]);

            // 2️⃣ Generowanie AI title (z try-catch dla fallback)
            try {
                Log::info('🤖 Generating AI title', [
                    'upload_id' => $this->upload->id,
                ]);

                $previewText = mb_substr($extractedText, 0, 2000);
                $titleData = $gemini->generateTitleAndCategories($previewText);

                $existingCategories = $this->upload->categories ?? [];
                $allCategories = array_unique(array_merge(
                    $existingCategories,
                    $titleData['categories']
                ));

                $this->upload->update([
                    'ai_title' => $titleData['title'],
                    'categories' => $allCategories,
                ]);

                Log::info('✅ AI title generated', [
                    'upload_id' => $this->upload->id,
                    'title' => $titleData['title'],
                ]);

            } catch (\Exception $e) {
                Log::warning('⚠️ AI title generation failed, using fallback', [
                    'upload_id' => $this->upload->id,
                    'error' => $e->getMessage(),
                ]);

                // Fallback: użyj nazwy pliku
                $fallbackTitle = $this->generateFallbackTitle($this->upload->original_name);
                $this->upload->update(['ai_title' => $fallbackTitle]);
            }

            // 3️⃣ Zapisz wyekstraktowany tekst
            $processingJob->update([
                'status' => 'completed',
                'extracted_text' => $extractedText,
                'ocr_metadata' => $result['metadata'] ?? [],
                'processing_time' => $processingTime,
                'completed_at' => now(),
            ]);

            // 4️⃣ Dispatch innych jobów
            if ($this->upload->generate_summary) {
                $summaryType = $this->upload->metadata['summary_type'] ?? 'medium';
                Log::info('📝 Dispatching summary generation', [
                    'upload_id' => $this->upload->id,
                ]);
                \App\Jobs\GenerateSummary::dispatch($this->upload, $summaryType);
            }

            if ($this->upload->generate_flashcards) {
                Log::info('🎴 Dispatching flashcard generation', [
                    'upload_id' => $this->upload->id,
                ]);
                \App\Jobs\GenerateFlashcards::dispatch($this->upload)
                    ->delay(now()->addSeconds(10));
            }

            if ($this->upload->generate_quiz) {
                $questionCount = $this->upload->metadata['quiz_question_count'] ?? 10;
                Log::info('📝 Dispatching quiz generation', [
                    'upload_id' => $this->upload->id,
                    'question_count' => $questionCount,
                ]);
                \App\Jobs\GenerateQuiz::dispatch($this->upload, $questionCount)
                    ->delay(now()->addSeconds(15));
            }

            // 5️⃣ Finalizacja
            $this->upload->update(['status' => 'completed']);

            Log::info('✅ Processing completed', [
                'upload_id' => $this->upload->id,
                'total_time' => round(microtime(true) - $startTime, 2) . 's',
            ]);

        } catch (Throwable $e) {
            Log::error('❌ Processing failed', [
                'upload_id' => $this->upload->id,
                'attempt' => $this->attempts(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $processingJob->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'error_details' => [
                    'exception' => get_class($e),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ],
                'completed_at' => now(),
            ]);

            $this->upload->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e; // Re-throw dla retry
        }
    }

    private function generateFallbackTitle(string $filename): string
    {
        $title = pathinfo($filename, PATHINFO_FILENAME);
        $title = str_replace(['_', '-'], ' ', $title);
        $title = ucwords($title);
        return mb_substr($title, 0, 100);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('❌ Processing permanently failed', [
            'upload_id' => $this->upload->id,
            'error' => $exception->getMessage(),
        ]);

        $this->upload->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);
    }
}