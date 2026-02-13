<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class PdfParserService
{
    /**
     * Wyciąga tekst z PDF używając pdftotext
     */
    public function extractText(string $pdfPath): array
    {
        // Walidacja
        if (!file_exists($pdfPath)) {
            throw new \RuntimeException("PDF file not found: {$pdfPath}");
        }

        $mimeType = mime_content_type($pdfPath);
        if ($mimeType !== 'application/pdf') {
            throw new \RuntimeException("File is not a PDF: {$mimeType}");
        }

        try {
            $startTime = microtime(true);

            Log::info('Starting PDF parsing', [
                'file' => basename($pdfPath),
                'size' => filesize($pdfPath),
            ]);

            // ✅ POPRAWKA: Użyj Symfony Process zamiast Spatie
            // Bo Spatie ma bug z null
            $text = $this->extractTextWithProcess($pdfPath);

            // ✅ Sprawdź czy tekst nie jest null/pusty
            if ($text === null || trim($text) === '') {
                Log::warning('pdftotext returned null/empty - PDF may be scanned', [
                    'file' => basename($pdfPath),
                ]);

                return [
                    'text' => '',
                    'metadata' => [
                        'engine' => 'pdftotext',
                        'status' => 'empty',
                        'message' => 'No text extracted - likely scanned/encrypted PDF',
                    ],
                ];
            }

            $processingTime = round((microtime(true) - $startTime), 2);

            // Wyczyść tekst
            $text = $this->cleanText($text);

            // Metadane
            $metadata = $this->getMetadata($pdfPath);
            $metadata['processing_time'] = $processingTime;
            $metadata['engine'] = 'pdftotext';

            // Statystyki
            $stats = $this->getTextStats($text);
            $metadata['stats'] = $stats;

            Log::info('PDF parsing completed', [
                'file' => basename($pdfPath),
                'processing_time' => $processingTime,
                'text_length' => strlen($text),
                'word_count' => $stats['word_count'],
            ]);

            return [
                'text' => $text,
                'metadata' => $metadata,
            ];

        } catch (\Exception $e) {
            Log::error('PDF parsing failed', [
                'file' => basename($pdfPath),
                'error' => $e->getMessage(),
            ]);

            return [
                'text' => '',
                'metadata' => [
                    'engine' => 'pdftotext',
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ],
            ];
        }
    }

    /**
     * ✅ NOWA METODA: Wyciąga tekst używając Symfony Process
     * (unika problemu z null w Spatie)
     */
    private function extractTextWithProcess(string $pdfPath): ?string
    {
        // Komenda: pdftotext -layout -enc UTF-8 file.pdf -
        $process = new Process([
            'pdftotext',
            '-layout',
            '-enc', 'UTF-8',
            $pdfPath,
            '-'  // Output do stdout
        ]);

        // Timeout 60 sekund
        $process->setTimeout(60);

        try {
            $process->mustRun();

            $output = $process->getOutput();

            // ✅ Sprawdź czy output nie jest pusty
            if (empty($output) || trim($output) === '') {
                Log::warning('pdftotext returned empty output', [
                    'exit_code' => $process->getExitCode(),
                ]);
                return null;
            }

            return $output;

        } catch (\Exception $e) {
            Log::error('pdftotext process failed', [
                'error' => $e->getMessage(),
                'exit_code' => $process->getExitCode(),
                'stderr' => $process->getErrorOutput(),
            ]);

            return null;
        }
    }

    private function cleanText(string $text): string
    {
        // Usuń znaki kontrolne (poza \n)
        $text = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/u', '', $text);

        // Usuń nadmiarowe spacje
        $text = preg_replace('/[ \t]+/', ' ', $text);

        // Max 3 puste linie
        $text = preg_replace('/\n{4,}/', "\n\n\n", $text);

        // Usuń spacje na początku/końcu linii
        $lines = explode("\n", $text);
        $lines = array_map('trim', $lines);
        $text = implode("\n", $lines);

        return trim($text);
    }

    private function getMetadata(string $pdfPath): array
    {
        $metadata = [];

        try {
            $process = new Process([
                'pdfinfo',
                $pdfPath
            ]);

            $process->setTimeout(10);
            $process->run();

            if (!$process->isSuccessful()) {
                return $metadata;
            }

            $output = $process->getOutput();
            $lines = explode("\n", $output);

            foreach ($lines as $line) {
                if (!str_contains($line, ':')) {
                    continue;
                }

                [$key, $value] = explode(':', $line, 2);
                $key = strtolower(trim($key));
                $value = trim($value);

                switch ($key) {
                    case 'pages':
                        $metadata['pages'] = (int) $value;
                        break;
                    case 'title':
                        if (!empty($value)) {
                            $metadata['title'] = $value;
                        }
                        break;
                    case 'author':
                        if (!empty($value)) {
                            $metadata['author'] = $value;
                        }
                        break;
                    case 'encrypted':
                        $metadata['encrypted'] = $value === 'yes';
                        break;
                }
            }

        } catch (\Exception $e) {
            Log::warning('Failed to get PDF metadata', [
                'error' => $e->getMessage()
            ]);
        }

        return $metadata;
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
        try {
            $process = new Process(['pdftotext', '-v']);
            $process->run();
            return $process->getExitCode() === 0 || $process->getExitCode() === 99;
        } catch (\Exception $e) {
            return false;
        }
    }
}