<?php

namespace Database\Seeders;

use App\Models\ProcessingJob;
use App\Models\Upload;
use Illuminate\Database\Seeder;

class ProcessingJobSeeder extends Seeder
{
    public function run(): void
    {
        // Upload 1: Funkcja kwadratowa - completed
        $upload1 = Upload::where('filename', 'funkcja-kwadratowa.pdf')->first();
        ProcessingJob::create([
            'upload_id' => $upload1->id,
            'status' => 'completed',
            'extracted_text' => 'Funkcja kwadratowa to funkcja postaci f(x) = ax² + bx + c, gdzie a ≠ 0. Wykres funkcji kwadratowej nazywamy parabolą. Wierzchołek paraboli znajduje się w punkcie o współrzędnych W = (-b/2a, f(-b/2a)). Miejsca zerowe funkcji kwadratowej to rozwiązania równania ax² + bx + c = 0, które obliczamy ze wzoru: x = (-b ± √Δ) / 2a, gdzie Δ = b² - 4ac. Gdy Δ > 0, funkcja ma dwa miejsca zerowe. Gdy Δ = 0, ma jedno miejsce zerowe (podwójne). Gdy Δ < 0, nie ma miejsc zerowych w zbiorze liczb rzeczywistych.',
            'ocr_metadata' => json_encode([
                'confidence' => 98.5,
                'language' => 'pol',
                'words_detected' => 85,
            ]),
            'processing_time' => 12,
            'attempts' => 1,
            'started_at' => now()->subMinutes(15),
            'completed_at' => now()->subMinutes(14),
        ]);

        // Upload 2: Trygonometria - completed
        $upload2 = Upload::where('filename', 'trygonometria.jpg')->first();
        ProcessingJob::create([
            'upload_id' => $upload2->id,
            'status' => 'completed',
            'extracted_text' => 'Podstawowe wzory trygonometryczne: sin²α + cos²α = 1, tgα = sinα/cosα, ctgα = cosα/sinα. Funkcje trygonometryczne sumy: sin(α+β) = sinα·cosβ + cosα·sinβ, cos(α+β) = cosα·cosβ - sinα·sinβ. Wzory redukcyjne: sin(90°-α) = cosα, cos(90°-α) = sinα, tg(90°-α) = ctgα.',
            'ocr_metadata' => json_encode([
                'confidence' => 96.2,
                'language' => 'pol',
                'words_detected' => 72,
            ]),
            'processing_time' => 8,
            'attempts' => 1,
            'started_at' => now()->subMinutes(20),
            'completed_at' => now()->subMinutes(19),
        ]);

        // Upload 3: Równania liniowe - completed
        $upload3 = Upload::where('filename', 'rownania-liniowe.pdf')->first();
        ProcessingJob::create([
            'upload_id' => $upload3->id,
            'status' => 'completed',
            'extracted_text' => 'Równanie liniowe to równanie postaci ax + b = 0, gdzie a ≠ 0. Rozwiązanie: x = -b/a.',
            'ocr_metadata' => json_encode([
                'confidence' => 97.8,
                'language' => 'pol',
                'words_detected' => 95,
            ]),
            'processing_time' => 10,
            'attempts' => 1,
            'started_at' => now()->subMinutes(25),
            'completed_at' => now()->subMinutes(24),
        ]);

        // Upload 4: Fizyka - processing
        $upload4 = Upload::where('filename', 'fizyka-mechanika.pdf')->first();
        ProcessingJob::create([
            'upload_id' => $upload4->id,
            'status' => 'processing',
            'attempts' => 1,
            'started_at' => now()->subSeconds(45),
        ]);

        // Upload 5: Chemia - queued
        $upload5 = Upload::where('filename', 'chemia-organiczna.jpg')->first();
        ProcessingJob::create([
            'upload_id' => $upload5->id,
            'status' => 'queued',
            'attempts' => 0,
        ]);

        // Upload 6: Corrupted - failed
        $upload6 = Upload::where('filename', 'corrupted-file.pdf')->first();
        ProcessingJob::create([
            'upload_id' => $upload6->id,
            'status' => 'failed',
            'error_message' => 'Unable to extract text from PDF: File is corrupted',
            'error_details' => json_encode([
                'error_type' => 'PDFParseException',
                'file_size' => 0,
                'timestamp' => now()->subMinutes(30)->toISOString(),
            ]),
            'attempts' => 3,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinutes(50),
        ]);
    }
}