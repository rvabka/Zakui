<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * GeminiService - Production-ready AI service with cost optimization
 *
 * Features:
 * - Dynamic model selection (Flash for speed/cost, Pro for creativity)
 * - JSON mode for structured responses
 * - Comprehensive logging and error handling
 */
class GeminiService
{
    private string $apiKey;
    private string $baseUrl;
    private array $models;
    private string $defaultModel;

    /**
     * Task type constants for model selection
     */
    private const TASK_FLASHCARDS = 'flashcards';
    private const TASK_QUIZ = 'quiz';
    private const TASK_TITLE = 'title';
    private const TASK_SUMMARY_SIMPLE = 'summary_simple';
    private const TASK_SUMMARY_DETAILED = 'summary_detailed';
    private const TASK_PODCAST = 'podcast';
    private const TASK_OCR = 'ocr';

    /**
     * Model type constants
     */
    private const MODEL_FLASH = 'flash';
    private const MODEL_PRO = 'pro';

    /**
     * Task to model mapping - Cost optimization strategy
     */
    private const TASK_MODEL_MAP = [
        self::TASK_FLASHCARDS => self::MODEL_FLASH,
        self::TASK_QUIZ => self::MODEL_FLASH,
        self::TASK_TITLE => self::MODEL_FLASH,
        self::TASK_SUMMARY_SIMPLE => self::MODEL_FLASH,
        self::TASK_SUMMARY_DETAILED => self::MODEL_PRO,
        self::TASK_PODCAST => self::MODEL_PRO,
        self::TASK_OCR => self::MODEL_FLASH,
    ];

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
        $this->baseUrl = config('services.gemini.base_url');
        $this->models = config('services.gemini.models', [
            'flash' => 'gemini-2.5-flash',
            'pro' => 'gemini-2.5-pro',
        ]);
        $this->defaultModel = config('services.gemini.default_model', 'gemini-2.5-flash');

        if (empty($this->apiKey)) {
            throw new \RuntimeException('Gemini API key not configured');
        }

