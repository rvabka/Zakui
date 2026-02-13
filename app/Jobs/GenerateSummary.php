<?php

namespace App\Jobs;

use App\Models\Upload;
use App\Services\SummaryGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Job do generowania streszczenia w tle
 */
class GenerateSummary implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 2;  // Mniej prób niż OCR (API może być niestabilne)
    public $timeout = 120;  // 2 minuty (API może być wolne)
    public $backoff = [30, 60];  // Backoff między retry

    public Upload $upload;
    public string $type;

    /**
     * Create a new job instance.
     */
    public function __construct(Upload $upload, string $type = 'medium')
    {
        $this->upload = $upload;
        $this->type = $type;
    }

    /**
     * Execute the job.
     */
    public function handle(SummaryGeneratorService $generator): void
    {
        Log::info('Generating summary job started', [
            'upload_id' => $this->upload->id,
            'type' => $this->type,
            'attempt' => $this->attempts(),
        ]);

        try {
            // Sprawdź czy upload ma przetworzony tekst
            if (!$this->upload->processingJob || !$this->upload->processingJob->isCompleted()) {
                throw new \RuntimeException('Upload processing not completed yet');
            }

            // Generuj streszczenie
            $summary = $generator->generate($this->upload, $this->type);

            // Clear processing timestamp on success
            $this->upload->update(['summary_processing_at' => null]);

            Log::info('Summary generated successfully', [
                'upload_id' => $this->upload->id,
                'summary_id' => $summary->id,
                'word_count' => $summary->word_count,
            ]);

            // TODO: Wyślij powiadomienie do usera
            // $this->upload->user->notify(new SummaryGeneratedNotification($summary));

        } catch (Throwable $e) {
            Log::error('Summary generation failed', [
                'upload_id' => $this->upload->id,
                'type' => $this->type,
                'attempt' => $this->attempts(),
                'error' => $e->getMessage(),
            ]);

            // Re-throw = Laravel zrobi retry
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('Summary generation permanently failed', [
            'upload_id' => $this->upload->id,
            'type' => $this->type,
            'error' => $exception->getMessage(),
        ]);

        // Clear processing timestamp on failure
        $this->upload->update([
            'summary_processing_at' => null,
            'generate_summary' => false,
        ]);

        // TODO: Powiadom usera o błędzie
        // $this->upload->user->notify(new SummaryFailedNotification($this->upload));
    }
}