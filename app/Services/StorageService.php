<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Service do zarządzania plikami w storage
 *
 * DLACZEGO osobny service?
 * - Abstrakcja: łatwo zmienić z local na S3 (tylko zmiana .env)
 * - Reużywalność: jedna metoda store() używana wszędzie
 * - Testowanie: możemy mockować StorageService w testach
 */
class StorageService
{
    /**
     * Domyślny dysk storage
     */
    protected string $disk;

    public function __construct()
    {
        // Domyślnie używaj dysku z .env (FILESYSTEM_DISK)
        $this->disk = config('filesystems.default', 'local');
    }

    /**
     * Zapisz plik i zwróć informacje
     *
     * @param UploadedFile $file
     * @param string $directory Katalog docelowy (np. 'uploads/123')
     * @return array ['path' => ..., 'filename' => ..., 'original_name' => ..., etc.]
     */
    public function store(UploadedFile $file, string $directory = 'uploads'): array
    {
        // Generuj unikalną nazwę pliku (UUID + rozszerzenie)
        $extension = $file->getClientOriginalExtension();
        $filename = Str::uuid() . '.' . $extension;

        // Zapisz plik w storage
        $path = Storage::disk($this->disk)->putFileAs(
            $directory,
            $file,
            $filename
        );

        return [
            'path' => $path,
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ];
    }

    /**
     * Pobierz zawartość pliku
     *
     * @param string $path Ścieżka względna w storage
     * @return string|null
     */
    public function get(string $path): ?string
    {
        if (!$this->exists($path)) {
            return null;
        }

        return Storage::disk($this->disk)->get($path);
    }

    /**
     * Sprawdź czy plik istnieje
     *
     * @param string $path
     * @return bool
     */
    public function exists(string $path): bool
    {
        return Storage::disk($this->disk)->exists($path);
    }

    /**
     * Usuń plik
     *
     * @param string $path
     * @return bool
     */
    public function delete(string $path): bool
    {
        if (!$this->exists($path)) {
            return false;
        }

        return Storage::disk($this->disk)->delete($path);
    }

    /**
     * Pobierz URL do pliku (tylko dla public storage)
     *
     * UWAGA: Działa tylko dla dysków z visibility='public' (public, s3)
     * Dla prywatnych dysków (uploads) użyj route do pobrania pliku.
     *
     * @param string $path
     * @return string|null
     * @throws \RuntimeException jeśli dysk nie obsługuje URL
     */
    public function url(string $path): ?string
    {
        // Sprawdź czy dysk obsługuje publiczne URL
        $publicDisks = ['public', 's3'];

        if (!in_array($this->disk, $publicDisks)) {
            throw new \RuntimeException(
                "Cannot generate URL for private disk '{$this->disk}'. " .
                "Use download route instead."
            );
        }

        try {
            return Storage::disk($this->disk)->path($path);
        } catch (\Exception $e) {
            throw new \RuntimeException(
                "Failed to generate URL for '{$path}': " . $e->getMessage()
            );
        }
    }

    /**
     * Pobierz pełną ścieżkę systemową do pliku
     *
     * @param string $path
     * @return string
     */
    public function path(string $path): string
    {
        return Storage::disk($this->disk)->path($path);
    }

    /**
     * Przełącz na inny dysk
     *
     * UŻYCIE:
     * $this->storage->disk('s3')->store($file, 'uploads');
     *
     * @param string $disk Nazwa dysku (local, public, uploads, s3)
     * @return self
     */
    public function disk(string $disk): self
    {
        $this->disk = $disk;
        return $this;
    }

    /**
     * Pobierz rozmiar pliku w bajtach
     *
     * @param string $path
     * @return int
     */
    public function size(string $path): int
    {
        return Storage::disk($this->disk)->size($path);
    }

    /**
     * Pobierz timestamp ostatniej modyfikacji
     *
     * @param string $path
     * @return int
     */
    public function lastModified(string $path): int
    {
        return Storage::disk($this->disk)->lastModified($path);
    }

    /**
     * Listuj pliki w katalogu
     *
     * @param string $directory
     * @return array
     */
    public function files(string $directory): array
    {
        return Storage::disk($this->disk)->files($directory);
    }

    /**
     * Pobierz nazwę aktualnego dysku
     *
     * @return string
     */
    public function getDiskName(): string
    {
        return $this->disk;
    }
}