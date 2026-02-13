<?php
// filepath: app/Http/Controllers/FlashcardController.php

namespace App\Http\Controllers;

use App\Models\Flashcard;
use App\Models\Upload;
use App\Jobs\GenerateFlashcards;
use App\Services\FlashcardGenerationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Gate;

class FlashcardController extends Controller
{
    public function __construct(
        protected FlashcardGenerationService $service
    ) {}

    // ==========================================
    // WSPÓLNE FILTRY (DRY)
    // ==========================================

    /**
     * Aplikuj wspólne filtry do query fiszek
     */
    private function applyFilters($query, array $filters)
    {
        // Filtr: konkretny upload
        if (!empty($filters['upload'])) {
            $query->where('upload_id', $filters['upload']);
        }

        // Filtr: kategoria
        if (!empty($filters['category']) && $filters['category'] !== 'all') {
            $query->byCategory($filters['category']);
        }

        // Filtr: trudność
        if (!empty($filters['difficulty']) && $filters['difficulty'] !== 'all') {
            $query->byDifficulty($filters['difficulty']);
        }

        // Filtr: folder (przez relację upload)
        if (!empty($filters['folder'])) {
            $query->whereHas('upload', fn($q) => $q->where('folder_id', $filters['folder']));
        }

        // Wyszukiwanie tekstowe
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('question', 'like', "%{$search}%")
                  ->orWhere('answer', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    /**
     * Serializuj fiszkę do spójnego formatu JSON
     */
    private function serializeFlashcard(Flashcard $flashcard): array
    {
        return [
            'id' => $flashcard->id,
            'upload_id' => $flashcard->upload_id,
            'question' => $flashcard->question,
            'answer' => $flashcard->answer,
            'category' => $flashcard->category,
            'difficulty' => $flashcard->difficulty,
            'is_user_created' => $flashcard->is_user_created,
            'repetitions' => $flashcard->repetitions,
            'easiness_factor' => $flashcard->easiness_factor,
            'interval_days' => $flashcard->interval_days,
            'next_review_at' => $flashcard->next_review_at?->toISOString(),
            'last_reviewed_at' => $flashcard->last_reviewed_at?->toISOString(),
            'is_due' => $flashcard->isDue(),
            'days_until_review' => $flashcard->getDaysUntilReview(),
            'upload' => $flashcard->relationLoaded('upload') && $flashcard->upload ? [
                'id' => $flashcard->upload->id,
                'filename' => $flashcard->upload->filename,
                'original_name' => $flashcard->upload->original_name,
            ] : null,
        ];
    }

    // ==========================================
    // GŁÓWNE METODY
    // ==========================================

    /**
     * 📋 LISTA fiszek użytkownika (Tryb Przeglądania)
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only(['due', 'category', 'difficulty', 'search', 'folder']);

        // =====================================================
        // KROK 1: Pobierz upload_ids które mają fiszki (z filtrami)
        // =====================================================
        $flashcardsQuery = $user->flashcards();

        // Filtr: fiszki do powtórki
        if ($request->boolean('due')) {
            $flashcardsQuery->dueForReview();
        }

        // Aplikuj wspólne filtry
        $this->applyFilters($flashcardsQuery, $filters);

        // Pobierz unikalne upload_ids z pasujących fiszek
        $uploadIds = (clone $flashcardsQuery)
            ->distinct()
            ->pluck('upload_id')
            ->toArray();

        // =====================================================
        // KROK 2: Paginuj UPLOADY (6 na stronę)
        // =====================================================
        $uploads = Upload::whereIn('id', $uploadIds)
            ->latest()
            ->paginate(6)
            ->withQueryString();

        // =====================================================
        // KROK 3: Pobierz WSZYSTKIE fiszki dla uploadów na tej stronie
        // =====================================================
        $currentUploadIds = $uploads->pluck('id')->toArray();

        $allFlashcards = $user->flashcards()
            ->whereIn('upload_id', $currentUploadIds)
            ->get()
            ->map(fn($f) => $this->serializeFlashcard($f));

        // =====================================================
        // KROK 4: Zgrupuj fiszki po upload_id
        // =====================================================
        $groupedFlashcards = [];
        foreach ($uploads as $upload) {
            $uploadFlashcards = $allFlashcards->where('upload_id', $upload->id)->values();
            $dueCount = $uploadFlashcards->where('is_due', true)->count();

            $groupedFlashcards[] = [
                'upload' => [
                    'id' => $upload->id,
                    'filename' => $upload->filename,
                    'original_name' => $upload->original_name,
                    'ai_title' => $upload->ai_title,
                ],
                'flashcards' => $uploadFlashcards,
                'dueCount' => $dueCount,
            ];
        }

        $stats = $this->service->getUserStats($user->id);

        // Folders for navigation
        $folders = $user->folders()->withCount('uploads')->orderBy('name')->get();
        $currentFolder = $request->filled('folder')
            ? $folders->firstWhere('id', $request->folder)
            : null;

        return Inertia::render('Flashcard/Index', [
            'groupedFlashcards' => $groupedFlashcards,
            'pagination' => [
                'current_page' => $uploads->currentPage(),
                'last_page' => $uploads->lastPage(),
                'per_page' => $uploads->perPage(),
                'total' => $uploads->total(),
                'links' => $uploads->linkCollection()->toArray(),
            ],
            'stats' => $stats,
            'filters' => $filters,
            'folders' => $folders,
            'currentFolder' => $currentFolder,
        ]);
    }

    /**
     * 🎯 TRYB NAUKI - Review Session (SRS)
     *
     * Logika:
     * 1. Najpierw pobierz fiszki DUE (zaległe do powtórki)
     * 2. Jeśli brak DUE, pobierz NEW (nowe, nigdy nie przerabiane)
     * 3. Jeśli brak DUE i NEW → zwróć widok z completed: true (sukces!)
     *
     * NIE pobieraj wszystkich fiszek gdy brak do nauki - to sygnał sukcesu.
     */
    public function reviewSession(Request $request): Response
    {
        $validated = $request->validate([
            'start' => 'sometimes|exists:flashcards,id',
            'upload' => 'sometimes|exists:uploads,id',
            'category' => 'sometimes|string|max:50',
            'difficulty' => 'sometimes|in:easy,medium,hard',
            'limit' => 'sometimes|integer|min:1|max:100',
        ]);

        $user = $request->user();
        $limit = $validated['limit'] ?? 50;
        $filters = array_intersect_key($validated, array_flip(['upload', 'category', 'difficulty']));

        // =====================================================
        // KROK 1: Pobierz fiszki DUE (zaległe do powtórki)
        // =====================================================
        $dueQuery = $user->flashcards()
            ->with('upload:id,filename,original_name')
            ->dueForReview()
            ->orderByReview()
            ->orderBy('repetitions', 'asc');

        $this->applyFilters($dueQuery, $filters);
        $flashcards = $dueQuery->limit($limit)->get();

        $hasDueCards = $flashcards->isNotEmpty();

        // =====================================================
        // KROK 2: Jeśli brak DUE - pobierz NEW (nowe fiszki)
        // =====================================================
        if ($flashcards->isEmpty()) {
            $newQuery = $user->flashcards()
                ->with('upload:id,filename,original_name')
                ->whereNull('next_review_at')  // Nigdy nie przerabiane
                ->where('repetitions', 0)
                ->orderBy('created_at', 'desc');

            $this->applyFilters($newQuery, $filters);
            $flashcards = $newQuery->limit($limit)->get();
        }

        $hasNewCards = $flashcards->isNotEmpty() && !$hasDueCards;

        // =====================================================
        // KROK 3: Sprawdź czy użytkownik MA jakiekolwiek fiszki
        // (do wyświetlenia odpowiedniego komunikatu)
        // =====================================================
        $totalFlashcardsQuery = $user->flashcards();
        $this->applyFilters($totalFlashcardsQuery, $filters);
        $totalFlashcardsCount = $totalFlashcardsQuery->count();

        // =====================================================
        // KROK 4: Przygotuj fiszki do sesji
        // =====================================================
        if ($flashcards->isNotEmpty()) {
            // Start od konkretnej fiszki (jeśli podano)
            if (isset($validated['start'])) {
                $startFlashcard = $flashcards->firstWhere('id', $validated['start']);

                if (!$startFlashcard) {
                    // Jeśli startowa fiszka nie jest w zestawie, spróbuj ją załadować
                    $startFlashcard = Flashcard::with('upload:id,filename,original_name')
                        ->where('id', $validated['start'])
                        ->where('user_id', $user->id)
                        ->first();

                    if ($startFlashcard) {
                        $flashcards->prepend($startFlashcard);
                    }
                }

                if ($startFlashcard) {
                    // Przenieś startową fiszkę na początek
                    $flashcards = $flashcards->reject(fn($f) => $f->id === $startFlashcard->id);
                    $flashcards->prepend($startFlashcard);
                }
            }

            // Losowe wymieszanie (oprócz pierwszej jeśli start)
            if (isset($validated['start']) && $flashcards->count() > 1) {
                $first = $flashcards->shift();
                $rest = $flashcards->shuffle();
                $flashcards = collect([$first])->merge($rest);
            } else {
                $flashcards = $flashcards->shuffle();
            }
        }

        // Serializuj fiszki do spójnego formatu
        $serializedFlashcards = $flashcards->map(fn($f) => $this->serializeFlashcard($f))->values();

        // =====================================================
        // ZWRÓĆ WIDOK - zawsze, nawet gdy brak fiszek!
        // Frontend obsłuży pusty stan jako "Wszystko zrobione"
        // =====================================================
        return Inertia::render('Flashcard/Review', [
            'flashcards' => $serializedFlashcards,
            'stats' => $this->service->getUserStats($user->id),
            'filters' => $filters,
            'sessionInfo' => [
                'completed' => $flashcards->isEmpty() && $totalFlashcardsCount > 0,
                'noFlashcards' => $totalFlashcardsCount === 0,
                'hasDueCards' => $hasDueCards,
                'hasNewCards' => $hasNewCards,
                'totalInFilter' => $totalFlashcardsCount,
                'sessionSize' => $flashcards->count(),
            ],
        ]);
    }

    /**
     * 👁️ POKAŻ pojedynczą fiszkę
     */
    public function show(Flashcard $flashcard): Response
    {
        Gate::authorize('view', $flashcard);

        $flashcard->load('upload:id,filename,original_name');

        return Inertia::render('Flashcard/Show', [
            'flashcard' => $flashcard,
        ]);
    }

    /**
     * ✏️ UTWÓRZ nową fiszkę (user-created)
     */
    public function store(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'upload_id' => 'required|exists:uploads,id',
            'question' => 'required|string|max:2000',
            'answer' => 'required|string|max:5000',
            'category' => 'nullable|string|max:50',
            'difficulty' => 'nullable|in:easy,medium,hard',
        ]);

        // Verify user owns the upload
        $upload = Upload::findOrFail($validated['upload_id']);
        Gate::authorize('view', $upload);

        $flashcard = Flashcard::create([
            'upload_id' => $validated['upload_id'],
            'user_id' => $request->user()->id,
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'category' => $validated['category'] ?? 'Własna',
            'difficulty' => $validated['difficulty'] ?? 'medium',
            'is_user_created' => true,
            'order' => $upload->flashcards()->max('order') + 1,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'flashcard' => $flashcard,
                'message' => 'Fiszka została utworzona!',
            ]);
        }

