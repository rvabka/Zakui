<?php

namespace App\Jobs;

use App\Models\Quiz;
use App\Models\Upload;
use App\Services\GeminiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateQuiz implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 2;
    public $timeout = 180;

    public function __construct(
        public Upload $upload,
        public int $questionCount = 10
    ) {}

    public function handle(GeminiService $gemini): void
    {
        Log::info('📝 Starting quiz generation job', [
            'upload_id' => $this->upload->id,
            'user_id' => $this->upload->user_id,
            'question_count' => $this->questionCount,
            'attempt' => $this->attempts(),
        ]);

        try {
            // Sprawdź czy ProcessingJob istnieje i jest completed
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

            // Refresh the upload model to get fresh state after controller deleted old quizzes
            $this->upload->refresh();

            // Pobierz tekst
            $text = $processingJob->extracted_text;

            if (empty($text)) {
                Log::warning('No extracted text available', [
                    'upload_id' => $this->upload->id,
                ]);
                return;
            }

            // Wygeneruj pytania przez AI
            $questions = $gemini->generateQuiz($text, $this->questionCount);

            // Utwórz quiz
            $quiz = Quiz::create([
                'upload_id' => $this->upload->id,
                'user_id' => $this->upload->user_id,
                'title' => 'Quiz: ' . ($this->upload->ai_title ?? $this->upload->original_name),
                'description' => 'Quiz wygenerowany automatycznie z materiału.',
                'questions' => $questions,
                'status' => 'draft',
                'show_correct_answers' => true,
                'passing_score' => 60,
            ]);

            Log::info('✅ Quiz generation job completed', [
                'upload_id' => $this->upload->id,
                'quiz_id' => $quiz->id,
                'questions_count' => count($questions),
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Quiz generation job failed', [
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
        Log::error('❌ Quiz generation job failed permanently', [
            'upload_id' => $this->upload->id,
            'user_id' => $this->upload->user_id,
            'error' => $exception->getMessage(),
        ]);

        // Clear generation flag on failure to prevent stuck state
        $this->upload->update(['generate_quiz' => false]);
    }
}
