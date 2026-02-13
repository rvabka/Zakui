<?php

namespace App\Services;

use App\Models\Upload;
use Illuminate\Support\Facades\Log;

class TextExtractionService
{
    public function __construct(
        protected GeminiService $geminiService,  // ✅ Użyj Gemini
        protected StorageService $storage
    ) {}

    public function extract(Upload $upload): array
    {
        Log::info('📄 Starting text extraction', [
            'upload_id' => $upload->id,
            'filename' => $upload->original_name,
            'mime_type' => $upload->mime_type,
            'file_path' => $upload->file_path,
        ]);

        // ✅ Pobierz pełną ścieżkę
        $fullPath = $this->storage->disk('uploads')->path($upload->file_path);

        if (!file_exists($fullPath)) {
            Log::error('❌ File not found', [
                'expected_path' => $fullPath,
                'upload_file_path' => $upload->file_path,
            ]);
            throw new \RuntimeException("File not found: {$fullPath}");
        }

        Log::info('✅ File exists', [
            'size' => filesize($fullPath),
            'full_path' => $fullPath,
        ]);

        // Wybierz metodę w zależności od typu pliku
        if ($upload->isImage()) {
            return $this->extractFromImage($fullPath, $upload);
        }

        if ($upload->isPdf()) {
            return $this->extractFromPdf($fullPath, $upload);
        }

        throw new \RuntimeException('Unsupported file type: ' . $upload->mime_type);
    }

    private function extractFromImage(string $fullPath, Upload $upload): array
    {
        Log::info('🖼️ Extracting text from image using Gemini Vision OCR', [
            'upload_id' => $upload->id,
            'file_size' => filesize($fullPath),
        ]);

        try {
            $result = $this->geminiService->extractTextFromImage($fullPath);

            Log::info('✅ Gemini Vision OCR success', [
                'upload_id' => $upload->id,
                'text_length' => strlen($result['text']),
                'confidence' => $result['confidence'],
            ]);

            return [
                'text' => $result['text'],
                'metadata' => [
                    'method' => 'gemini_vision_ocr',
                    'confidence' => $result['confidence'],
                ],
            ];
        } catch (\Exception $e) {
            Log::error('❌ Gemini Vision OCR failed', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function extractFromPdf(string $fullPath, Upload $upload): array
    {
        Log::info('📑 Extracting text from PDF', [
            'upload_id' => $upload->id,
        ]);

        // Spróbuj pdftotext
        $output = [];
        $returnCode = 0;
        $escapedPath = escapeshellarg($fullPath);

        exec("pdftotext -enc UTF-8 {$escapedPath} -", $output, $returnCode);

        if ($returnCode === 0 && !empty($output)) {
            $text = implode("\n", $output);
            $wordCount = str_word_count($text);

            if ($wordCount >= 10) {
                Log::info('✅ PDF text extraction successful (pdftotext)', [
                    'upload_id' => $upload->id,
                    'text_length' => strlen($text),
                    'word_count' => $wordCount,
                ]);

                return [
                    'text' => $text,
                    'metadata' => [
                        'method' => 'pdftotext',
                        'word_count' => $wordCount,
                    ],
                ];
            }
        }

        // Jeśli pdftotext nie działa, użyj Gemini Vision OCR
        Log::info('⚠️ pdftotext failed or returned too little text, trying Gemini Vision OCR', [
            'upload_id' => $upload->id,
            'return_code' => $returnCode,
        ]);

        return $this->extractFromScannedPdf($fullPath, $upload);
    }

    private function extractFromScannedPdf(string $fullPath, Upload $upload): array
    {
        Log::info('📄 Processing scanned PDF with Gemini Vision OCR', [
            'upload_id' => $upload->id,
        ]);

        try {
            // Opcja 1: Konwertuj pierwszą stronę PDF na obraz (jeśli masz ImageMagick)
            if ($this->hasImageMagick()) {
                $imagePath = $this->convertPdfToImage($fullPath, 0);

                $result = $this->geminiService->extractTextFromImage($imagePath);

                // Usuń tymczasowy obraz
                @unlink($imagePath);

                return [
                    'text' => $result['text'],
                    'metadata' => [
                        'method' => 'gemini_vision_ocr',
                        'confidence' => $result['confidence'],
                        'source' => 'scanned_pdf',
                        'pages_processed' => 1,
                    ],
                ];
            }

            // Opcja 2: Wyślij PDF bezpośrednio do Gemini (obsługuje PDF natywnie)
            Log::info('⚠️ ImageMagick not available, sending PDF directly to Gemini', [
                'upload_id' => $upload->id,
            ]);

            $result = $this->geminiService->extractTextFromPdf($fullPath);

            return [
                'text' => $result['text'],
                'metadata' => [
                    'method' => 'gemini_pdf_direct',
                    'confidence' => $result['confidence'] ?? 85,
                    'source' => 'pdf_direct',
                ],
            ];

        } catch (\Exception $e) {
            Log::error('❌ Scanned PDF processing failed', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function convertPdfToImage(string $pdfPath, int $page = 0): string
    {
        $tempDir = sys_get_temp_dir();
        $outputPath = $tempDir . '/' . uniqid('pdf_page_') . '.png';

        $command = sprintf(
            'convert -density 300 %s[%d] -quality 100 %s 2>&1',
            escapeshellarg($pdfPath),
            $page,
            escapeshellarg($outputPath)
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0 || !file_exists($outputPath)) {
            throw new \RuntimeException('PDF to image conversion failed: ' . implode("\n", $output));
        }

        return $outputPath;
    }

    private function hasImageMagick(): bool
    {
        exec('which convert', $output, $returnCode);
        return $returnCode === 0;
    }

    public function validateText(string $text): bool
    {
        $minLength = 50;
        $trimmed = trim($text);

        if (strlen($trimmed) < $minLength) {
            Log::warning('⚠️ Extracted text too short', [
                'length' => strlen($trimmed),
                'min_required' => $minLength,
            ]);
            return false;
        }

        return true;
    }
}