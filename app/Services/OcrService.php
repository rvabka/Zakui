<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class OcrService
{
    public function __construct(
        protected GeminiService $gemini
    ) {}

    /**
     * ✅ OCR przez Gemini Vision API
     */
    public function extractText(string $imagePath, array $languages = ['pol', 'eng']): array
    {
        if (!file_exists($imagePath)) {
            throw new \RuntimeException("Image file not found: {$imagePath}");
        }

        $imageInfo = @getimagesize($imagePath);
        if ($imageInfo === false) {
            throw new \RuntimeException("Invalid image file: {$imagePath}");
        }

        Log::info('Starting Gemini Vision OCR', [
            'image' => basename($imagePath),
            'size' => filesize($imagePath),
            'dimensions' => $imageInfo[0] . 'x' . $imageInfo[1],
            'mime' => $imageInfo['mime'],
            'languages' => $languages,
        ]);

        try {
            // ✅ Użyj Gemini Vision zamiast Tesseract
            $result = $this->gemini->extractTextFromImage($imagePath);

            // Dodaj statystyki
            $result['metadata']['stats'] = $this->getTextStats($result['text']);

            return $result;

        } catch (\Exception $e) {
            Log::error('Gemini Vision OCR failed', [
                'image' => basename($imagePath),
                'error' => $e->getMessage(),
            ]);

            throw new \RuntimeException('OCR extraction failed: ' . $e->getMessage(), 0, $e);
        }
    }

    private function getTextStats(string $text): array
    {
        return [
            'length' => strlen($text),
            'word_count' => str_word_count($text),
            'line_count' => substr_count($text, "\n") + 1,
            'letters_count' => strlen(preg_replace('/[^\p{L}]/u', '', $text)),
            'numbers_count' => strlen(preg_replace('/[^0-9]/', '', $text)),
        ];
    }

    public function isAvailable(): bool
    {
        // Sprawdź czy Gemini API key jest skonfigurowany
        return !empty(config('services.gemini.api_key'));
    }

    public function getTesseractVersion(): ?string
    {
        // Gemini nie ma wersji Tesseract, zwróć informację o Gemini
        return 'Gemini Vision API';
    }
}