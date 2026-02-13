<?php

namespace App\Http\Controllers;

use App\Models\AudioCast;
use App\Models\Upload;
use App\Jobs\GeneratePodcastJob;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;

class PodcastController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the user's podcasts.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Get folders with counts
        $folders = \App\Models\Folder::where('user_id', $user->id)
            ->withCount('uploads')
            ->orderBy('name')
            ->get();

        // Get current folder if filtering
        $currentFolder = null;
        if ($request->filled('folder')) {
            $currentFolder = \App\Models\Folder::where('user_id', $user->id)
                ->where('id', $request->folder)
                ->first();
        }

        $query = AudioCast::where('user_id', $user->id)
            ->with('source');

        // Filter by folder (via source/upload relationship)
        if ($currentFolder) {
            $query->whereHas('source', function ($q) use ($currentFolder) {
                $q->where('folder_id', $currentFolder->id);
            });
        }

        // Filter by status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->filled('search')) {
            $query->where('title', 'ILIKE', '%' . $request->search . '%');
        }

        $podcasts = $query
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(function ($podcast) {
                return [
                    'id' => $podcast->id,
                    'title' => $podcast->title,
                    'status' => $podcast->status,
                    'duration' => $podcast->formatted_duration,
                    'duration_seconds' => $podcast->duration_seconds,
                    'file_path' => $podcast->file_path,
                    'created_at' => $podcast->created_at,
                    'source_type' => class_basename($podcast->source_type),
                    'source_id' => $podcast->source_id,
                    'source_title' => $podcast->source?->ai_title ?? $podcast->source?->filename ?? 'Unknown',
                    'script_preview' => $this->getScriptPreview($podcast),
                ];
            });

        $stats = [
            'total' => AudioCast::where('user_id', $user->id)->count(),
            'completed' => AudioCast::where('user_id', $user->id)->completed()->count(),
            'processing' => AudioCast::where('user_id', $user->id)->processing()->count(),
            'failed' => AudioCast::where('user_id', $user->id)->failed()->count(),
        ];

        return Inertia::render('Podcasts/Index', [
            'podcasts' => $podcasts,
            'stats' => $stats,
            'filters' => $request->only(['status', 'search', 'folder']),
            'folders' => $folders,
            'currentFolder' => $currentFolder,
        ]);
    }

    /**
     * Display a single podcast.
     */
    public function show(Request $request, AudioCast $audioCast): Response
    {
        // Verify ownership
        if ($audioCast->user_id !== $request->user()->id) {
            abort(403);
        }

        $audioCast->load('source');

        return Inertia::render('Podcasts/Show', [
            'podcast' => [
                'id' => $audioCast->id,
                'title' => $audioCast->title,
                'status' => $audioCast->status,
                'duration' => $audioCast->formatted_duration,
                'duration_seconds' => $audioCast->duration_seconds,
                'file_path' => $audioCast->file_path,
                'script' => $audioCast->script_json,
                'created_at' => $audioCast->created_at,
                'source_type' => class_basename($audioCast->source_type),
                'source_id' => $audioCast->source_id,
                'source_title' => $audioCast->source?->ai_title ?? $audioCast->source?->filename ?? 'Unknown',
                'error_message' => $audioCast->error_message,
                'metadata' => $audioCast->metadata,
            ],
        ]);
    }

    /**
     * Stream the audio file with Range request support for seeking.
     */
    public function stream(Request $request, AudioCast $audioCast)
    {
        // Verify ownership
        if ($audioCast->user_id !== $request->user()->id) {
            abort(403);
        }

        if (!$audioCast->isCompleted() || !$audioCast->file_path) {
            abort(404, 'Audio not available');
        }

        $disk = Storage::disk('podcasts');

        if (!$disk->exists($audioCast->file_path)) {
            abort(404, 'Audio file not found');
        }

        $path = $disk->path($audioCast->file_path);
        $size = filesize($path);
        $mimeType = 'audio/mpeg';

        // Handle Range requests for seeking support
        $start = 0;
        $end = $size - 1;
        $statusCode = 200;

        if ($request->hasHeader('Range')) {
            $range = $request->header('Range');

            if (preg_match('/bytes=(\d*)-(\d*)/', $range, $matches)) {
                $start = $matches[1] !== '' ? intval($matches[1]) : 0;
                $end = $matches[2] !== '' ? intval($matches[2]) : $size - 1;

                // Validate range
                if ($start > $end || $start >= $size) {
                    return response('', 416)->header('Content-Range', "bytes */$size");
                }

                $end = min($end, $size - 1);
                $statusCode = 206;
            }
        }

        $length = $end - $start + 1;

        $headers = [
            'Content-Type' => $mimeType,
            'Content-Length' => $length,
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'public, max-age=3600',
        ];

        if ($statusCode === 206) {
            $headers['Content-Range'] = "bytes $start-$end/$size";
        }

        return response()->stream(function () use ($path, $start, $length) {
            $file = fopen($path, 'rb');
            fseek($file, $start);

            $bufferSize = 8192;
            $remaining = $length;

            while ($remaining > 0 && !feof($file)) {
                $read = min($bufferSize, $remaining);
                echo fread($file, $read);
                $remaining -= $read;
                flush();
            }

            fclose($file);
        }, $statusCode, $headers);
    }

    /**
     * Delete a podcast.
     */
    public function destroy(Request $request, AudioCast $audioCast)
    {
        // Verify ownership
        if ($audioCast->user_id !== $request->user()->id) {
            abort(403);
        }

        // Delete file if exists
        if ($audioCast->file_path) {
            Storage::disk('podcasts')->delete($audioCast->file_path);
        }

        $audioCast->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Podcast został usunięty']);
        }

        return redirect()
            ->route('podcasts.index')
            ->with('success', 'Podcast został usunięty.');
    }

    /**
     * Get a preview of the script.
     */
    private function getScriptPreview(AudioCast $podcast): ?string
    {
        if (!$podcast->script_json || !is_array($podcast->script_json)) {
            return null;
        }

        $firstSegment = $podcast->script_json[0] ?? null;
        if (!$firstSegment) {
            return null;
        }

        $text = $firstSegment['text'] ?? '';
        return mb_substr($text, 0, 100) . (mb_strlen($text) > 100 ? '...' : '');
    }

    /**
     * Download the audio file.
     */
    public function download(Request $request, AudioCast $audioCast)
    {
        // Verify ownership
        if ($audioCast->user_id !== $request->user()->id) {
            abort(403);
        }

        if (!$audioCast->isCompleted() || !$audioCast->file_path) {
            abort(404, 'Audio not available');
        }

        $disk = Storage::disk('podcasts');

        if (!$disk->exists($audioCast->file_path)) {
            abort(404, 'Audio file not found');
        }

        // Use source material name if available, otherwise fall back to podcast title
        $audioCast->load('source');
        $sourceName = $audioCast->source?->ai_title
            ?? $audioCast->source?->original_name
            ?? $audioCast->source?->filename
            ?? $audioCast->title;

        $filename = \Illuminate\Support\Str::slug('Podcast - ' . $sourceName) . '.mp3';

        return $disk->download($audioCast->file_path, $filename, [
            'Content-Type' => 'audio/mpeg',
        ]);
    }

    /**
     * Regenerate a failed podcast.
     */
    public function regenerate(Request $request, AudioCast $audioCast)
    {
        // Verify ownership
        if ($audioCast->user_id !== $request->user()->id) {
            abort(403);
        }

        // Only allow regeneration of failed podcasts
        if ($audioCast->status !== 'failed') {
            return response()->json([
                'error' => 'Tylko nieudane podcasty mogą być regenerowane.',
            ], 422);
        }

        // Delete old file if exists
        if ($audioCast->file_path) {
            Storage::disk('podcasts')->delete($audioCast->file_path);
        }

        // Reset status and dispatch job
        $audioCast->update([
            'status' => 'pending',
            'file_path' => null,
            'error_message' => null,
            'duration_seconds' => null,
        ]);

        // Dispatch the regeneration job (uses AudioCast, not Upload)
        \App\Jobs\RegeneratePodcastJob::dispatch($audioCast);

        return response()->json([
            'success' => true,
            'message' => 'Regeneracja rozpoczęta',
        ]);
    }

    /**
     * 🎯 RĘCZNE WYGENEROWANIE podcastu dla uploadu
     */
    public function generate(Request $request, Upload $upload)
    {
        // Verify ownership
        if ($upload->user_id !== $request->user()->id) {
            abort(403);
        }

        // Check if this is a pure AJAX request
        $isPureAjax = ($request->wantsJson() || $request->ajax()) && !$request->header('X-Inertia');

        if (!$upload->processingJob || !$upload->processingJob->isCompleted()) {
            $message = 'Plik nie został jeszcze przetworzony. Spróbuj za chwilę.';
            if ($isPureAjax) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }
            return back()->with('error', $message);
        }

        // Delete existing podcasts to allow regeneration
        $existingCount = $upload->audioCasts()->count();
        if ($existingCount > 0) {
            $upload->audioCasts()->delete();
        }

        // Set flag for polling to work
        $upload->update(['generate_podcast' => true]);

        // Create pending podcast and dispatch job
        GeneratePodcastJob::dispatch($upload);

        $message = 'Generujemy podcast w tle. Powiadomimy Cię gdy będzie gotowy.';

        if ($isPureAjax) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}
