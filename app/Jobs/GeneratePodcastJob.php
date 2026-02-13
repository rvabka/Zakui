<?php

namespace App\Jobs;

use App\Models\AudioCast;
use App\Models\Upload;
use App\Services\PodcastFactoryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Job to generate podcast audio from uploaded content
 */
class GeneratePodcastJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300; // 5 minutes
    public array $backoff = [60, 120];

    public function __construct(
        public Upload $upload,
        public array $options = []
    ) {}

    /**
     * Execute the job.
     */
    public function handle(PodcastFactoryService $podcastService): void
    {
        Log::info('🎙️ GeneratePodcastJob started', [
            'upload_id' => $this->upload->id,
            'attempt' => $this->attempts(),
        ]);

        try {
            // Check if upload processing is completed
            if (!$this->upload->processingJob || !$this->upload->processingJob->isCompleted()) {
                // Retry later if still processing
                $this->release(30);

                Log::info('⏳ Upload still processing, retrying later', [
                    'upload_id' => $this->upload->id,
                ]);
                return;
            }

            // Create AudioCast record
            $audioCast = $podcastService->createFromUpload($this->upload);

            Log::info('📝 AudioCast created', [
                'audio_cast_id' => $audioCast->id,
                'upload_id' => $this->upload->id,
            ]);

            // Step 1: Generate script
            $audioCast->markAsGeneratingScript();

            $content = $podcastService->getSourceContent($audioCast);

            if (empty($content)) {
                throw new \RuntimeException('No content available for podcast generation');
            }

            $scriptResult = $podcastService->generateScript($content, $this->options);

            // Save script to AudioCast
            $audioCast->update([
                'script_json' => $scriptResult['script'],
                'metadata' => array_merge(
                    $audioCast->metadata ?? [],
                    ['script_metadata' => $scriptResult['metadata']]
                ),
            ]);

            Log::info('✅ Script generated', [
                'audio_cast_id' => $audioCast->id,
                'segments_count' => count($scriptResult['script']),
            ]);

            // Step 2: Synthesize audio (placeholder for now)
            $audioCast->markAsSynthesizing();

            $audioResult = $podcastService->synthesizeAudio(
                $scriptResult['script'],
                $audioCast,
                $this->options
            );

            // Update script_json with actual timestamps from TTS synthesis
            if (!empty($audioResult['script_with_timestamps'])) {
                $audioCast->update([
                    'script_json' => $audioResult['script_with_timestamps'],
                ]);
            }

            // Mark as completed
            $audioCast->markAsCompleted(
                $audioResult['file_path'],
                $audioResult['duration_seconds']
            );

            Log::info('✅ GeneratePodcastJob completed', [
                'audio_cast_id' => $audioCast->id,
                'upload_id' => $this->upload->id,
                'duration' => $audioResult['duration_seconds'],
            ]);

            // TODO: Notify user
            // $this->upload->user->notify(new PodcastReadyNotification($audioCast));

        } catch (Throwable $e) {
            Log::error('❌ GeneratePodcastJob failed', [
                'upload_id' => $this->upload->id,
                'attempt' => $this->attempts(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Mark as failed if AudioCast exists
            if (isset($audioCast)) {
                $audioCast->markAsFailed($e->getMessage());
            }

            throw $e;
        }
    }

    /**
     * Handle job failure after all retries exhausted.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('❌ GeneratePodcastJob permanently failed', [
            'upload_id' => $this->upload->id,
            'error' => $exception->getMessage(),
        ]);

        // TODO: Notify user about failure
        // $this->upload->user->notify(new PodcastFailedNotification($this->upload));
    }
}
