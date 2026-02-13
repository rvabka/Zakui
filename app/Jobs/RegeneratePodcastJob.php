<?php

namespace App\Jobs;

use App\Models\AudioCast;
use App\Services\PodcastFactoryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Job to regenerate podcast audio from existing AudioCast
 */
class RegeneratePodcastJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300; // 5 minutes
    public array $backoff = [60, 120];

    public function __construct(
        public AudioCast $audioCast,
        public array $options = []
    ) {}

    /**
     * Execute the job.
     */
    public function handle(PodcastFactoryService $podcastService): void
    {
        Log::info('🎙️ RegeneratePodcastJob started', [
            'audio_cast_id' => $this->audioCast->id,
            'attempt' => $this->attempts(),
        ]);

        try {
            // Step 1: Generate script (or use existing if available)
            $this->audioCast->markAsGeneratingScript();

            $content = $podcastService->getSourceContent($this->audioCast);

            if (empty($content)) {
                throw new \RuntimeException('No content available for podcast generation');
            }

            $scriptResult = $podcastService->generateScript($content, $this->options);

            // Save script to AudioCast
            $this->audioCast->update([
                'script_json' => $scriptResult['script'],
                'metadata' => array_merge(
                    $this->audioCast->metadata ?? [],
                    ['script_metadata' => $scriptResult['metadata']]
                ),
            ]);

            Log::info('✅ Script generated', [
                'audio_cast_id' => $this->audioCast->id,
                'segments_count' => count($scriptResult['script']),
            ]);

            // Step 2: Synthesize audio
            $this->audioCast->markAsSynthesizing();

            $audioResult = $podcastService->synthesizeAudio(
                $scriptResult['script'],
                $this->audioCast,
                $this->options
            );

            // Update script_json with actual timestamps from TTS synthesis
            if (!empty($audioResult['script_with_timestamps'])) {
                $this->audioCast->update([
                    'script_json' => $audioResult['script_with_timestamps'],
                ]);
            }

            // Mark as completed
            $this->audioCast->markAsCompleted(
                $audioResult['file_path'],
                $audioResult['duration_seconds']
            );

            Log::info('✅ RegeneratePodcastJob completed', [
                'audio_cast_id' => $this->audioCast->id,
                'duration' => $audioResult['duration_seconds'],
            ]);

        } catch (Throwable $e) {
            Log::error('❌ RegeneratePodcastJob failed', [
                'audio_cast_id' => $this->audioCast->id,
                'attempt' => $this->attempts(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->audioCast->markAsFailed($e->getMessage());

            throw $e;
        }
    }

    /**
     * Handle job failure after all retries exhausted.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('❌ RegeneratePodcastJob permanently failed', [
            'audio_cast_id' => $this->audioCast->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
