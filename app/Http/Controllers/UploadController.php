<?php
// filepath: /Users/wiktorstefaniak/Desktop/Summly/app/Http/Controllers/UploadController.php

namespace App\Http\Controllers;

use App\Http\Requests\UploadFileRequest;
use App\Models\Upload;
use App\Services\StorageService;
use App\Services\YouTubeService;
use App\Services\GeminiService;
use App\Jobs\ProcessUploadedFile;
use App\Jobs\ProcessYouTubeUpload;
use App\Jobs\GeneratePodcastJob;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class UploadController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected StorageService $storage
    ) {}

    public function index(Request $request): Response
    {
        $query = $request->user()->uploads()
            ->with(['summaries', 'flashcards', 'quizzes', 'audioCasts']);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('filename', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('ai_title', 'ILIKE', '%' . $request->search . '%');
            });
        }

        // Filter by folder
        if ($request->filled('folder')) {
            $query->where('folder_id', $request->folder);
        }

        $uploads = $query
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(function ($upload) {
                // Statystyki materiałów
                $summariesCount = $upload->summaries->count();
                $flashcardsCount = $upload->flashcards->count();
                $quizzesCount = $upload->quizzes->count();

                // Postęp fiszek
                $reviewedFlashcards = $upload->flashcards->where('repetitions', '>', 0)->count();
                $flashcardsProgress = $flashcardsCount > 0
                    ? round(($reviewedFlashcards / $flashcardsCount) * 100)
                    : 0;

                // ✅ Podcast status - check audioCasts relationship
                $audioCast = $upload->audioCasts()->latest()->first();
                $podcastStatus = 'none';
                if ($audioCast) {
                    $podcastStatus = match($audioCast->status) {
                        'completed' => 'ready',
                        'failed' => 'failed',
                        default => 'processing',
                    };
                } elseif ($upload->generate_podcast) {
                    $podcastStatus = 'processing'; // Requested but not yet created
                }

                return [
                    'id' => $upload->id,
                    'filename' => $upload->filename,
                    'original_name' => $upload->original_name,
                    'ai_title' => $upload->ai_title,
                    'status' => $upload->status,
                    'file_size' => $upload->file_size,
                    'mime_type' => $upload->mime_type,
                    'created_at' => $upload->created_at,
                    'updated_at' => $upload->updated_at,

                    // Statystyki materiałów
                    'materials' => [
                        'summaries' => $summariesCount,
                        'flashcards' => $flashcardsCount,
                        'quizzes' => $quizzesCount,
                    ],

                    // ✅ Generation request flags (what user requested)
                    'has_requested_summary' => (bool) $upload->generate_summary,
                    'has_requested_flashcards' => (bool) $upload->generate_flashcards,
                    'has_requested_quiz' => (bool) $upload->generate_quiz,
                    'has_requested_podcast' => (bool) $upload->generate_podcast,

                    // ✅ Generation ready flags (what's actually ready)
                    'summary_ready' => $summariesCount > 0,
                    'flashcards_ready' => $flashcardsCount > 0,
                    'quiz_ready' => $quizzesCount > 0,
                    'podcast_status' => $podcastStatus, // 'none', 'processing', 'ready', 'failed'

                    // Postęp
                    'progress' => [
                        'flashcards' => [
                            'total' => $flashcardsCount,
                            'reviewed' => $reviewedFlashcards,
                            'percent' => $flashcardsProgress,
                        ],
                    ],

                    // Quick actions URLs
                    'urls' => [
                        'hub' => route('uploads.show', $upload),
                        'review' => $flashcardsCount > 0
                            ? route('flashcards.review', ['upload' => $upload->id])
                            : null,
                        'summary' => $summariesCount > 0
                            ? route('summaries.show', $upload->summaries->first())
                            : null,
                    ],
                ];
            });

        $stats = [
            'total' => $request->user()->uploads()->count(),
            'completed' => $request->user()->uploads()->completed()->count(),
            'processing' => $request->user()->uploads()->where('status', 'processing')->count(),
            'pending' => $request->user()->uploads()->pending()->count(),
            'failed' => $request->user()->uploads()->failed()->count(),
        ];

        // Get folders for sidebar
        $folders = $request->user()->folders()->withCount('uploads')->orderBy('name')->get();
        $currentFolder = $request->filled('folder')
            ? $folders->firstWhere('id', $request->folder)
            : null;

        return Inertia::render('Uploads/Index', [
            'uploads' => $uploads,
            'stats' => $stats,
            'filters' => $request->only(['status', 'search', 'folder']),
            'folders' => $folders,
            'currentFolder' => $currentFolder,
        ]);
    }

    public function create(Request $request): Response
    {
        // Check if user has pending/processing uploads
        $hasPendingUpload = $request->user()->uploads()
            ->whereIn('status', ['pending', 'processing'])
            ->exists();

        return Inertia::render('Uploads/Create', [
            'hasPendingUpload' => $hasPendingUpload,
        ]);
    }

    /**
     * ✅ ZAKTUALIZOWANE: Zapisz summary_type w metadata
     */
    public function store(UploadFileRequest $request): RedirectResponse
    {
        // Block new uploads if user has pending/processing uploads
        if ($request->user()->uploads()->whereIn('status', ['pending', 'processing'])->exists()) {
            return back()
                ->withInput()
                ->with('error', 'Musisz poczekać na zakończenie przetwarzania poprzedniego pliku.');
        }

        try {
            $files = $request->file('files');
            $uploadedIds = [];

            foreach ($files as $file) {
                $directory = (string) $request->user()->id;

                $fileData = $this->storage
                    ->disk('uploads')
                    ->store($file, $directory);

                $metadata = $this->extractMetadata($file);

                // ✅ Zapisz opcje w metadata
                if ($request->boolean('generate_summary')) {
                    $metadata['summary_type'] = $request->input('summary_type', 'medium');
                }

                if ($request->boolean('generate_flashcards')) {
                    $metadata['flashcard_count'] = $request->input('flashcard_count', 15);
                }

                if ($request->boolean('generate_quiz')) {
                    $metadata['quiz_question_count'] = (int) $request->input('quiz_question_count', 10);
                }

                $upload = Upload::create([
                    'user_id' => $request->user()->id,
                    'filename' => $fileData['filename'],
                    'original_name' => $fileData['original_name'],
                    'file_path' => $fileData['path'],
                    'mime_type' => $fileData['mime_type'],
                    'file_size' => $fileData['size'],
                    'status' => 'pending',
                    'metadata' => $metadata,

                    'generate_summary' => $request->boolean('generate_summary'),
                    'generate_flashcards' => $request->boolean('generate_flashcards'),
                    'generate_quiz' => $request->boolean('generate_quiz'),
                    'generate_podcast' => $request->boolean('generate_podcast'),

                    'categories' => $request->input('custom_categories', []),
                ]);

                ProcessUploadedFile::dispatch($upload);

                // ✅ Dispatch podcast generation job if requested
                if ($request->boolean('generate_podcast')) {
                    GeneratePodcastJob::dispatch($upload)->delay(now()->addSeconds(10));

                    Log::info('Podcast generation queued', [
                        'upload_id' => $upload->id,
                    ]);
                }

                $uploadedIds[] = $upload->id;

                Log::info('File uploaded', [
                    'upload_id' => $upload->id,
                    'filename' => $upload->original_name,
                    'generate_summary' => $upload->generate_summary,
                    'generate_flashcards' => $upload->generate_flashcards,
                    'generate_quiz' => $upload->generate_quiz,
                    'generate_podcast' => $upload->generate_podcast,
                ]);
            }

            $message = count($uploadedIds) === 1
                ? 'Plik został przesłany i jest przetwarzany w tle.'
                : count($uploadedIds) . ' plików zostało przesłanych i są przetwarzane w tle.';

            return redirect()
                ->route('uploads.index')
                ->with('success', $message);

        } catch (\Exception $e) {
            Log::error('Upload failed', [
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'Błąd podczas uploadu: ' . $e->getMessage());
        }
    }

    /**
     * ✅ NOWA METODA: Obsługa uploadu z YouTube
     */
    public function storeYouTube(Request $request, YouTubeService $youtube): RedirectResponse
    {
        $request->validate([
            'youtube_url' => 'required|url',
            'generate_summary' => 'sometimes|boolean',
            'generate_flashcards' => 'sometimes|boolean',
            'generate_quiz' => 'sometimes|boolean',
            'generate_podcast' => 'sometimes|boolean',
            'summary_type' => 'sometimes|in:short,medium,long',
            'flashcard_count' => 'sometimes|integer|min:5|max:50',
            'quiz_question_count' => 'sometimes|integer|min:5|max:30',
        ]);

        // Validate at least one generation option
        $summary = $request->boolean('generate_summary');
        $flashcards = $request->boolean('generate_flashcards');
        $quiz = $request->boolean('generate_quiz');
        $podcast = $request->boolean('generate_podcast');

        if (!$summary && !$flashcards && !$quiz && !$podcast) {
            return back()
                ->withInput()
                ->with('error', 'Musisz wybrać co najmniej jedną opcję do wygenerowania.');
        }

        // Block new uploads if user has pending/processing uploads
        if ($request->user()->uploads()->whereIn('status', ['pending', 'processing'])->exists()) {
            return back()
                ->withInput()
                ->with('error', 'Musisz poczekać na zakończenie przetwarzania poprzedniego materiału.');
        }

        // Validate YouTube URL
        if (!$youtube->isValidYouTubeUrl($request->youtube_url)) {
            return back()
                ->withInput()
                ->withErrors(['youtube_url' => 'Nieprawidłowy link YouTube.']);
        }

        try {
            $videoId = $youtube->extractVideoId($request->youtube_url);

            Log::info('🎬 YouTube upload started', [
                'user_id' => $request->user()->id,
                'video_id' => $videoId,
                'url' => $request->youtube_url,
            ]);

            // Get basic metadata first (fast operation)
            $metadata = $youtube->getVideoMetadata($request->youtube_url);

            // Prepare upload metadata
            $uploadMetadata = [
                'youtube' => true,
                'video_id' => $videoId,
                'channel' => $metadata['channel'],
                'duration' => $metadata['duration'],
            ];

            if ($request->boolean('generate_summary')) {
                $uploadMetadata['summary_type'] = $request->input('summary_type', 'medium');
            }
            if ($request->boolean('generate_flashcards')) {
                $uploadMetadata['flashcard_count'] = $request->input('flashcard_count', 15);
            }
            if ($request->boolean('generate_quiz')) {
                $uploadMetadata['quiz_question_count'] = (int) $request->input('quiz_question_count', 10);
            }

            // Create the upload record
            $upload = Upload::create([
                'user_id' => $request->user()->id,
                'source_type' => 'youtube',
                'youtube_video_id' => $videoId,
                'youtube_url' => $request->youtube_url,
                'youtube_thumbnail_url' => $metadata['thumbnail_url'],
                'youtube_channel' => $metadata['channel'],
                'youtube_duration' => $metadata['duration'],
                'original_name' => $metadata['title'],
                'filename' => $metadata['title'],
                'ai_title' => $metadata['title'], // Use video title as initial AI title
                'file_path' => '', // No file for YouTube
                'mime_type' => 'video/youtube',
                'file_size' => 0,
                'status' => 'pending',
                'metadata' => $uploadMetadata,
                'generate_summary' => $request->boolean('generate_summary'),
                'generate_flashcards' => $request->boolean('generate_flashcards'),
                'generate_quiz' => $request->boolean('generate_quiz'),
                'generate_podcast' => $request->boolean('generate_podcast'),
            ]);

            // Dispatch the YouTube processing job
            ProcessYouTubeUpload::dispatch($upload);

            Log::info('✅ YouTube upload created', [
                'upload_id' => $upload->id,
                'video_id' => $videoId,
                'title' => $metadata['title'],
            ]);

            return redirect()
                ->route('uploads.index')
                ->with('success', 'Film YouTube został dodany i jest przetwarzany w tle.');

        } catch (\Exception $e) {
            Log::error('❌ YouTube upload failed', [
                'error' => $e->getMessage(),
                'url' => $request->youtube_url,
            ]);

            return back()
                ->withInput()
                ->with('error', 'Błąd podczas dodawania filmu: ' . $e->getMessage());
        }
    }

    public function show(Request $request, Upload $upload): Response
    {
        $this->authorize('view', $upload);

        $upload->load([
            'processingJob',
            'flashcards' => function ($query) {
                $query->latest();
            },
            'summaries' => function ($query) {
                $query->latest();
            },
            'quizzes' => function ($query) {
                $query->latest();
            },
            'audioCasts' => function ($query) {
                $query->latest();
            },
        ]);

        // Log activity for streak tracking if upload has a summary (Study Mode)
        if ($upload->summaries->count() > 0) {
            try {
                \App\Models\UserActivity::log(
                    $request->user()->id,
                    \App\Models\UserActivity::TYPE_SUMMARY_VIEWED,
                    ['upload_id' => $upload->id, 'summary_id' => $upload->summaries->first()->id]
                );
            } catch (\Exception $e) {
                // Silently fail if table doesn't exist yet
            }
        }

        // Dodaj is_due do każdej fiszki i oblicz statystyki
        $flashcardsCollection = $upload->flashcards->map(function ($flashcard) {
            $flashcard->is_due = $flashcard->isDue();
            return $flashcard;
        });

        $flashcardsStats = [
            'total' => $flashcardsCollection->count(),
            'due' => $flashcardsCollection->where('is_due', true)->count(),
            'mastered' => $flashcardsCollection->where('repetitions', '>=', 5)->count(),
        ];

        // Generation status - what's requested vs what's ready
        // Include timing info for stuck job detection
        $generationStatus = [
            'summary' => [
                'requested' => (bool) $upload->generate_summary,
                'ready' => $upload->summaries->count() > 0,
                'processing' => (bool) $upload->summary_processing_at,
                'started_at' => $upload->summary_processing_at?->toIso8601String(),
            ],
            'flashcards' => [
                'requested' => (bool) $upload->generate_flashcards,
                'ready' => $upload->flashcards->count() > 0,
                'processing' => (bool) $upload->flashcards_processing_at,
                'started_at' => $upload->flashcards_processing_at?->toIso8601String(),
            ],
            'quiz' => [
                'requested' => (bool) $upload->generate_quiz,
                'ready' => $upload->quizzes->count() > 0,
                'processing' => false,
                'started_at' => null,
            ],
            'podcast' => [
                'requested' => (bool) $upload->generate_podcast,
                'ready' => $upload->audioCasts->where('status', 'completed')->count() > 0,
                'processing' => false,
                'started_at' => null,
            ],
        ];

        // Check for processing podcasts (stuck detection)
        $processingPodcast = $upload->audioCasts
            ->whereIn('status', ['pending', 'generating_script', 'synthesizing'])
            ->first();
        if ($processingPodcast) {
            $generationStatus['podcast']['processing'] = true;
            $generationStatus['podcast']['started_at'] = $processingPodcast->created_at->toIso8601String();
            $generationStatus['podcast']['status'] = $processingPodcast->status;
        }

        // Check for processing quizzes (pending status)
        $processingQuiz = $upload->quizzes->where('status', 'pending')->first();
        if ($processingQuiz) {
            $generationStatus['quiz']['processing'] = true;
            $generationStatus['quiz']['started_at'] = $processingQuiz->created_at->toIso8601String();
        }

        // Check if anything is still generating
        $isGenerating = collect($generationStatus)
            ->filter(fn($s) => ($s['requested'] && !$s['ready']) || $s['processing'])
            ->isNotEmpty();

        // Format podcasts for frontend
        $podcasts = $upload->audioCasts->map(function ($podcast) {
            return [
                'id' => $podcast->id,
                'title' => $podcast->title,
                'status' => $podcast->status,
                'duration' => $podcast->formatted_duration,
                'duration_seconds' => $podcast->duration_seconds,
                'file_path' => $podcast->file_path,
                'error_message' => $podcast->error_message,
                'created_at' => $podcast->created_at,
                'script_json' => $podcast->script_json, // For transcript functionality
            ];
        });

        return Inertia::render('Uploads/Show', [
            'upload' => $upload,
            'flashcards' => $flashcardsCollection,
            'flashcardsStats' => $flashcardsStats,
            'generationStatus' => $generationStatus,
            'isGenerating' => $isGenerating,
            'podcasts' => $podcasts,
        ]);
    }

    /**
     * ✅ NOWA METODA: Zmień nazwę pliku
     */
    public function rename(Request $request, Upload $upload): RedirectResponse
    {
        $this->authorize('update', $upload);

        $request->validate([
            'filename' => 'required|string|max:255',
        ]);

        try {
            $upload->update([
                'filename' => $request->filename,
            ]);

            Log::info('Upload renamed', [
                'upload_id' => $upload->id,
                'old_name' => $upload->filename,
                'new_name' => $request->filename,
            ]);

            return back()->with('success', 'Nazwa pliku została zmieniona.');

        } catch (\Exception $e) {
            Log::error('Rename failed', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Błąd podczas zmiany nazwy.');
        }
    }

    public function destroy(Upload $upload): RedirectResponse
    {
        $this->authorize('delete', $upload);

        try {
            $upload->delete();

            Log::info('Upload soft deleted', [
                'upload_id' => $upload->id,
                'user_id' => $upload->user_id,
            ]);

            return redirect()
                ->route('uploads.index')
                ->with('success', 'Plik został usunięty.');

        } catch (\Exception $e) {
            Log::error('Upload deletion failed', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->with('error', 'Błąd podczas usuwania: ' . $e->getMessage());
        }
    }

    public function forceDestroy(Upload $upload): RedirectResponse
    {
        $this->authorize('forceDelete', $upload);

        try {
            $this->storage->disk('uploads')->delete($upload->file_path);
            $upload->forceDelete();

            Log::warning('Upload permanently deleted', [
                'upload_id' => $upload->id,
                'user_id' => $upload->user_id,
                'filename' => $upload->original_name,
            ]);

            return redirect()
                ->route('uploads.index')
                ->with('success', 'Plik został trwale usunięty.');

        } catch (\Exception $e) {
            Log::error('Force delete failed', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->with('error', 'Błąd podczas usuwania: ' . $e->getMessage());
        }
    }

    /**
     * Cancel stuck generation process
     */
    public function cancelGeneration(Request $request, Upload $upload)
    {
        $this->authorize('update', $upload);

        $type = $request->input('type');
        $cancelled = false;

        try {
            switch ($type) {
                case 'podcast':
                    // Cancel processing podcasts
                    $processingPodcasts = $upload->audioCasts()
                        ->whereIn('status', ['pending', 'generating_script', 'synthesizing'])
                        ->get();

                    foreach ($processingPodcasts as $podcast) {
                        $podcast->update([
                            'status' => 'failed',
                            'error_message' => 'Anulowane przez użytkownika',
                        ]);
                        $cancelled = true;
                    }

                    // Reset the generate flag
                    $upload->update(['generate_podcast' => false]);
                    break;

                case 'quiz':
                    // Cancel pending quizzes
                    $pendingQuizzes = $upload->quizzes()
                        ->where('status', 'pending')
                        ->get();

                    foreach ($pendingQuizzes as $quiz) {
                        $quiz->delete();
                        $cancelled = true;
                    }

                    // Reset the generate flag
                    $upload->update(['generate_quiz' => false]);
                    break;

                case 'flashcards':
                    // Reset the generate flag and processing timestamp
                    $upload->update([
                        'generate_flashcards' => false,
                        'flashcards_processing_at' => null,
                    ]);
                    $cancelled = true;
                    break;

                case 'summary':
                    // Reset the generate flag and processing timestamp
                    $upload->update([
                        'generate_summary' => false,
                        'summary_processing_at' => null,
                    ]);
                    $cancelled = true;
                    break;

                default:
                    return response()->json([
                        'success' => false,
                        'message' => 'Nieznany typ generowania',
                    ], 400);
            }

            Log::info('Generation cancelled', [
                'upload_id' => $upload->id,
                'type' => $type,
                'cancelled' => $cancelled,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Generowanie zostało anulowane',
            ]);

        } catch (\Exception $e) {
            Log::error('Cancel generation failed', [
                'upload_id' => $upload->id,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Błąd podczas anulowania',
            ], 500);
        }
    }

    public function preview(Upload $upload)
    {
        $this->authorize('view', $upload);

        try {
            $filePath = $this->storage->disk('uploads')->path($upload->file_path);

            if (!file_exists($filePath)) {
                abort(404, 'Plik nie został znaleziony.');
            }

            return response()->file($filePath, [
                'Content-Type' => $upload->mime_type
            ]);

        } catch (\Exception $e) {
            Log::error('Preview failed', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
            ]);

            abort(500, 'Błąd podczas generowania podglądu.');
        }
    }

    public function download(Upload $upload)
    {
        $this->authorize('view', $upload);

        try {
            $filePath = $this->storage->disk('uploads')->path($upload->file_path);

            if (!file_exists($filePath)) {
                abort(404, 'Plik nie został znaleziony.');
            }

            return response()->download(
                $filePath,
                $upload->original_name,
                ['Content-Type' => $upload->mime_type]
            );

        } catch (\Exception $e) {
            Log::error('Download failed', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
            ]);

            abort(500, 'Błąd podczas pobierania pliku.');
        }
    }

    private function extractMetadata($file): array
    {
        $metadata = [];

        if (str_starts_with($file->getMimeType(), 'image/')) {
            try {
                [$width, $height] = getimagesize($file->getRealPath());
                $metadata['width'] = $width;
                $metadata['height'] = $height;
                $metadata['orientation'] = $width > $height ? 'landscape' : 'portrait';
            } catch (\Exception $e) {
                // Ignoruj błędy
            }
        }

        if ($file->getMimeType() === 'application/pdf') {
            $metadata['type'] = 'pdf';
        }

        return $metadata;
    }
}