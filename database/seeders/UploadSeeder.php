<?php

namespace Database\Seeders;

use App\Models\Upload;
use App\Models\User;
use Illuminate\Database\Seeder;

class UploadSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'test@summly.local')->first();

        // Upload 1: Funkcja kwadratowa (completed)
        Upload::create([
            'user_id' => $user->id,
            'filename' => 'funkcja-kwadratowa.pdf',
            'original_name' => 'Notatki - Funkcja Kwadratowa.pdf',
            'file_path' => 'uploads/funkcja-kwadratowa.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 245678,
            'status' => 'completed',
            'metadata' => json_encode([
                'pages' => 3,
                'language' => 'pl',
            ]),
        ]);

        // Upload 2: Trygonometria (completed)
        Upload::create([
            'user_id' => $user->id,
            'filename' => 'trygonometria.jpg',
            'original_name' => 'Wzory Trygonometryczne.jpg',
            'file_path' => 'uploads/trygonometria.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 156234,
            'status' => 'completed',
            'metadata' => json_encode([
                'width' => 1920,
                'height' => 1080,
            ]),
        ]);

        // Upload 3: Równania (completed)
        Upload::create([
            'user_id' => $user->id,
            'filename' => 'rownania-liniowe.pdf',
            'original_name' => 'Równania Liniowe.pdf',
            'file_path' => 'uploads/rownania-liniowe.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 189432,
            'status' => 'completed',
            'metadata' => json_encode([
                'pages' => 2,
                'language' => 'pl',
            ]),
        ]);

        // Upload 4: W trakcie przetwarzania
        Upload::create([
            'user_id' => $user->id,
            'filename' => 'fizyka-mechanika.pdf',
            'original_name' => 'Fizyka - Mechanika.pdf',
            'file_path' => 'uploads/fizyka-mechanika.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 512345,
            'status' => 'processing',
            'metadata' => json_encode([
                'pages' => 5,
                'language' => 'pl',
            ]),
        ]);

        // Upload 5: Pending
        Upload::create([
            'user_id' => $user->id,
            'filename' => 'chemia-organiczna.jpg',
            'original_name' => 'Chemia Organiczna - Wzory.jpg',
            'file_path' => 'uploads/chemia-organiczna.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 234567,
            'status' => 'pending',
            'metadata' => json_encode([
                'width' => 1600,
                'height' => 1200,
            ]),
        ]);

        // Upload 6: Failed
        Upload::create([
            'user_id' => $user->id,
            'filename' => 'corrupted-file.pdf',
            'original_name' => 'Uszkodzony Plik.pdf',
            'file_path' => 'uploads/corrupted-file.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 0,
            'status' => 'failed',
            'metadata' => json_encode([
                'error' => 'File corrupted',
            ]),
        ]);
    }
}