        return back()->with('success', 'Fiszka została utworzona!');
    }

    /**
     * ✏️ AKTUALIZUJ fiszkę
     */
    public function update(Request $request, Flashcard $flashcard): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('update', $flashcard);

        $validated = $request->validate([
            'question' => 'required|string|max:2000',
            'answer' => 'required|string|max:5000',
            'category' => 'nullable|string|max:50',
            'difficulty' => 'nullable|in:easy,medium,hard',
        ]);

        $flashcard->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'flashcard' => $flashcard->fresh(),
                'message' => 'Fiszka została zaktualizowana!',
            ]);
        }

        return back()->with('success', 'Fiszka została zaktualizowana!');
    }

    /**
     * 🎯 RĘCZNE WYGENEROWANIE fiszek dla uploadu
     */
    public function generate(Request $request, Upload $upload): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('view', $upload);

        // Check if this is a pure AJAX request
        $isPureAjax = ($request->wantsJson() || $request->ajax()) && !$request->header('X-Inertia');

        if (!$upload->processingJob || !$upload->processingJob->isCompleted()) {
            $message = 'Plik nie został jeszcze przetworzony. Spróbuj za chwilę.';
            if ($isPureAjax) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }
            return back()->with('error', $message);
        }

        $validated = $request->validate([
            'count' => 'sometimes|integer|min:5|max:50',
        ]);

        $count = $validated['count'] ?? 15;

        // Delete existing flashcards to allow regeneration (matching Podcast/Quiz pattern)
        $existingCount = $upload->flashcards()->count();
        if ($existingCount > 0) {
            $upload->flashcards()->delete();
        }

        // Set flag for polling to work + processing timestamp for stuck detection
        $upload->update([
            'generate_flashcards' => true,
            'flashcards_processing_at' => now(),
        ]);

        GenerateFlashcards::dispatch($upload, $count);

        $message = "Generujemy {$count} fiszek w tle. Powiadomimy Cię gdy będą gotowe.";

        if ($isPureAjax) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    /**
     * ✅ OZNACZ ODPOWIEDŹ (Spaced Repetition) - UNIWERSALNA METODA
     *
     * Zwraca pełny, zaktualizowany obiekt fiszki do synchronizacji frontendu.
     * Działa identycznie dla Trybu Nauki i Trybu Przeglądania.
     */
    public function review(Request $request, Flashcard $flashcard): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $flashcard);

        $validated = $request->validate([
            'quality' => 'required|in:again,hard,good',
        ]);

        // Zapisz odpowiedź (aktualizuje SRS metadata)
        $flashcard->recordReview($validated['quality']);

        // Przeładuj relację upload dla pełnych danych
        $flashcard->load('upload:id,filename,original_name');

        // Log activity for streak tracking
        try {
            \App\Models\UserActivity::log(
                $request->user()->id,
                \App\Models\UserActivity::TYPE_FLASHCARD_REVIEW,
                [
                    'flashcard_id' => $flashcard->id,
                    'quality' => $validated['quality'],
                    'new_interval' => $flashcard->interval_days,
                    'new_repetitions' => $flashcard->repetitions,
                ]
            );
        } catch (\Exception $e) {
            // Silently fail if table doesn't exist yet
        }

        // Zawsze zwracaj JSON dla spójności (AJAX requests)
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'flashcard' => $this->serializeFlashcard($flashcard),
                'message' => $this->getReviewMessage($validated['quality'], $flashcard),
            ]);
        }

        return back()->with('success', 'Odpowiedź zapisana!');
    }

    /**
     * Generuj przyjazny komunikat po ocenie fiszki
     */
    private function getReviewMessage(string $quality, Flashcard $flashcard): string
    {
        return match ($quality) {
            'again' => 'Powtórzysz jutro. Nie poddawaj się!',
            'hard' => "Następna powtórka za {$flashcard->interval_days} " .
                      ($flashcard->interval_days === 1 ? 'dzień' : 'dni') . '.',
            'good' => "Świetnie! Następna powtórka za {$flashcard->interval_days} " .
                      ($flashcard->interval_days === 1 ? 'dzień' : 'dni') . '.',
            default => 'Odpowiedź zapisana!',
        };
    }

    /**
     * 🗑️ USUŃ fiszkę
     */
    public function destroy(Request $request, Flashcard $flashcard): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('delete', $flashcard);

        $upload = $flashcard->upload;
        $flashcard->delete();

        // Reset generation flag to prevent auto-regeneration loop when all flashcards deleted
        if ($upload && $upload->flashcards()->count() === 0) {
            $upload->update(['generate_flashcards' => false]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Fiszka została usunięta.',
            ]);
        }

        return redirect()
            ->route('flashcards.index')
            ->with('success', 'Fiszka została usunięta.');
    }

    /**
     * 🗑️ USUŃ WSZYSTKIE fiszki dla danego uploadu
     */
    public function destroyAll(Request $request, Upload $upload): \Illuminate\Http\JsonResponse
    {
        Gate::authorize('delete', $upload);

        $count = $upload->flashcards()->count();
        $upload->flashcards()->delete();

        // Reset generation flag to prevent auto-regeneration loop
        $upload->update(['generate_flashcards' => false]);

        return response()->json([
            'success' => true,
            'message' => "Usunięto {$count} fiszek.",
            'deleted_count' => $count,
        ]);
    }
}