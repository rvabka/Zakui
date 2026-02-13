<?php

namespace App\Services;

use App\Models\Upload;
use App\Models\Summary;
use Illuminate\Support\Facades\Log;

/**
 * Service do generowania streszczeń
 */
class SummaryGeneratorService
{
    public function __construct(
        protected GeminiService $gemini
    ) {}

    /**
     * Wygeneruj streszczenie dla uploadu
     *
     * @param Upload $upload
     * @param string $type 'short'|'medium'|'detailed'
     * @return Summary
     */
    public function generate(Upload $upload, string $type = 'medium'): Summary
    {
        Log::info('Generating summary', [
            'upload_id' => $upload->id,
            'type' => $type,
        ]);

        // Pobierz przetworzony tekst
        $processingJob = $upload->processingJob;

        if (!$processingJob || !$processingJob->isCompleted()) {
            throw new \RuntimeException('Upload not processed yet');
        }

        $extractedText = $processingJob->extracted_text;

        if (empty($extractedText)) {
            throw new \RuntimeException('No text extracted from upload');
        }

        // Skróć tekst jeśli za długi (Gemini ma limit ~30k znaków)
        $extractedText = $this->truncateText($extractedText, 20000);

        // Generuj streszczenie przez Gemini
        $result = $this->gemini->generateSummary($extractedText, $type);

        // Parsuj odpowiedź (wyciągnij sekcje)
        $parsed = $this->parseGeminiResponse($result['text']);

        // Oblicz statystyki
        $wordCount = str_word_count($parsed['content']);

        // Oszacuj confidence na podstawie długości odpowiedzi
        $confidence = $this->calculateConfidence($parsed['content'], $type);

        // Stwórz Summary w bazie
        $summary = Summary::create([
            'upload_id' => $upload->id,
            'user_id' => $upload->user_id,
            'content' => $parsed['content'],
            'key_points' => $parsed['key_points'],
            'important_notes' => $parsed['important_notes'],
            'word_count' => $wordCount,
            'type' => $type,
            'generated_by' => 'ai',
            'confidence_score' => $confidence,
            'version' => 1,
        ]);

        Log::info('Summary generated successfully', [
            'summary_id' => $summary->id,
            'word_count' => $wordCount,
            'confidence' => $confidence,
            'tokens_used' => $result['usage']['total_tokens'] ?? 0,
        ]);

        return $summary;
    }

    /**
     * Skróć tekst do określonej długości
     */
    private function truncateText(string $text, int $maxChars): string
    {
        if (strlen($text) <= $maxChars) {
            return $text;
        }

        // Obetnij i dodaj informację
        $truncated = substr($text, 0, $maxChars);

        // Obetnij do ostatniego pełnego zdania
        $lastPeriod = strrpos($truncated, '.');
        if ($lastPeriod !== false) {
            $truncated = substr($truncated, 0, $lastPeriod + 1);
        }

        Log::warning('Text truncated for summary', [
            'original_length' => strlen($text),
            'truncated_length' => strlen($truncated),
        ]);

        return $truncated . "\n\n[Tekst został skrócony...]";
    }

    /**
     * Parsuj odpowiedź z Gemini (wyciągnij sekcje)
     */
    private function parseGeminiResponse(string $text): array
    {
        $result = [
            'content' => $text,
            'key_points' => [],
            'important_notes' => [],
        ];

        // Spróbuj wyciągnąć sekcję "Kluczowe punkty"
        if (preg_match('/##\s*Kluczowe punkty\s*\n(.*?)(?=##|$)/s', $text, $matches)) {
            $keyPointsSection = trim($matches[1]);
            $result['key_points'] = $this->extractListItems($keyPointsSection);
        }

        // Spróbuj wyciągnąć sekcję "Na co zwrócić uwagę"
        if (preg_match('/##\s*Na co zwrócić uwagę\s*\n(.*?)(?=##|$)/s', $text, $matches)) {
            $notesSection = trim($matches[1]);
            $result['important_notes'] = $this->extractListItems($notesSection);
        }

        // Jeśli nie znaleziono sekcji, wyciągnij z głównego tekstu
        if (empty($result['key_points'])) {
            $result['key_points'] = $this->extractKeyPointsFromText($text);
        }

        return $result;
    }

    /**
     * Wyciągnij elementy listy z tekstu markdown
     */
    private function extractListItems(string $text): array
    {
        $items = [];

        // Szukaj linii zaczynających się od - lub *
        preg_match_all('/^[\-\*]\s+(.+)$/m', $text, $matches);

        if (!empty($matches[1])) {
            $items = array_map('trim', $matches[1]);
        }

        return $items;
    }

    /**
     * Wyciągnij kluczowe punkty z tekstu (fallback)
     */
    private function extractKeyPointsFromText(string $text): array
    {
        // Prosta heurystyka: weź pierwsze 3-5 zdań
        $sentences = preg_split('/(?<=[.!?])\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);

        return array_slice($sentences, 0, min(5, count($sentences)));
    }

    /**
     * Oszacuj confidence score
     */
    private function calculateConfidence(string $content, string $type): float
    {
        $wordCount = str_word_count($content);

        // Oczekiwane długości
        $expectedLengths = [
            'short' => [100, 200],
            'medium' => [300, 500],
            'detailed' => [500, 800],
        ];

        [$min, $max] = $expectedLengths[$type] ?? [300, 500];

        // Im bliżej oczekiwanej długości, tym wyższy confidence
        if ($wordCount < $min) {
            return max(50.0, 100 - (($min - $wordCount) / $min * 50));
        } elseif ($wordCount > $max) {
            return max(70.0, 100 - (($wordCount - $max) / $max * 30));
        } else {
            return 95.0;
        }
    }

    /**
     * Regeneruj streszczenie (np. inna długość)
     */
    public function regenerate(Summary $summary, string $newType): Summary
    {
        Log::info('Regenerating summary', [
            'summary_id' => $summary->id,
            'old_type' => $summary->type,
            'new_type' => $newType,
        ]);

        // Oznacz stare streszczenie jako starą wersję
        $summary->update(['version' => $summary->version + 1]);

        // Generuj nowe
        return $this->generate($summary->upload, $newType);
    }
}