        Log::info('🔧 GeminiService initialized', [
            'models' => $this->models,
            'base_url' => $this->baseUrl,
        ]);
    }

    /**
     * Get the appropriate model for a given task type
     */
    private function getModelForTask(string $task): string
    {
        $modelType = self::TASK_MODEL_MAP[$task] ?? self::MODEL_FLASH;
        return $this->models[$modelType] ?? $this->defaultModel;
    }

    /**
     * Build API URL for a specific model and action
     */
    private function buildUrl(string $model, string $action = 'generateContent'): string
    {
        return "{$this->baseUrl}/models/{$model}:{$action}?key={$this->apiKey}";
    }

    /**
     * Get safety settings (permissive for educational content)
     */
    private function getSafetySettings(): array
    {
        return [
            ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_NONE'],
            ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_NONE'],
            ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_NONE'],
            ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_NONE'],
        ];
    }

    /**
     * Build personalized system instruction based on user profile
     *
     * Maps user preferences to appropriate AI prompt style
     */
    private function buildSystemInstruction(?array $userProfile): string
    {
        if (empty($userProfile)) {
            return config('onboarding.prompt_styles.default',
                'Jesteś przyjaznym ekspertem. Pisz angażująco, zaczynając od "Słuchaj, najważniejsze jest...". Używaj dynamicznego języka.'
            );
        }

        $tone = $userProfile['tone'] ?? 'casual';
        $time = $userProfile['time'] ?? 'rush';
        $attitude = $userProfile['attitude'] ?? 'curiosity';
        $format = $userProfile['format'] ?? 'bullets';

        // Build base style from tone + time combination
        $styleKey = "{$tone}_{$time}";
        $baseStyle = config("onboarding.prompt_styles.{$styleKey}")
            ?? config("onboarding.prompt_styles.{$tone}_rush")
            ?? config('onboarding.prompt_styles.default');

        // Add attitude modifier
        $attitudeModifier = config("onboarding.attitude_modifiers.{$attitude}", '');

        // Add format modifier
        $formatModifier = config("onboarding.format_modifiers.{$format}", '');

        // Combine all parts
        $instruction = $baseStyle;

        if (!empty($attitudeModifier)) {
            $instruction .= ' ' . $attitudeModifier;
        }

        if (!empty($formatModifier)) {
            $instruction .= ' ' . $formatModifier;
        }

        Log::debug('🎭 Built system instruction for user profile', [
            'tone' => $tone,
            'time' => $time,
            'attitude' => $attitude,
            'format' => $format,
            'instruction_length' => strlen($instruction),
        ]);

        return $instruction;
    }

    /**
     * OCR from image using Gemini Vision
     */
    public function extractTextFromImage(string $imagePath): array
    {
        $startTime = microtime(true);
        $model = $this->getModelForTask(self::TASK_OCR);

        if (!file_exists($imagePath)) {
            throw new \RuntimeException("Image file not found: {$imagePath}");
        }

        $imageInfo = @getimagesize($imagePath);
        if ($imageInfo === false) {
            throw new \RuntimeException("Invalid image file: {$imagePath}");
        }

        Log::info('🖼️ Gemini Vision OCR request', [
            'model' => $model,
            'image' => basename($imagePath),
            'size' => filesize($imagePath),
            'dimensions' => $imageInfo[0] . 'x' . $imageInfo[1],
            'mime' => $imageInfo['mime'],
        ]);

        try {
            $imageData = base64_encode(file_get_contents($imagePath));
            $mimeType = $imageInfo['mime'];

            $prompt = <<<PROMPT
Wykonaj OCR (rozpoznawanie tekstu) z tego obrazu.

Zasady:
1. Wyodrębnij CAŁY widoczny tekst z obrazu
2. Zachowaj oryginalną strukturę (akapity, nagłówki, listy)
3. Jeśli fragment jest nieczytelny, wpisz: [nieczytelne]
4. Zwróć tylko czysty tekst, bez komentarzy

Tekst z obrazu:
PROMPT;

            $response = Http::timeout(60)->post($this->buildUrl($model), [
                'contents' => [[
                    'parts' => [
                        ['text' => $prompt],
                        ['inline_data' => [
                            'mime_type' => $mimeType,
                            'data' => $imageData,
                        ]]
                    ]
                ]],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'maxOutputTokens' => 4096,
                    'topP' => 0.8,
                    'topK' => 40,
                ],
            ]);

            if (!$response->successful()) {
                $errorBody = $response->json();
                Log::error('❌ Gemini Vision API error', [
                    'status' => $response->status(),
                    'error' => $errorBody,
                ]);

                throw new \RuntimeException(
                    "Gemini Vision API error [{$response->status()}]: " .
                    json_encode($errorBody)
                );
            }

            $data = $response->json();
            $processingTime = round((microtime(true) - $startTime), 2);

            $extractedText = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            if (empty($extractedText)) {
                throw new \RuntimeException('Gemini Vision returned empty response');
            }

            $usage = [
                'prompt_tokens' => $data['usageMetadata']['promptTokenCount'] ?? 0,
                'completion_tokens' => $data['usageMetadata']['candidatesTokenCount'] ?? 0,
                'total_tokens' => $data['usageMetadata']['totalTokenCount'] ?? 0,
            ];

            $confidence = $this->estimateOcrConfidence($extractedText);

            Log::info('✅ Gemini Vision OCR success', [
                'model' => $model,
                'text_length' => strlen($extractedText),
                'tokens_used' => $usage['total_tokens'],
                'processing_time' => $processingTime . 's',
                'confidence' => $confidence . '%',
            ]);

            return [
                'text' => trim($extractedText),
                'confidence' => $confidence,
                'metadata' => [
                    'engine' => 'gemini-vision',
                    'model' => $model,
                    'processing_time' => $processingTime,
                    'tokens_used' => $usage['total_tokens'],
                    'finish_reason' => $data['candidates'][0]['finishReason'] ?? 'UNKNOWN',
                ],
            ];
        } catch (\Exception $e) {
            Log::error('❌ Gemini Vision OCR failed', [
                'image' => basename($imagePath),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * OCR from PDF using Gemini (native PDF support)
     */
    public function extractTextFromPdf(string $pdfPath): array
    {
        $startTime = microtime(true);
        $model = $this->getModelForTask(self::TASK_OCR);

        if (!file_exists($pdfPath)) {
            throw new \RuntimeException("PDF file not found: {$pdfPath}");
        }

        Log::info('📄 Gemini PDF OCR request', [
            'model' => $model,
            'pdf' => basename($pdfPath),
            'size' => filesize($pdfPath),
        ]);

        try {
            $pdfData = base64_encode(file_get_contents($pdfPath));

            $prompt = <<<PROMPT
Wykonaj OCR (rozpoznawanie tekstu) z tego dokumentu PDF.

Zasady:
1. Wyodrębnij CAŁY widoczny tekst z dokumentu
2. Zachowaj oryginalną strukturę (akapity, nagłówki, listy)
3. Jeśli fragment jest nieczytelny, wpisz: [nieczytelne]
4. Zwróć tylko czysty tekst, bez komentarzy

Tekst z dokumentu:
PROMPT;

            $response = Http::timeout(120)->post($this->buildUrl($model), [
                'contents' => [[
                    'parts' => [
                        ['text' => $prompt],
                        ['inline_data' => [
                            'mime_type' => 'application/pdf',
                            'data' => $pdfData,
                        ]]
                    ]
                ]],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'maxOutputTokens' => 8192,
                    'topP' => 0.8,
                    'topK' => 40,
                ],
            ]);

            if (!$response->successful()) {
                $errorBody = $response->json();
                Log::error('❌ Gemini PDF OCR API error', [
                    'status' => $response->status(),
                    'error' => $errorBody,
                ]);

                throw new \RuntimeException(
                    "Gemini PDF OCR API error [{$response->status()}]: " .
                    json_encode($errorBody)
                );
            }

            $data = $response->json();
            $processingTime = round((microtime(true) - $startTime), 2);

            $extractedText = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            if (empty($extractedText)) {
                throw new \RuntimeException('Gemini PDF OCR returned empty response');
            }

            $confidence = $this->estimateOcrConfidence($extractedText);

            Log::info('✅ Gemini PDF OCR success', [
                'model' => $model,
                'text_length' => strlen($extractedText),
                'processing_time' => $processingTime . 's',
                'confidence' => $confidence . '%',
            ]);

            return [
                'text' => trim($extractedText),
                'confidence' => $confidence,
                'metadata' => [
                    'engine' => 'gemini-pdf',
                    'model' => $model,
                    'processing_time' => $processingTime,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('❌ Gemini PDF OCR failed', [
                'pdf' => basename($pdfPath),
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Estimate OCR confidence based on text quality
     */
    private function estimateOcrConfidence(string $text): float
    {
        if (empty($text)) {
            return 0.0;
        }

        $score = 95.0;

        if (stripos($text, '[nieczytelne]') !== false) {
            $score -= 20;
        }

        $letters = preg_replace('/[^\p{L}]/u', '', $text);
        $lettersRatio = strlen($text) > 0 ? strlen($letters) / strlen($text) : 0;
        if ($lettersRatio < 0.3) {
            $score -= 15;
        }

        if (strlen($text) < 20) {
            $score -= 10;
        }

        return max(0.0, min(100.0, $score));
    }

    /**
     * Generate text from prompt (generic method)
     */
    public function generateText(string $prompt, array $options = []): array
    {
        $startTime = microtime(true);
        $temperature = $options['temperature'] ?? 0.7;
        $maxTokens = $options['maxTokens'] ?? 8192; // Increased default for longer outputs
        $task = $options['task'] ?? self::TASK_SUMMARY_SIMPLE;
        $model = $options['model'] ?? $this->getModelForTask($task);
        $jsonMode = $options['jsonMode'] ?? false;

        Log::info('🤖 Gemini API request', [
            'model' => $model,
            'task' => $task,
            'prompt_length' => strlen($prompt),
            'temperature' => $temperature,
            'json_mode' => $jsonMode,
        ]);

        try {
            $generationConfig = [
                'temperature' => $temperature,
                'maxOutputTokens' => $maxTokens,
                'topP' => 0.95,
                'topK' => 40,
            ];

            // Enable JSON mode if requested
            if ($jsonMode) {
                $generationConfig['responseMimeType'] = 'application/json';
            }

            $payload = [
                'contents' => [[
                    'parts' => [['text' => $prompt]]
                ]],
                'generationConfig' => $generationConfig,
                'safetySettings' => $this->getSafetySettings(),
            ];

            Log::debug('📤 Gemini API Request', [
                'url' => $this->buildUrl($model),
                'payload_keys' => array_keys($payload),
                'generation_config' => $generationConfig,
            ]);

            $response = Http::timeout(300)->post($this->buildUrl($model), $payload); // 5 min timeout for long content

            Log::debug('📥 Gemini API Response', [
                'status' => $response->status(),
                'body_length' => strlen($response->body()),
            ]);

            if (!$response->successful()) {
                $errorBody = $response->json();
                Log::error('❌ Gemini API error', [
                    'status' => $response->status(),
                    'error' => $errorBody,
                ]);

                throw new \RuntimeException(
                    "Gemini API error [{$response->status()}]: " .
                    json_encode($errorBody)
                );
            }

            $data = $response->json();
            $processingTime = round((microtime(true) - $startTime), 2);

            $generatedText = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            if (empty($generatedText)) {
                Log::error('❌ Empty response from Gemini', [
                    'response' => $data,
                ]);
                throw new \RuntimeException('Gemini returned empty response');
            }

            $usage = [
                'prompt_tokens' => $data['usageMetadata']['promptTokenCount'] ?? 0,
                'completion_tokens' => $data['usageMetadata']['candidatesTokenCount'] ?? 0,
                'total_tokens' => $data['usageMetadata']['totalTokenCount'] ?? 0,
            ];

            // Warn if response was truncated
            $finishReason = $data['candidates'][0]['finishReason'] ?? 'UNKNOWN';
            if ($finishReason === 'MAX_TOKENS') {
                Log::warning('⚠️ Gemini response was TRUNCATED (MAX_TOKENS reached)', [
                    'model' => $model,
                    'task' => $task,
                    'maxTokens_requested' => $maxTokens,
                    'tokens_used' => $usage['completion_tokens'],
                ]);
            }

            Log::info('✅ Gemini API success', [
                'model' => $model,
                'task' => $task,
                'response_length' => strlen($generatedText),
                'tokens_used' => $usage['total_tokens'],
                'processing_time' => $processingTime . 's',
                'finish_reason' => $finishReason,
            ]);

            return [
                'text' => trim($generatedText),
                'usage' => $usage,
                'metadata' => [
                    'model' => $model,
                    'task' => $task,
                    'processing_time' => $processingTime,
                    'finish_reason' => $data['candidates'][0]['finishReason'] ?? 'UNKNOWN',
                ],
            ];
        } catch (\Exception $e) {
            Log::error('❌ Gemini API failed', [
                'error' => $e->getMessage(),
                'prompt_length' => strlen($prompt),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Generate text summary
     *
     * @param string $text The text to summarize
     * @param string $type Summary length type: short, medium, detailed
     * @param array|null $userProfile User preferences for personalization
     */
    public function generateSummary(string $text, string $type = 'medium', ?array $userProfile = null): array
    {
        $lengths = [
            'short' => '100-200 słów',
            'medium' => '300-500 słów',
            'detailed' => '500-800 słów',
        ];

        $targetLength = $lengths[$type] ?? $lengths['medium'];
        $systemInstruction = $this->buildSystemInstruction($userProfile);
        $prompt = $this->buildSummaryPrompt($text, $targetLength, $systemInstruction, $userProfile);
        $task = $type === 'detailed' ? self::TASK_SUMMARY_DETAILED : self::TASK_SUMMARY_SIMPLE;

        Log::info('📝 Generating summary with personalization', [
            'type' => $type,
            'has_profile' => !empty($userProfile),
            'tone' => $userProfile['tone'] ?? 'default',
        ]);

        return $this->generateText($prompt, [
            'temperature' => 0.5,
            'maxTokens' => $type === 'detailed' ? 6000 : 4096,
            'task' => $task,
        ]);
    }

    /**
     * Build summary prompt with personalization
     */
    private function buildSummaryPrompt(string $text, string $targetLength, string $systemInstruction, ?array $userProfile = null): string
    {
        // Determine tone based on user profile
        $tone = $userProfile['tone'] ?? 'casual';

        // Build style instructions based on tone
        if ($tone === 'formal') {
            $styleNote = 'Pisz w formalnym, akademickim tonie. Używaj precyzyjnej terminologii.';
        } elseif ($tone === 'storytelling') {
            $styleNote = 'Pisz jak narrator, buduj opowieść wokół tematu. Używaj przykładów i analogii.';
        } else {
            // Default: casual/engaging
            $styleNote = 'Pisz angażująco i przystępnie, jakbyś tłumaczył temat przyjacielowi.';
        }

        return <<<PROMPT
{$systemInstruction}

Stwórz PEŁNE streszczenie poniższego tekstu.

WAŻNE WYMAGANIA:
1. Długość streszczenia MUSI wynosić {$targetLength}. To jest BEZWZGLĘDNE wymaganie.
2. Styl i ton: {$styleNote}
3. Zachowaj WSZYSTKIE najważniejsze informacje, definicje i wnioski.
4. Pisz jasno i przystępnie.
5. Pomiń tylko drugorzędne szczegóły, ale NIE skracaj zbytnio - zachowaj wymaganą długość.

Tekst do streszczenia:
{$text}

Teraz napisz PEŁNE streszczenie ({$targetLength}):
PROMPT;
    }

    /**
     * Generate flashcards with JSON mode
     */
    public function generateFlashcards(string $text, int $count = 10): array
    {
        $startTime = microtime(true);
        $model = $this->getModelForTask(self::TASK_FLASHCARDS);

        Log::info('🎴 Gemini Flashcards generation request', [
            'model' => $model,
            'text_length' => strlen($text),
            'flashcard_count' => $count,
        ]);

        $prompt = $this->buildFlashcardsPrompt($text, $count);

        try {
            $result = $this->generateText($prompt, [
                'temperature' => 0.3,
                'maxTokens' => 8000,
                'task' => self::TASK_FLASHCARDS,
                'model' => $model,
                'jsonMode' => true,
            ]);

            $flashcards = $this->parseFlashcardsResponse($result['text']);

            $processingTime = round((microtime(true) - $startTime), 2);

            Log::info('✅ Gemini flashcards generation success', [
                'model' => $model,
                'generated_count' => count($flashcards),
                'processing_time' => $processingTime . 's',
                'tokens_used' => $result['usage']['total_tokens'],
            ]);

            return $flashcards;
        } catch (\Exception $e) {
            Log::error('❌ Gemini flashcards generation failed', [
                'error' => $e->getMessage(),
                'text_length' => strlen($text),
                'flashcard_count' => $count,
            ]);

            throw $e;
        }
    }

    /**
     * Build flashcards prompt
     */
    private function buildFlashcardsPrompt(string $text, int $count): string
    {
        return <<<PROMPT
Jesteś ekspertem w tworzeniu materiałów edukacyjnych.

ZADANIE: Wygeneruj {$count} fiszek edukacyjnych z poniższego tekstu.

WYMAGANIA:
1. Pytania testujące zrozumienie materiału
2. Odpowiedzi ZWIĘZŁE - max 2 zdania!
3. Różne typy pytań: definicje, wyjaśnienia, porównania

FORMAT JSON (OBOWIĄZKOWY):
[
  {"question": "Pytanie", "answer": "Krótka odpowiedź max 2 zdania", "category": "kategoria", "difficulty": "easy/medium/hard"}
]

TRUDNOŚĆ:
- easy: Fakty, definicje
- medium: Wyjaśnienia koncepcji
- hard: Analiza, porównania

TEKST:
{$text}

WYGENERUJ {$count} FISZEK (TYLKO JSON, BEZ DODATKOWEGO TEKSTU):
PROMPT;
    }

    /**
     * Parse flashcards response
     */
    private function parseFlashcardsResponse(string $response): array
    {
        // Clean markdown code blocks if present
        $cleaned = preg_replace('/```json\s*|\s*```/', '', $response);
        $cleaned = trim($cleaned);

        Log::debug('🔍 Parsing flashcards response', [
            'response_length' => strlen($response),
            'cleaned_length' => strlen($cleaned),
        ]);

        try {
            $data = json_decode($cleaned, true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($data)) {
                throw new \RuntimeException('Expected array of flashcards, got: ' . gettype($data));
            }

            $validated = [];
            foreach ($data as $index => $flashcard) {
                if ($this->validateFlashcardStructure($flashcard)) {
                    $validated[] = $flashcard;
                } else {
                    Log::warning('⚠️ Invalid flashcard skipped', [
                        'index' => $index,
                        'data' => $flashcard
                    ]);
                }
            }

            if (empty($validated)) {
                throw new \RuntimeException('No valid flashcards generated');
            }

            return $validated;

        } catch (\JsonException $e) {
            // Try to recover truncated JSON
            $recovered = $this->tryRecoverTruncatedJson($cleaned);
            if ($recovered !== null) {
                Log::info('🔧 Recovered truncated flashcards JSON', [
                    'recovered_count' => count($recovered),
                ]);
                return $recovered;
            }

            Log::error('❌ Failed to parse flashcards JSON', [
                'error' => $e->getMessage(),
                'response' => substr($cleaned, 0, 1000),
            ]);

            throw new \RuntimeException('Invalid JSON response from Gemini: ' . $e->getMessage());
        }
    }

    /**
     * Try to recover truncated JSON array of flashcards
     */
    private function tryRecoverTruncatedJson(string $json): ?array
    {
        // Check if it starts with array
        if (!str_starts_with(trim($json), '[')) {
            return null;
        }

        // Find all complete flashcard objects
        $validated = [];

        // Use regex to extract complete JSON objects
        preg_match_all('/\{\s*"question"\s*:\s*"[^"]*"\s*,\s*"answer"\s*:\s*"[^"]*"[^}]*\}/s', $json, $matches);

        if (empty($matches[0])) {
            return null;
        }

        foreach ($matches[0] as $match) {
            try {
                $flashcard = json_decode($match, true, 512, JSON_THROW_ON_ERROR);
                if ($this->validateFlashcardStructure($flashcard)) {
                    $validated[] = $flashcard;
                }
            } catch (\JsonException $e) {
                // Skip invalid objects
                continue;
            }
        }

        return count($validated) >= 3 ? $validated : null; // Need at least 3 flashcards
    }

    /**
     * Validate flashcard structure
     */
    private function validateFlashcardStructure(mixed $flashcard): bool
    {
        if (!is_array($flashcard)) {
            return false;
        }

        $required = ['question', 'answer'];
        foreach ($required as $field) {
            if (!isset($flashcard[$field]) || empty(trim($flashcard[$field]))) {
                return false;
            }
        }

        if (strlen($flashcard['question']) < 5 || strlen($flashcard['answer']) < 5) {
            return false;
        }

        return true;
    }

    /**
     * Generate title and categories with JSON mode
     */
    public function generateTitleAndCategories(string $text): array
    {
        $startTime = microtime(true);
        $model = $this->getModelForTask(self::TASK_TITLE);

        Log::info('📝 Generating AI title and categories', [
            'model' => $model,
            'text_length' => strlen($text),
        ]);

        $prompt = <<<PROMPT
Przeanalizuj poniższy tekst i wygeneruj:
1. Krótki, opisowy tytuł (max 60 znaków)
2. 2-3 główne kategorie opisujące tematykę (np. "Matematyka", "Historia", "Biologia", "Programowanie")

Zwróć odpowiedź w formacie JSON:
{
    "title": "Krótki tytuł",
    "categories": ["Kategoria 1", "Kategoria 2"]
}

Tekst do analizy:
---
{$text}
---
PROMPT;

        try {
            $result = $this->generateText($prompt, [
                'temperature' => 0.3,
                'maxTokens' => 200,
                'task' => self::TASK_TITLE,
                'model' => $model,
                'jsonMode' => true,
            ]);

            $data = json_decode($result['text'], true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                // Fallback: extract JSON from response
                $jsonMatch = [];
                if (preg_match('/\{[^}]+\}/s', $result['text'], $jsonMatch)) {
                    $data = json_decode($jsonMatch[0], true);
                }
            }

            if (!$data || !isset($data['title'])) {
                throw new \RuntimeException('Invalid title response structure');
            }

            $processingTime = round((microtime(true) - $startTime), 2);

            Log::info('✅ AI title generated', [
                'model' => $model,
                'title' => $data['title'] ?? 'N/A',
                'categories' => $data['categories'] ?? [],
                'processing_time' => $processingTime . 's',
            ]);

            return [
                'title' => $data['title'] ?? 'Nowy materiał',
                'categories' => $data['categories'] ?? ['Ogólne'],
            ];

        } catch (\Exception $e) {
            Log::error('❌ AI title/categories generation failed', [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Shortened version for preview
     */
    public function generateTitleAndCategoriesFromPreview(string $text): array
    {
        $preview = mb_substr($text, 0, 3000);
        return $this->generateTitleAndCategories($preview);
    }

    /**
     * Generate quiz with JSON mode
     */
    public function generateQuiz(string $text, int $questionCount = 10): array
    {
        $startTime = microtime(true);
        $model = $this->getModelForTask(self::TASK_QUIZ);

        Log::info('📝 Gemini Quiz generation request', [
            'model' => $model,
            'text_length' => strlen($text),
            'question_count' => $questionCount,
        ]);

        $prompt = $this->buildQuizPrompt($text, $questionCount);

        try {
            $result = $this->generateText($prompt, [
                'temperature' => 0.4,
                'maxTokens' => 5000,
                'task' => self::TASK_QUIZ,
                'model' => $model,
                'jsonMode' => true,
            ]);

            $questions = $this->parseQuizResponse($result['text']);

            $processingTime = round((microtime(true) - $startTime), 2);

            Log::info('✅ Gemini quiz generation success', [
                'model' => $model,
                'generated_count' => count($questions),
                'processing_time' => $processingTime . 's',
                'tokens_used' => $result['usage']['total_tokens'],
            ]);

            return $questions;
        } catch (\Exception $e) {
            Log::error('❌ Gemini quiz generation failed', [
                'error' => $e->getMessage(),
                'text_length' => strlen($text),
                'question_count' => $questionCount,
            ]);

            throw $e;
        }
    }

    /**
     * Build quiz prompt
     */
    private function buildQuizPrompt(string $text, int $count): string
    {
        return <<<PROMPT
Jesteś ekspertem w tworzeniu testów wiedzy dla studentów.

ZADANIE:
Przeanalizuj poniższy tekst i wygeneruj {$count} pytań testowych wielokrotnego wyboru.

WYMAGANIA:
1. Każde pytanie ma dokładnie 4 opcje odpowiedzi (A, B, C, D)
2. Tylko JEDNA odpowiedź jest poprawna
3. Pytania powinny testować zrozumienie materiału, nie tylko zapamiętywanie
4. Różnorodność trudności: 30% łatwe, 50% średnie, 20% trudne
5. Dodaj krótkie wyjaśnienie dla każdej poprawnej odpowiedzi

STRUKTURA JSON:
[
  {
    "id": 1,
    "question": "Treść pytania?",
    "options": ["Opcja A", "Opcja B", "Opcja C", "Opcja D"],
    "correct_answer": 0,
    "explanation": "Wyjaśnienie dlaczego ta odpowiedź jest poprawna",
    "points": 1
  }
]

UWAGI:
- correct_answer to INDEX poprawnej opcji (0-3)
- points = 1 dla wszystkich pytań
- Opcje powinny być wiarygodne (nie oczywiste błędy)

TEKST DO PRZEANALIZOWANIA:
{$text}

WYGENERUJ QUIZ (TYLKO JSON):
PROMPT;
    }

    /**
     * Parse quiz response
     */
    private function parseQuizResponse(string $response): array
    {
        // Clean markdown code blocks
        $cleaned = preg_replace('/```json\s*|\s*```/', '', $response);
        $cleaned = trim($cleaned);

        Log::debug('🔍 Parsing quiz response', [
            'response_length' => strlen($response),
            'cleaned_length' => strlen($cleaned),
        ]);

        try {
            $data = json_decode($cleaned, true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($data)) {
                throw new \RuntimeException('Expected array of questions, got: ' . gettype($data));
            }

            $validated = [];
            foreach ($data as $index => $question) {
                if ($this->validateQuizQuestion($question)) {
                    $question['id'] = $question['id'] ?? ($index + 1);
                    $question['points'] = $question['points'] ?? 1;
                    $validated[] = $question;
                } else {
                    Log::warning('⚠️ Invalid quiz question skipped', [
                        'index' => $index,
                        'data' => $question
                    ]);
                }
            }

            if (empty($validated)) {
                throw new \RuntimeException('No valid questions generated');
            }

            return $validated;

        } catch (\JsonException $e) {
            Log::error('❌ Failed to parse quiz JSON', [
                'error' => $e->getMessage(),
                'response' => substr($cleaned, 0, 1000),
            ]);

            throw new \RuntimeException('Invalid JSON response from Gemini: ' . $e->getMessage());
        }
    }

    /**
     * Validate quiz question structure
     */
    private function validateQuizQuestion(mixed $question): bool
    {
        if (!is_array($question)) {
            return false;
        }

        if (!isset($question['question']) || empty(trim($question['question']))) {
            return false;
        }

        if (!isset($question['options']) || !is_array($question['options']) || count($question['options']) !== 4) {
            return false;
        }

        if (!isset($question['correct_answer']) || !is_int($question['correct_answer'])) {
            return false;
        }

        if ($question['correct_answer'] < 0 || $question['correct_answer'] > 3) {
            return false;
        }

        foreach ($question['options'] as $option) {
            if (empty(trim($option))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Generate podcast script with JSON mode
     *
     * Generates a conversational script between two hosts discussing the material.
     * Uses PRO model for better creativity and natural dialogue.
     */
    public function generatePodcastScript(string $text, int $segmentCount = 15): array
    {
        $startTime = microtime(true);
        $model = $this->getModelForTask(self::TASK_PODCAST);

        Log::info('🎙️ Gemini Podcast Script generation request', [
            'model' => $model,
            'text_length' => strlen($text),
            'segment_count' => $segmentCount,
        ]);

        $prompt = $this->buildPodcastPrompt($text, $segmentCount);

        try {
            $result = $this->generateText($prompt, [
                'temperature' => 0.8, // Higher for creativity
                'maxTokens' => 32000, // Very high for comprehensive coverage of material
                'task' => self::TASK_PODCAST,
                'model' => $model,
                'jsonMode' => true,
            ]);

            $script = $this->parsePodcastResponse($result['text']);

            $processingTime = round((microtime(true) - $startTime), 2);

            Log::info('✅ Gemini podcast script generation success', [
                'model' => $model,
                'segment_count' => count($script),
                'processing_time' => $processingTime . 's',
                'tokens_used' => $result['usage']['total_tokens'],
            ]);

            return $script;
        } catch (\Exception $e) {
            Log::error('❌ Gemini podcast script generation failed', [
                'error' => $e->getMessage(),
                'text_length' => strlen($text),
                'segment_count' => $segmentCount,
            ]);

            throw $e;
        }
    }

    /**
     * Build podcast script prompt
     */
    private function buildPodcastPrompt(string $text, int $segmentCount): string
    {
        return <<<PROMPT
Jesteś scenarzystą podcastów edukacyjnych. Twoim zadaniem jest przekształcenie KOMPLETNEGO materiału naukowego w długi, wyczerpujący dialog dwóch prowadzących.

ZADANIE:
Wygeneruj DŁUGI scenariusz podcastu edukacyjnego, który SZCZEGÓŁOWO omawia CAŁY poniższy materiał.

CHARAKTERYSTYKA PROWADZĄCYCH:
- Host A (Anna): Ekspertka w temacie, wyjaśnia koncepcje jasno i z entuzjazmem
- Host B (Bartek): Ciekawski słuchacz, zadaje pytania wyjaśniające, dzieli się analogiami

BEZWZGLĘDNE WYMAGANIA - MUSISZ SIĘ DO NICH ZASTOSOWAĆ:
1. Podcast MUSI mieć MINIMUM {$segmentCount} segmentów dialogu - jeśli materiał jest obszerny, zrób WIĘCEJ
2. MUSISZ omówić KAŻDY punkt, każdą definicję, każdy przykład z materiału źródłowego
3. NIE STRESZCZAJ - omów wszystko szczegółowo, jak w PRAWDZIWYM podcaście edukacyjnym
4. Każde ważne pojęcie musi być WYJAŁNIONE i PRZEDYSKUTOWANE przez obie osoby
5. Przed wygenerowaniem: przejrzyj cały materiał i upewnij się że NICZEGO nie pomijasz
6. Jeśli materiał ma wiele sekcji/tematów - KAŻDA sekcja musi być omówiona
7. Zacznij od przywitania i wprowadzenia tematu
8. Naturalnie przeplataj wyjaśnienia z pytaniami i komentarzami
9. Używaj przykładów i analogii z życia codziennego
10. Zakończ PEŁNYM podsumowaniem WSZYSTKICH omówionych zagadnień
11. Dialog ma brzmieć naturalnie, jak rozmowa dwóch przyjaciół
12. Unikaj zbyt formalnego języka - ma być przystępnie

STRUKTURA JSON:
[
  {
    "speaker": "Host A",
    "text": "Tekst wypowiedzi Anny"
  },
  {
    "speaker": "Host B",
    "text": "Tekst wypowiedzi Bartka"
  }
]

MATERIAŁ ŹRÓDŁOWY - OMÓW WSZYSTKO PONIŻEJ SZCZEGÓŁOWO:
---
{$text}
---

WYGENERUJ KOMPLETNY, DŁUGI SCENARIUSZ PODCASTU OMAWIAJĄCY DOKŁADNIE CAŁY MATERIAŁ (TYLKO JSON):
PROMPT;
    }

    /**
     * Parse podcast script response
     */
    private function parsePodcastResponse(string $response): array
    {
        // Clean markdown code blocks
        $cleaned = preg_replace('/```json\s*|\s*```/', '', $response);
        $cleaned = trim($cleaned);

        Log::debug('🔍 Parsing podcast response', [
            'response_length' => strlen($response),
            'cleaned_length' => strlen($cleaned),
        ]);

        try {
            $data = json_decode($cleaned, true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($data)) {
                throw new \RuntimeException('Expected array of segments, got: ' . gettype($data));
            }

            $validated = [];
            foreach ($data as $index => $segment) {
                if ($this->validatePodcastSegment($segment)) {
                    $validated[] = [
                        'speaker' => $segment['speaker'],
                        'text' => trim($segment['text']),
                    ];
                } else {
                    Log::warning('⚠️ Invalid podcast segment skipped', [
                        'index' => $index,
                        'data' => $segment
                    ]);
                }
            }

            if (empty($validated)) {
                throw new \RuntimeException('No valid podcast segments generated');
            }

            return $validated;

        } catch (\JsonException $e) {
            Log::error('❌ Failed to parse podcast JSON', [
                'error' => $e->getMessage(),
                'response' => substr($cleaned, 0, 1000),
            ]);

            throw new \RuntimeException('Invalid JSON response from Gemini: ' . $e->getMessage());
        }
    }

    /**
     * Validate podcast segment structure
     */
    private function validatePodcastSegment(mixed $segment): bool
    {
        if (!is_array($segment)) {
            return false;
        }

        if (!isset($segment['speaker']) || empty(trim($segment['speaker']))) {
            return false;
        }

        if (!isset($segment['text']) || empty(trim($segment['text']))) {
            return false;
        }

        if (strlen($segment['text']) < 5) {
            return false;
        }

        return true;
    }

    /**
     * Test API connection
     */
    public function testConnection(): bool
    {
        try {
            Log::info('🧪 Testing Gemini API connection...');
            $result = $this->generateText('Hello, test!', [
                'maxTokens' => 50,
                'task' => self::TASK_TITLE,
            ]);
            Log::info('✅ Gemini API connection test passed', [
                'models_available' => $this->models,
            ]);
            return !empty($result['text']);
        } catch (\Exception $e) {
            Log::error('❌ Gemini connection test failed', [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Get available models configuration
     */
    public function getModels(): array
    {
        return $this->models;
    }

    /**
     * Get task to model mapping
     */
    public function getTaskModelMap(): array
    {
        return self::TASK_MODEL_MAP;
    }
}