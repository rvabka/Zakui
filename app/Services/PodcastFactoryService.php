<?php

namespace App\Services;

use App\Models\AudioCast;
use App\Models\Upload;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PodcastFactoryService
{
    public function __construct(
        protected GeminiService $gemini
    ) {}

    /**
     * Generate a podcast dialogue script from content
     *
     * @param string $content The source content to convert
     * @param array $options Additional options (voice styles, tone, etc.)
     * @return array The dialogue script as JSON array
     */
    public function generateScript(string $content, array $options = []): array
    {
        $startTime = microtime(true);

        Log::info('🎙️ Generating podcast script', [
            'content_length' => strlen($content),
            'options' => $options,
        ]);

        try {
            // Scale segment count based on content length for comprehensive coverage
            $contentLength = strlen($content);
            $baseSegments = $options['segment_count'] ?? 30;

            // For longer content, increase segments (roughly 1 segment per 500 chars)
            if ($contentLength > 5000) {
                $calculatedSegments = max($baseSegments, (int) ceil($contentLength / 500));
                $segmentCount = min($calculatedSegments, 60); // Cap at 60 segments
            } else {
                $segmentCount = $baseSegments;
            }

            $script = $this->gemini->generatePodcastScript($content, $segmentCount);

            $processingTime = round((microtime(true) - $startTime), 2);

            Log::info('✅ Podcast script generated', [
                'segments_count' => count($script),
                'processing_time' => $processingTime . 's',
            ]);

            return [
                'script' => $this->normalizeScript($script),
                'metadata' => [
                    'segments_count' => count($script),
                    'processing_time' => $processingTime,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('❌ Podcast script generation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Normalize script from GeminiService format to PodcastFactory format
     */
    private function normalizeScript(array $script): array
    {
        $normalized = [];
        foreach ($script as $segment) {
            // Map "Host A"/"Host B" to "A"/"B" format
            $speaker = $segment['speaker'];
            if (str_contains($speaker, 'A') || str_contains($speaker, 'Anna')) {
                $speaker = 'A';
            } elseif (str_contains($speaker, 'B') || str_contains($speaker, 'Bartek')) {
                $speaker = 'B';
            } else {
                $speaker = strtoupper(substr($speaker, 0, 1));
            }

            $normalized[] = [
                'speaker' => $speaker,
                'text' => trim($segment['text']),
                'emotion' => $segment['emotion'] ?? 'neutral',
            ];
        }
        return $normalized;
    }

    /**
     * Build the prompt for script generation
     */
    private function buildScriptPrompt(string $content, array $options = []): string
    {
        $tone = $options['tone'] ?? 'educational';
        $duration = $options['target_duration'] ?? '5-7 minutes';
        $language = $options['language'] ?? 'Polish';

        return <<<PROMPT
Jesteś ekspertem w tworzeniu angażujących podcastów edukacyjnych.

ZADANIE:
Przekształć poniższy tekst w naturalną rozmowę dwóch osób (Speaker A i Speaker B) w formie podcastu.

WYMAGANIA:
1. Speaker A: Prowadzący/ekspert - wyjaśnia główne koncepcje, zadaje pytania retoryczne
2. Speaker B: Ciekawski współprowadzący - zadaje pytania, prosi o wyjaśnienia, dodaje komentarze
3. Ton: {$tone}, przyjazny, angażujący
4. Język: {$language}
5. Docelowy czas: {$duration}
6. Zachowaj WSZYSTKIE kluczowe informacje z oryginalnego tekstu
7. Dodaj naturalne przejścia między tematami
8. Włącz elementy storytellingu gdzie to możliwe

FORMAT ODPOWIEDZI:
Zwróć TYLKO tablicę JSON bez żadnego dodatkowego tekstu.

STRUKTURA:
[
  {
    "speaker": "A",
    "text": "Treść wypowiedzi osoby A",
    "emotion": "neutral|excited|curious|thoughtful"
  },
  {
    "speaker": "B",
    "text": "Treść wypowiedzi osoby B",
    "emotion": "neutral|excited|curious|thoughtful"
  }
]

PRZYKŁADOWE OTWARCIE:
Speaker A: "Cześć! Dzisiaj porozmawiamy o naprawdę fascynującym temacie..."
Speaker B: "O tak! Już nie mogę się doczekać. O czym dokładnie?"

TEKST DO PRZEKSZTAŁCENIA:
---
{$content}
---

WYGENERUJ DIALOG:
PROMPT;
    }

    /**
     * Parse the script response from Gemini
     */
    private function parseScriptResponse(string $response): array
    {
        // Clean markdown code blocks if present
        $cleaned = preg_replace('/```json\s*|\s*```/', '', $response);
        $cleaned = trim($cleaned);

        Log::debug('🔍 Parsing podcast script response', [
            'raw_length' => strlen($response),
            'cleaned' => substr($cleaned, 0, 500),
        ]);

        try {
            $script = json_decode($cleaned, true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($script)) {
                throw new \RuntimeException('Script is not a valid array');
            }

            // Validate and normalize each segment
            $validatedScript = [];
            foreach ($script as $index => $segment) {
                if ($this->validateScriptSegment($segment)) {
                    $validatedScript[] = [
                        'speaker' => strtoupper($segment['speaker']),
                        'text' => trim($segment['text']),
                        'emotion' => $segment['emotion'] ?? 'neutral',
                    ];
                } else {
                    Log::warning('⚠️ Invalid script segment skipped', [
                        'index' => $index,
                        'segment' => $segment,
                    ]);
                }
            }

            if (empty($validatedScript)) {
                throw new \RuntimeException('No valid script segments found');
            }

            return $validatedScript;
        } catch (\JsonException $e) {
            Log::error('❌ Failed to parse podcast script JSON', [
                'error' => $e->getMessage(),
                'response' => substr($cleaned, 0, 1000),
            ]);
            throw new \RuntimeException('Failed to parse podcast script: ' . $e->getMessage());
        }
    }

    /**
     * Validate a single script segment
     */
    private function validateScriptSegment(mixed $segment): bool
    {
        if (!is_array($segment)) {
            return false;
        }

        if (!isset($segment['speaker']) || !in_array(strtoupper($segment['speaker']), ['A', 'B'])) {
            return false;
        }

        if (!isset($segment['text']) || strlen(trim($segment['text'])) < 5) {
            return false;
        }

        return true;
    }

    /**
     * Synthesize audio from script using Edge TTS (free Microsoft TTS)
     *
     * @param array $script The dialogue script
     * @param AudioCast $audioCast The audio cast model
     * @param array $options TTS options (voices, speed, etc.)
     * @return array Result with file path and duration
     */
    public function synthesizeAudio(array $script, AudioCast $audioCast, array $options = []): array
    {
        Log::info('🔊 Starting audio synthesis with Edge TTS', [
            'audio_cast_id' => $audioCast->id,
            'segments_count' => count($script),
        ]);

        $disk = Storage::disk('podcasts');
        $relativePath = $audioCast->user_id . '/' . $audioCast->id . '.mp3';
        $absolutePath = $disk->path($relativePath);

        // Ensure directory exists
        $directory = dirname($relativePath);
        if (!$disk->exists($directory)) {
            $disk->makeDirectory($directory);
        }

        try {
            // Prepare input for Python script
            $inputData = [
                'script' => $script,
                'output_path' => $absolutePath,
            ];

            // Path to Python TTS script
            $scriptPath = base_path('scripts/tts_synthesize.py');

            if (!file_exists($scriptPath)) {
                throw new \RuntimeException('TTS script not found: ' . $scriptPath);
            }

            // Execute Python script
            $process = proc_open(
                'python3 ' . escapeshellarg($scriptPath),
                [
                    0 => ['pipe', 'r'],  // stdin
                    1 => ['pipe', 'w'],  // stdout
                    2 => ['pipe', 'w'],  // stderr
                ],
                $pipes
            );

            if (!is_resource($process)) {
                throw new \RuntimeException('Failed to start TTS process');
            }

            // Write input to stdin
            fwrite($pipes[0], json_encode($inputData));
            fclose($pipes[0]);

            // Read output
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);

            $exitCode = proc_close($process);

            Log::debug('🐍 TTS Python script output', [
                'exit_code' => $exitCode,
                'stdout' => $stdout,
                'stderr' => $stderr,
            ]);

            if ($exitCode !== 0) {
                Log::error('❌ TTS synthesis failed', [
                    'exit_code' => $exitCode,
                    'stderr' => $stderr,
                    'stdout' => $stdout,
                ]);

                // Fallback to placeholder
                return $this->createPlaceholderAudio($script, $audioCast, $relativePath, $disk);
            }

            // Parse result
            $result = json_decode($stdout, true);

            if (!$result || !isset($result['success']) || !$result['success']) {
                Log::error('❌ TTS returned error', [
                    'result' => $result,
                ]);
                return $this->createPlaceholderAudio($script, $audioCast, $relativePath, $disk);
            }

            Log::info('✅ Audio synthesis completed', [
                'audio_cast_id' => $audioCast->id,
                'duration_seconds' => $result['duration_seconds'],
                'file_path' => $relativePath,
                'has_timestamps' => !empty($result['script_with_timestamps']),
            ]);

            return [
                'file_path' => $relativePath,
                'duration_seconds' => $result['duration_seconds'],
                'script_with_timestamps' => $result['script_with_timestamps'] ?? null,
                'metadata' => [
                    'tts_provider' => 'edge-tts',
                    'voices' => $result['voices'] ?? [],
                    'segments_count' => $result['segments_count'] ?? count($script),
                ],
            ];

        } catch (\Exception $e) {
            Log::error('❌ TTS synthesis exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->createPlaceholderAudio($script, $audioCast, $relativePath, $disk);
        }
    }

    /**
     * Create placeholder audio when TTS fails
     */
    private function createPlaceholderAudio(array $script, AudioCast $audioCast, string $relativePath, $disk): array
    {
        Log::warning('⚠️ Creating placeholder audio (TTS failed)', [
            'audio_cast_id' => $audioCast->id,
        ]);

        $mockDuration = $this->estimateDuration($script);

        // Create a minimal silent MP3 placeholder
        $silentMp3 = base64_decode(
            '//uQxAAAAAANIAAAAAExBTUUzLjEwMFVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVVV'
        );
        $disk->put($relativePath, $silentMp3);

        return [
            'file_path' => $relativePath,
            'duration_seconds' => $mockDuration,
            'metadata' => [
                'tts_provider' => 'placeholder',
                'note' => 'TTS synthesis failed - placeholder file created',
            ],
        ];
    }

    /**
     * Estimate audio duration from script
     */
    private function estimateDuration(array $script): int
    {
        // Average speaking rate: ~150 words per minute
        $totalWords = 0;
        foreach ($script as $segment) {
            $totalWords += str_word_count($segment['text']);
        }

        // Convert to seconds (150 wpm = 2.5 words per second)
        $durationSeconds = (int) ceil($totalWords / 2.5);

        // Add 10% for pauses and transitions
        return (int) ceil($durationSeconds * 1.1);
    }

    /**
     * Create a new AudioCast from an Upload
     */
    public function createFromUpload(Upload $upload): AudioCast
    {
        return AudioCast::create([
            'user_id' => $upload->user_id,
            'title' => $upload->ai_title ?? $upload->filename,
            'source_id' => $upload->id,
            'source_type' => Upload::class,
            'status' => AudioCast::STATUS_PENDING,
            'metadata' => [
                'source_filename' => $upload->original_name,
                'source_mime_type' => $upload->mime_type,
            ],
        ]);
    }

    /**
     * Get content from source for script generation
     */
    public function getSourceContent(AudioCast $audioCast): string
    {
        $source = $audioCast->source;

        if ($source instanceof Upload) {
            // Get text from processing job or summary
            $processingJob = $source->processingJob;

            if ($processingJob && $processingJob->isCompleted()) {
                return $processingJob->extracted_text ?? '';
            }

            // Fallback: try to get text from first summary
            $summary = $source->summaries()->first();
            if ($summary) {
                return $summary->content ?? '';
            }
        }

        throw new \RuntimeException('Unable to extract content from source');
    }
}
