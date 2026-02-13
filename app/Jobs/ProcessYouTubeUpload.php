<?php

namespace App\Jobs;

use App\Models\Upload;
use App\Models\ProcessingJob;
use App\Services\YouTubeService;
use App\Services\GeminiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessYouTubeUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 600; // 10 minutes (transcription can take time)
    public $backoff = [30, 60, 120];

    public Upload $upload;

    public function __construct(Upload $upload)
    {
        $this->upload = $upload;
    }

    public function handle(
        YouTubeService $youtube,
        GeminiService $gemini
    ): void {
        Log::info('🎬 Processing YouTube upload started', [
            'upload_id' => $this->upload->id,
            'video_id' => $this->upload->youtube_video_id,
            'attempt' => $this->attempts(),
        ]);

        // Create or update processing job record
        $processingJob = ProcessingJob::updateOrCreate(
            ['upload_id' => $this->upload->id],
            [
                'status' => 'processing',
                'started_at' => now(),
                'attempts' => $this->attempts(),
            ]
        );

        $this->upload->update(['status' => 'processing']);

        try {
            $startTime = microtime(true);

            // 1️⃣ Extract transcription from YouTube
            Log::info('📝 Extracting YouTube transcription', [
                'upload_id' => $this->upload->id,
                'video_id' => $this->upload->youtube_video_id,
            ]);

            $transcription = $youtube->extractTranscription($this->upload->youtube_url);

            if (empty($transcription['text'])) {
                throw new \RuntimeException('No transcription available for this video');
            }

            $extractedText = $transcription['text'];
            $processingTime = round(microtime(true) - $startTime, 2);

            Log::info('✅ YouTube transcription extracted', [
                'upload_id' => $this->upload->id,
                'text_length' => strlen($extractedText),
                'word_count' => $transcription['word_count'],
                'processing_time' => $processingTime . 's',
            ]);

            // 2️⃣ Store the transcription text
            $this->upload->update([
                'content_text' => $extractedText,
            ]);

            // 3️⃣ Generate AI title and categories (optional enhancement)
            try {
                Log::info('🤖 Generating AI title for YouTube', [
                    'upload_id' => $this->upload->id,
                ]);

                $previewText = mb_substr($extractedText, 0, 2000);
                $titleData = $gemini->generateTitleAndCategories($previewText);

                // Use AI title if it's better, otherwise keep video title
                $aiTitle = $titleData['title'];
                if (strlen($aiTitle) > 10 && strlen($aiTitle) < strlen($this->upload->ai_title)) {
                    // AI title is shorter and cleaner
                    $this->upload->update([
                        'ai_title' => $aiTitle,
                    ]);
                }

                // Always update categories
                $this->upload->update([
                    'categories' => $titleData['categories'],
                ]);

                Log::info('✅ AI title generated for YouTube', [
                    'upload_id' => $this->upload->id,
                    'categories' => $titleData['categories'],
                ]);

            } catch (\Exception $e) {
                Log::warning('⚠️ AI title generation failed for YouTube', [
                    'upload_id' => $this->upload->id,
                    'error' => $e->getMessage(),
                ]);
                // Continue without AI enhancement - we have video title
            }

            // 4️⃣ Update processing job
            $processingJob->update([
                'status' => 'completed',
                'extracted_text' => $extractedText,
                'ocr_metadata' => [
                    'source' => 'youtube',
                    'video_id' => $this->upload->youtube_video_id,
                    'word_count' => $transcription['word_count'],
                    'language' => $transcription['language'] ?? 'unknown',
                ],
                'processing_time' => $processingTime,
                'completed_at' => now(),
            ]);

            // 5️⃣ Dispatch generation jobs (same as file uploads)
            if ($this->upload->generate_summary) {
                $summaryType = $this->upload->metadata['summary_type'] ?? 'medium';
                Log::info('📝 Dispatching summary generation for YouTube', [
                    'upload_id' => $this->upload->id,
                ]);
                GenerateSummary::dispatch($this->upload, $summaryType);
            }

            if ($this->upload->generate_flashcards) {
                Log::info('🎴 Dispatching flashcard generation for YouTube', [
                    'upload_id' => $this->upload->id,
                ]);
                GenerateFlashcards::dispatch($this->upload)
                    ->delay(now()->addSeconds(10));
            }

            if ($this->upload->generate_quiz) {
                $questionCount = $this->upload->metadata['quiz_question_count'] ?? 10;
                Log::info('📝 Dispatching quiz generation for YouTube', [
                    'upload_id' => $this->upload->id,
                    'question_count' => $questionCount,
                ]);
                GenerateQuiz::dispatch($this->upload, $questionCount)
                    ->delay(now()->addSeconds(15));
            }

            if ($this->upload->generate_podcast) {
                Log::info('🎙️ Dispatching podcast generation for YouTube', [
                    'upload_id' => $this->upload->id,
                ]);
                GeneratePodcastJob::dispatch($this->upload)
                    ->delay(now()->addSeconds(20));
            }

            // 6️⃣ Mark upload as completed
            $this->upload->update(['status' => 'completed']);

            Log::info('🎉 YouTube upload processing completed', [
                'upload_id' => $this->upload->id,
                'video_id' => $this->upload->youtube_video_id,
                'total_time' => round(microtime(true) - $startTime, 2) . 's',
            ]);

        } catch (\Exception $e) {
            $this->handleFailure($e, $processingJob);
            throw $e;
        }
    }

    /**
     * Handle job failure
     */
    public function failed(Throwable $exception): void
    {
        Log::error('❌ YouTube upload job failed permanently', [
            'upload_id' => $this->upload->id,
            'video_id' => $this->upload->youtube_video_id,
            'error' => $exception->getMessage(),
        ]);

        $this->upload->update(['status' => 'failed']);

        ProcessingJob::where('upload_id', $this->upload->id)
            ->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'completed_at' => now(),
            ]);
    }

    /**
     * Handle failure during processing
     */
    private function handleFailure(\Exception $e, ProcessingJob $processingJob): void
    {
        Log::error('❌ YouTube processing error', [
            'upload_id' => $this->upload->id,
            'video_id' => $this->upload->youtube_video_id,
            'error' => $e->getMessage(),
            'attempt' => $this->attempts(),
        ]);

        if ($this->attempts() >= $this->tries) {
            $this->upload->update(['status' => 'failed']);

            $processingJob->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);
        }
    }
}
