<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\Upload;
use App\Jobs\GenerateQuiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class QuizController extends Controller
{
    /**
     * Lista quizów użytkownika
     */
    public function index(Request $request): Response
    {
        $query = $request->user()->quizzes()->with('upload:id,filename,original_name,ai_title');

        // Filtr statusu
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filtr folderu
        if ($request->filled('folder')) {
            $query->whereHas('upload', fn($q) => $q->where('folder_id', $request->folder));
        }

        // Wyszukiwanie
        if ($request->filled('search')) {
            $searchTerm = '%' . $request->search . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'ILIKE', $searchTerm)
                  ->orWhereHas('upload', function ($uq) use ($searchTerm) {
                      $uq->where('ai_title', 'ILIKE', $searchTerm)
                        ->orWhere('original_name', 'ILIKE', $searchTerm);
                  });
            });
        }

        $quizzes = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total' => $request->user()->quizzes()->count(),
            'completed' => $request->user()->quizzes()->completed()->count(),
            'in_progress' => $request->user()->quizzes()->inProgress()->count(),
            'draft' => $request->user()->quizzes()->draft()->count(),
            'average_score' => $request->user()->quizzes()->completed()->avg('percentage') ?? 0,
        ];

        // Folders for navigation
        $folders = $request->user()->folders()->withCount('uploads')->orderBy('name')->get();
        $currentFolder = $request->filled('folder')
            ? $folders->firstWhere('id', $request->folder)
            : null;

        return Inertia::render('Quiz/Index', [
            'quizzes' => $quizzes,
            'stats' => $stats,
            'filters' => $request->only(['status', 'folder', 'search']),
            'folders' => $folders,
            'currentFolder' => $currentFolder,
        ]);
    }

    /**
     * Podgląd quizu
     */
    public function show(Quiz $quiz): Response
    {
        Gate::authorize('view', $quiz);

        $quiz->load('upload:id,filename,original_name,ai_title');

        return Inertia::render('Quiz/Show', [
            'quiz' => $quiz,
        ]);
    }

    /**
     * Strona rozwiązywania quizu
     */
    public function take(Quiz $quiz): Response
    {
        Gate::authorize('view', $quiz);

        // Jeśli quiz nie został jeszcze rozpoczęty, rozpocznij go
        if ($quiz->status === 'draft') {
            $quiz->start();
        }

        $quiz->load('upload:id,filename,original_name,ai_title');

        return Inertia::render('Quiz/Take', [
            'quiz' => $quiz,
        ]);
    }

    /**
     * Rozpocznij quiz
     */
    public function start(Request $request, Quiz $quiz): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('update', $quiz);

        // Check if this is a pure AJAX request (not Inertia)
        // Inertia requests have X-Inertia header, pure AJAX doesn't
        $isPureAjax = ($request->wantsJson() || $request->ajax()) && !$request->header('X-Inertia');

        // If quiz is already in progress or completed, just redirect/return success
        if ($quiz->status === 'in_progress') {
            if ($isPureAjax) {
                return response()->json([
                    'success' => true,
                    'quiz' => $quiz->fresh(),
                    'message' => 'Quiz already in progress',
                ]);
            }
            return redirect()->route('quizzes.take', $quiz);
        }

        if ($quiz->status === 'completed') {
            if ($isPureAjax) {
                return response()->json([
                    'success' => true,
                    'quiz' => $quiz->fresh(),
                    'message' => 'Quiz already completed',
                ]);
            }
            return redirect()->route('quizzes.results', $quiz);
        }

        try {
            $quiz->start();

            if ($isPureAjax) {
                return response()->json([
                    'success' => true,
                    'quiz' => $quiz->fresh(),
                ]);
            }

            return redirect()->route('quizzes.take', $quiz);
        } catch (\Exception $e) {
            Log::error('Failed to start quiz', ['quiz_id' => $quiz->id, 'error' => $e->getMessage()]);

            if ($isPureAjax) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Zapisz odpowiedź na pytanie
     */
    public function answer(Request $request, Quiz $quiz): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('update', $quiz);

        $validated = $request->validate([
            'question_id' => 'required|integer',
            'answer' => 'required|integer|min:0|max:3',
        ]);

        // Ensure quiz is in progress (auto-start if draft)
        if ($quiz->status === 'draft') {
            $quiz->start();
        }

        $quiz->saveAnswer($validated['question_id'], $validated['answer']);

        // For AJAX requests, return JSON
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'saved_answer' => [
                    'question_id' => $validated['question_id'],
                    'answer' => $validated['answer'],
                ],
            ]);
        }

        return back();
    }

    /**
     * Zapisz wszystkie odpowiedzi i zakończ quiz
     */
    public function submit(Request $request, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('update', $quiz);

        $validated = $request->validate([
            'answers' => 'required|array',
            'answers.*' => 'nullable|integer|min:0|max:3',
        ]);

        // Zapisz wszystkie odpowiedzi
        foreach ($validated['answers'] as $questionId => $answer) {
            if ($answer !== null) {
                $quiz->saveAnswer((int) $questionId, $answer);
            }
        }

        // Ukończ quiz
        $quiz->complete();

        // Log activity for streak tracking
        try {
            \App\Models\UserActivity::log(
                $request->user()->id,
                \App\Models\UserActivity::TYPE_QUIZ_COMPLETED,
                ['quiz_id' => $quiz->id, 'percentage' => $quiz->percentage]
            );
        } catch (\Exception $e) {
            // Silently fail if table doesn't exist yet
        }

        Log::info('Quiz completed', [
            'quiz_id' => $quiz->id,
            'user_id' => $quiz->user_id,
            'score' => $quiz->score,
            'percentage' => $quiz->percentage,
        ]);

        // Stay on current page for Study Mode
        return back();
    }

    /**
     * Wyniki quizu
     */
    public function results(Quiz $quiz): Response|RedirectResponse
    {
        Gate::authorize('view', $quiz);

        if ($quiz->status !== 'completed') {
            return redirect()->route('quizzes.take', $quiz);
        }

        $quiz->load('upload:id,filename,original_name,ai_title');

        return Inertia::render('Quiz/Results', [
            'quiz' => $quiz,
        ]);
    }

    /**
     * Usuń quiz
     */
    public function destroy(Quiz $quiz): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('delete', $quiz);

        $upload = $quiz->upload;
        $quiz->delete();

        // Reset generation flag to prevent auto-regeneration loop
        if ($upload && $upload->quizzes()->count() === 0) {
            $upload->update(['generate_quiz' => false]);
        }

        // Return JSON for AJAX requests (matching PodcastController pattern)
        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Quiz został usunięty.',
            ]);
        }

        return redirect()->route('quizzes.index')->with('success', 'Quiz został usunięty.');
    }

    /**
     * Resetuj quiz (pozwól rozwiązać ponownie)
     */
    public function reset(Request $request, Quiz $quiz): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('update', $quiz);

        // Check if this is a pure AJAX request (not Inertia)
        $isPureAjax = ($request->wantsJson() || $request->ajax()) && !$request->header('X-Inertia');

        try {
            $quiz->update([
                'status' => 'draft',
                'user_answers' => null,
                'score' => null,
                'max_score' => null,
                'percentage' => null,
                'time_spent' => null,
                'feedback' => null,
                'weak_areas' => null,
                'started_at' => null,
                'completed_at' => null,
            ]);

            // For pure AJAX requests (from tabs), return JSON
            if ($isPureAjax) {
                return response()->json([
                    'success' => true,
                    'quiz' => $quiz->fresh(),
                ]);
            }

            // For Inertia requests, redirect back with fresh data
            return back();
        } catch (\Exception $e) {
            Log::error('Failed to reset quiz', ['quiz_id' => $quiz->id, 'error' => $e->getMessage()]);

            if ($isPureAjax) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
            }

            return back()->with('error', 'Nie udało się zresetować quizu');
        }
    }

    /**
     * ✏️ Aktualizuj pytanie w quizie
     */
    public function updateQuestion(Request $request, Quiz $quiz): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('update', $quiz);

        $validated = $request->validate([
            'question_id' => 'required|integer',
            'question' => 'required|string|max:2000',
            'options' => 'required|array|min:2|max:6',
            'options.*' => 'required|string|max:500',
            'correct_answer' => 'required|integer|min:0',
        ]);

        $questions = $quiz->questions;
        $questionIndex = collect($questions)->search(fn($q) => $q['id'] === $validated['question_id']);

        if ($questionIndex === false) {
            return response()->json(['success' => false, 'message' => 'Pytanie nie znalezione'], 404);
        }

        $questions[$questionIndex] = [
            'id' => $validated['question_id'],
            'question' => $validated['question'],
            'options' => $validated['options'],
            'correct_answer' => $validated['correct_answer'],
            'is_user_created' => $questions[$questionIndex]['is_user_created'] ?? false,
        ];

        $quiz->update(['questions' => $questions]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'quiz' => $quiz->fresh(),
                'message' => 'Pytanie zostało zaktualizowane!',
            ]);
        }

        return back()->with('success', 'Pytanie zostało zaktualizowane!');
    }

    /**
     * ➕ Dodaj nowe pytanie do quizu
     */
    public function addQuestion(Request $request, Quiz $quiz): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('update', $quiz);

        $validated = $request->validate([
            'question' => 'required|string|max:2000',
            'options' => 'required|array|min:2|max:6',
            'options.*' => 'required|string|max:500',
            'correct_answer' => 'required|integer|min:0',
        ]);

        $questions = $quiz->questions ?? [];
        $newId = count($questions) > 0 ? max(array_column($questions, 'id')) + 1 : 0;

        $questions[] = [
            'id' => $newId,
            'question' => $validated['question'],
            'options' => $validated['options'],
            'correct_answer' => $validated['correct_answer'],
            'is_user_created' => true,
        ];

        $quiz->update(['questions' => $questions]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'quiz' => $quiz->fresh(),
                'question_id' => $newId,
                'message' => 'Pytanie zostało dodane!',
            ]);
        }

        return back()->with('success', 'Pytanie zostało dodane!');
    }

    /**
     * 🗑️ Usuń pytanie z quizu
     */
    public function deleteQuestion(Request $request, Quiz $quiz): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('update', $quiz);

        $validated = $request->validate([
            'question_id' => 'required|integer',
        ]);

        $questions = $quiz->questions;
        $questions = array_values(array_filter($questions, fn($q) => $q['id'] !== $validated['question_id']));

        if (count($questions) === 0) {
            return response()->json(['success' => false, 'message' => 'Quiz musi mieć przynajmniej 1 pytanie'], 422);
        }

        $quiz->update(['questions' => $questions]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'quiz' => $quiz->fresh(),
                'message' => 'Pytanie zostało usunięte!',
            ]);
        }

        return back()->with('success', 'Pytanie zostało usunięte!');
    }

    /**
     * 🎯 RĘCZNE WYGENEROWANIE quizu dla uploadu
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
            'count' => 'sometimes|integer|min:5|max:30',
        ]);

        $count = $validated['count'] ?? 10;

        // Delete existing quizzes to allow regeneration
        $existingCount = $upload->quizzes()->count();
        if ($existingCount > 0) {
            $upload->quizzes()->delete();
        }

        // Set flag for polling to work
        $upload->update(['generate_quiz' => true]);

        GenerateQuiz::dispatch($upload, $count);

        $message = "Generujemy quiz z {$count} pytaniami w tle. Powiadomimy Cię gdy będzie gotowy.";

        if ($isPureAjax) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}
