<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * YouTubeService - Extract transcriptions from YouTube videos using yt-dlp
 *
 * Features:
 * - Uses yt-dlp to download subtitles (auto-generated or manual)
 * - Cleans VTT/SRT format to plain text
 * - Extracts video metadata (title, thumbnail, duration)
 * - No video download - subtitles only
 */
class YouTubeService
{
    private const SUPPORTED_LANGUAGES = ['pl', 'en', 'de', 'fr', 'es'];

    /**
     * Validate YouTube URL
     */
    public function isValidYouTubeUrl(string $url): bool
    {
        $patterns = [
            '/^https?:\/\/(www\.)?youtube\.com\/watch\?v=([a-zA-Z0-9_-]{11})/',
            '/^https?:\/\/youtu\.be\/([a-zA-Z0-9_-]{11})/',
            '/^https?:\/\/(www\.)?youtube\.com\/shorts\/([a-zA-Z0-9_-]{11})/',
            '/^https?:\/\/(www\.)?youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract video ID from YouTube URL
     */
    public function extractVideoId(string $url): ?string
    {
        $patterns = [
            '/[?&]v=([a-zA-Z0-9_-]{11})/',           // watch?v=
            '/youtu\.be\/([a-zA-Z0-9_-]{11})/',       // youtu.be/
            '/shorts\/([a-zA-Z0-9_-]{11})/',          // shorts/
            '/embed\/([a-zA-Z0-9_-]{11})/',           // embed/
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * Get video metadata using yt-dlp (fast, no download)
     */
    public function getVideoMetadata(string $url): array
    {
        $videoId = $this->extractVideoId($url);
        if (!$videoId) {
            throw new RuntimeException('Invalid YouTube URL');
        }

        Log::info('🎥 Fetching YouTube metadata', ['video_id' => $videoId]);

        $result = Process::timeout(60)->run([
            'yt-dlp',
            '--print-json',
            '--skip-download',
            '--no-playlist',
            $url
        ]);

        if (!$result->successful()) {
            Log::error('❌ yt-dlp metadata failed', [
                'video_id' => $videoId,
                'error' => $result->errorOutput(),
            ]);
            throw new RuntimeException('Failed to fetch video metadata: ' . $result->errorOutput());
        }

        $metadata = json_decode($result->output(), true);
        if (!$metadata) {
            throw new RuntimeException('Failed to parse video metadata');
        }

        return [
            'video_id' => $videoId,
            'title' => $metadata['title'] ?? 'Untitled Video',
            'thumbnail_url' => $this->getBestThumbnail($metadata),
            'duration' => $metadata['duration'] ?? 0,
            'duration_string' => $metadata['duration_string'] ?? '0:00',
            'channel' => $metadata['channel'] ?? $metadata['uploader'] ?? 'Unknown',
            'upload_date' => $metadata['upload_date'] ?? null,
            'view_count' => $metadata['view_count'] ?? 0,
            'description' => mb_substr($metadata['description'] ?? '', 0, 500),
            'has_subtitles' => !empty($metadata['subtitles']) || !empty($metadata['automatic_captions']),
            'available_subtitles' => array_keys($metadata['subtitles'] ?? []),
            'available_auto_captions' => array_keys($metadata['automatic_captions'] ?? []),
        ];
    }

    /**
     * Get best thumbnail URL
     */
    private function getBestThumbnail(array $metadata): string
    {
        // YouTube thumbnail URL patterns
        $videoId = $metadata['id'] ?? '';
        if ($videoId) {
            // maxresdefault > sddefault > hqdefault > mqdefault
            return "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg";
        }

        // Fallback to yt-dlp thumbnail
        return $metadata['thumbnail'] ?? '';
    }

    /**
     * Extract transcription from YouTube video
     *
     * @param string $url YouTube URL
     * @return array ['title', 'text', 'thumbnail_url', 'video_id', 'duration', 'word_count', 'language']
     */
    public function extractTranscription(string $url): array
    {
        $videoId = $this->extractVideoId($url);
        if (!$videoId) {
            throw new RuntimeException('Invalid YouTube URL');
        }

        Log::info('🎬 Starting YouTube transcription extraction', [
            'video_id' => $videoId,
            'url' => $url,
        ]);

        // Create temp directory for subtitles
        $tempDir = storage_path('app/temp/youtube/' . $videoId . '_' . time());
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        try {
            // Step 1: Get metadata
            $metadata = $this->getVideoMetadata($url);

            // Step 2: Download subtitles
            $subtitleText = $this->downloadSubtitles($url, $videoId, $tempDir);

            if (empty($subtitleText)) {
                throw new RuntimeException('No subtitles available for this video. The video must have captions (auto-generated or manual).');
            }

            // Step 3: Clean the subtitle text
            $cleanText = $this->cleanSubtitleText($subtitleText);

            if (strlen($cleanText) < 100) {
                throw new RuntimeException('Transcription is too short. Minimum 100 characters required.');
            }

            $wordCount = str_word_count($cleanText);

            Log::info('✅ YouTube transcription extracted', [
                'video_id' => $videoId,
                'title' => $metadata['title'],
                'text_length' => strlen($cleanText),
                'word_count' => $wordCount,
            ]);

            return [
                'video_id' => $videoId,
                'title' => $metadata['title'],
                'text' => $cleanText,
                'thumbnail_url' => $metadata['thumbnail_url'],
                'duration' => $metadata['duration'],
                'duration_string' => $metadata['duration_string'],
                'channel' => $metadata['channel'],
                'word_count' => $wordCount,
                'language' => $this->detectLanguage($cleanText),
            ];

        } finally {
            // Cleanup temp files
            $this->cleanupTempDir($tempDir);
        }
    }

    /**
     * Download subtitles using yt-dlp
     */
    private function downloadSubtitles(string $url, string $videoId, string $tempDir): string
    {
        $languages = implode(',', self::SUPPORTED_LANGUAGES);

        // Try to get manual subtitles first, then auto-generated
        $commands = [
            // Manual subtitles
            [
                'yt-dlp',
                '--write-subs',
                '--sub-lang', $languages,
                '--sub-format', 'vtt/srt/best',
                '--skip-download',
                '--no-playlist',
                '-o', "{$tempDir}/%(id)s.%(ext)s",
                $url
            ],
            // Auto-generated subtitles
            [
                'yt-dlp',
                '--write-auto-subs',
                '--sub-lang', $languages,
                '--sub-format', 'vtt/srt/best',
                '--skip-download',
                '--no-playlist',
                '-o', "{$tempDir}/%(id)s.%(ext)s",
                $url
            ],
        ];

        foreach ($commands as $command) {
            Log::debug('🔧 Running yt-dlp command', ['command' => implode(' ', $command)]);

            $result = Process::timeout(120)->run($command);

            if ($result->successful()) {
                // Look for subtitle files
                $subtitleFiles = glob("{$tempDir}/*.{vtt,srt}", GLOB_BRACE);

                if (!empty($subtitleFiles)) {
                    // Read the first available subtitle file
                    $subtitleContent = file_get_contents($subtitleFiles[0]);
                    Log::info('📝 Subtitle file found', [
                        'file' => basename($subtitleFiles[0]),
                        'size' => strlen($subtitleContent),
                    ]);
                    return $subtitleContent;
                }
            } else {
                Log::warning('⚠️ yt-dlp command failed', [
                    'error' => $result->errorOutput(),
                ]);
            }
        }

        return '';
    }

    /**
     * Clean VTT/SRT subtitle text to plain text
     *
     * Removes:
     * - WEBVTT headers
     * - Timestamps (00:00:00.000 --> 00:00:05.000)
     * - Cue identifiers
     * - HTML tags (<c>, </c>, etc.)
     * - Positioning metadata (align:start position:0%)
     * - Duplicate consecutive lines
     */
    private function cleanSubtitleText(string $rawText): string
    {
        $lines = explode("\n", $rawText);
        $cleanLines = [];
        $previousLine = '';

        foreach ($lines as $line) {
            $line = trim($line);

            // Skip empty lines
            if (empty($line)) {
                continue;
            }

            // Skip WEBVTT header
            if (preg_match('/^WEBVTT/', $line)) {
                continue;
            }

            // Skip timestamp lines (VTT format: 00:00:00.000 --> 00:00:05.000)
            if (preg_match('/^\d{2}:\d{2}:\d{2}[.,]\d{3}\s*-->\s*\d{2}:\d{2}:\d{2}[.,]\d{3}/', $line)) {
                continue;
            }

            // Skip SRT timestamp lines (00:00:00,000 --> 00:00:05,000)
            if (preg_match('/^\d{2}:\d{2}:\d{2},\d{3}\s*-->\s*\d{2}:\d{2}:\d{2},\d{3}/', $line)) {
                continue;
            }

            // Skip cue identifiers (numbers or UUIDs)
            if (preg_match('/^[\d]+$/', $line)) {
                continue;
            }
            if (preg_match('/^[a-f0-9-]{36}$/', $line)) {
                continue;
            }

            // Skip NOTE sections
            if (preg_match('/^NOTE\s/', $line)) {
                continue;
            }

            // Skip positioning metadata
            if (preg_match('/^(align|position|line|size):/', $line)) {
                continue;
            }

            // Remove inline positioning (align:start position:0%)
            $line = preg_replace('/\s*(align|position|line|size):[^\s]+/', '', $line);

            // Remove HTML-like tags (<c>, </c>, <00:00:00.000>, etc.)
            $line = preg_replace('/<[^>]+>/', '', $line);

            // Remove color/style tags
            $line = preg_replace('/<c\.[^>]*>/', '', $line);

            // Clean up extra whitespace
            $line = preg_replace('/\s+/', ' ', $line);
            $line = trim($line);

            // Skip if empty after cleaning
            if (empty($line)) {
                continue;
            }

            // Skip duplicate consecutive lines (common in auto-captions)
            if ($line === $previousLine) {
                continue;
            }

            $cleanLines[] = $line;
            $previousLine = $line;
        }

        // Join lines and clean up
        $text = implode(' ', $cleanLines);

        // Remove multiple spaces
        $text = preg_replace('/\s+/', ' ', $text);

        // Fix common punctuation issues
        $text = preg_replace('/\s+([.,!?;:])/', '$1', $text);
        $text = preg_replace('/([.,!?;:])\s*([.,!?;:])/', '$1', $text);

        return trim($text);
    }

    /**
     * Simple language detection based on common words
     */
    private function detectLanguage(string $text): string
    {
        $sample = mb_strtolower(mb_substr($text, 0, 1000));

        $languagePatterns = [
            'pl' => [' i ', ' w ', ' na ', ' do ', ' że ', ' to ', ' jest ', ' się ', ' nie ', ' z '],
            'en' => [' the ', ' and ', ' to ', ' of ', ' is ', ' in ', ' that ', ' it ', ' for ', ' you '],
            'de' => [' und ', ' der ', ' die ', ' das ', ' ist ', ' in ', ' zu ', ' den ', ' mit ', ' für '],
            'fr' => [' le ', ' la ', ' de ', ' et ', ' est ', ' en ', ' que ', ' les ', ' des ', ' pour '],
            'es' => [' el ', ' la ', ' de ', ' que ', ' y ', ' en ', ' es ', ' los ', ' las ', ' un '],
        ];

        $scores = [];
        foreach ($languagePatterns as $lang => $patterns) {
            $scores[$lang] = 0;
            foreach ($patterns as $pattern) {
                $scores[$lang] += substr_count($sample, $pattern);
            }
        }

        arsort($scores);
        $detectedLang = array_key_first($scores);

        return $scores[$detectedLang] > 5 ? $detectedLang : 'en';
    }

    /**
     * Cleanup temporary directory
     */
    private function cleanupTempDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = glob("{$dir}/*");
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($dir);
    }

    /**
     * Get YouTube embed URL
     */
    public function getEmbedUrl(string $videoId): string
    {
        return "https://www.youtube.com/embed/{$videoId}";
    }

    /**
     * Get YouTube watch URL
     */
    public function getWatchUrl(string $videoId): string
    {
        return "https://www.youtube.com/watch?v={$videoId}";
    }
}
