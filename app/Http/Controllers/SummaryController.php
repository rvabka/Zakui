<?php

namespace App\Http\Controllers;

use App\Models\Summary;
use App\Models\Upload;
use App\Jobs\GenerateSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Barryvdh\DomPDF\Facade\Pdf;

class SummaryController extends Controller
{
    /**
     * Lista streszczeń użytkownika
     */
    public function index(Request $request): Response
    {
        $query = $request->user()
            ->summaries()
            ->with('upload:id,filename,original_name,ai_title');

        // Filtr folderu
        if ($request->filled('folder')) {
            $query->whereHas('upload', fn($q) => $q->where('folder_id', $request->folder));
        }

        $summaries = $query->latest()->paginate(20)->withQueryString();

        // Folders for navigation
        $folders = $request->user()->folders()->withCount('uploads')->orderBy('name')->get();
        $currentFolder = $request->filled('folder')
            ? $folders->firstWhere('id', $request->folder)
            : null;

        return Inertia::render('Summaries/Index', [
            'summaries' => $summaries,
            'filters' => $request->only(['folder']),
            'folders' => $folders,
            'currentFolder' => $currentFolder,
        ]);
    }

    /**
     * Pokaż szczegóły streszczenia
     */
    public function show(Request $request, Summary $summary): Response
    {
        Gate::authorize('view', $summary);

        $summary->load('upload');

        // Log activity for streak tracking
        try {
            \App\Models\UserActivity::log(
                $request->user()->id,
                \App\Models\UserActivity::TYPE_SUMMARY_VIEWED,
                ['summary_id' => $summary->id]
            );
        } catch (\Exception $e) {
            // Silently fail if table doesn't exist yet
        }

        return Inertia::render('Summaries/Show', [
            'summary' => $summary,
        ]);
    }

    /**
     * Wygeneruj streszczenie dla uploadu
     */
    public function store(Request $request, Upload $upload): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('view', $upload);

        // Check if this is a pure AJAX request
        $isPureAjax = ($request->wantsJson() || $request->ajax()) && !$request->header('X-Inertia');

        $validated = $request->validate([
            'type' => 'sometimes|in:short,medium,detailed',
        ]);

        $type = $validated['type'] ?? 'medium';

        try {
            // Sprawdź czy upload ma przetworzony tekst
            if (!$upload->processingJob || !$upload->processingJob->isCompleted()) {
                $message = 'Plik nie został jeszcze przetworzony.';
                if ($isPureAjax) {
                    return response()->json(['success' => false, 'message' => $message], 400);
                }
                return back()->with('error', $message);
            }

            // Delete existing summary of this type to allow regeneration
            $existing = $upload->summaries()
                ->where('type', $type)
                ->first();

            if ($existing) {
                $existing->delete();
            }

            // Set flag for polling to work + processing timestamp for stuck detection
            $upload->update([
                'generate_summary' => true,
                'summary_processing_at' => now(),
            ]);

            // Dispatch job
            GenerateSummary::dispatch($upload, $type);

            Log::info('Summary generation requested', [
                'upload_id' => $upload->id,
                'type' => $type,
                'user_id' => $request->user()->id,
            ]);

            $message = 'Streszczenie jest generowane w tle. Powiadomimy Cię gdy będzie gotowe.';

            if ($isPureAjax) {
                return response()->json(['success' => true, 'message' => $message]);
            }

            return redirect()
                ->route('uploads.show', $upload)
                ->with('success', $message);

        } catch (\Exception $e) {
            Log::error('Summary generation failed', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
            ]);

            $message = 'Błąd podczas generowania: ' . $e->getMessage();
            if ($isPureAjax) {
                return response()->json(['success' => false, 'message' => $message], 500);
            }

            return back()->with('error', $message);
        }
    }

    /**
     * Regeneruj streszczenie
     */
    public function regenerate(Request $request, Summary $summary): RedirectResponse
    {
        Gate::authorize('update', $summary);

        $validated = $request->validate([
            'type' => 'required|in:short,medium,detailed',
        ]);

        try {
            GenerateSummary::dispatch($summary->upload, $validated['type']);

            return redirect()
                ->route('summaries.show', $summary)
                ->with('success', 'Nowe streszczenie jest generowane.');

        } catch (\Exception $e) {
            return back()->with('error', 'Błąd: ' . $e->getMessage());
        }
    }

    /**
     * Aktualizuj streszczenie (edycja manualna)
     */
    public function update(Request $request, Summary $summary): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('update', $summary);

        $validated = $request->validate([
            'content' => 'required|string|min:50',
            'key_points' => 'nullable|array',
            'important_notes' => 'nullable|array',
        ]);

        try {
            $summary->update([
                'content' => $validated['content'],
                'key_points' => $validated['key_points'] ?? [],
                'important_notes' => $validated['important_notes'] ?? [],
                'word_count' => str_word_count($validated['content']),
                'generated_by' => 'hybrid',
            ]);

            // ✅ Dla AJAX żądań zwróć JSON
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Streszczenie zostało zaktualizowane.',
                ]);
            }

            return redirect()
                ->route('summaries.show', $summary)
                ->with('success', 'Streszczenie zostało zaktualizowane.');

        } catch (\Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Błąd: ' . $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Błąd: ' . $e->getMessage());
        }
    }

    /**
     * Usuń streszczenie
     */
    public function destroy(Summary $summary): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('delete', $summary);

        try {
            $uploadId = $summary->upload_id;
            $upload = $summary->upload;
            $summary->delete();

            // Reset generation flag to prevent auto-regeneration loop
            if ($upload && $upload->summaries()->count() === 0) {
                $upload->update(['generate_summary' => false]);
            }

            // Return JSON for AJAX requests (matching PodcastController pattern)
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Streszczenie zostało usunięte.',
                ]);
            }

            return redirect()
                ->route('uploads.show', $uploadId)
                ->with('success', 'Streszczenie zostało usunięte.');


        } catch (\Exception $e) {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Błąd: ' . $e->getMessage(),
                ], 500);
            }
            return back()->with('error', 'Błąd: ' . $e->getMessage());
        }
    }

    /**
     * ✅ Pobierz streszczenie jako PDF
     */
public function downloadPdf(Summary $summary)
{
    Gate::authorize('view', $summary);

    $summary->load('upload');

    try {
        // ✅ Usuń formatowanie Markdown i użyj prostego tekstu
        $content = $summary->content;

        // Usuń znaki Markdown
        $content = preg_replace('/^#+\s*/m', '', $content); // Nagłówki
        $content = preg_replace('/\*\*(.*?)\*\*/', '$1', $content); // Bold
        $content = preg_replace('/\*(.*?)\*/', '$1', $content); // Italic
        $content = preg_replace('/^\*\s/m', '• ', $content); // Listy

        // Podziel na akapity
        $paragraphs = explode("\n\n", $content);

        $pdf = Pdf::loadView('summaries.pdf-simple', [
            'summary' => $summary,
            'paragraphs' => $paragraphs,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOptions([
            'defaultFont' => 'DejaVu Sans',
            'enable_php' => false,
        ]);

        $filename = \Illuminate\Support\Str::ascii($summary->upload->original_name);
        $filename = preg_replace('/[^A-Za-z0-9\-_.]/', '_', $filename);
        $filename = "streszczenie_{$filename}.pdf";

        return $pdf->download($filename);

    } catch (\Exception $e) {
        Log::error('PDF generation failed', [
            'summary_id' => $summary->id,
            'error' => $e->getMessage(),
        ]);

        return back()->with('error', 'Błąd podczas generowania PDF');
    }
}
    /**
     * ✅ Pobierz streszczenie jako TXT
     */
    public function downloadTxt(Summary $summary)
    {
        Gate::authorize('view', $summary);

        $summary->load('upload');

        try {
            // Przygotuj treść
            $content = "# {$summary->upload->original_name}\n\n";
            $content .= "Typ: " . $this->getTypeName($summary->type) . "\n";
            $content .= "Wygenerowane: " . $summary->created_at->format('d.m.Y H:i') . "\n\n";
            $content .= str_repeat('-', 80) . "\n\n";
            $content .= $summary->content;

            // Wygeneruj nazwę pliku
            $filename = \Illuminate\Support\Str::slug(
                $summary->upload->original_name,
                '-',
                'pl'
            );
            $filename = "streszczenie-{$filename}.txt";

            return response($content, 200)
                ->header('Content-Type', 'text/plain; charset=UTF-8')
                ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");

        } catch (\Exception $e) {
            Log::error('TXT download failed', [
                'summary_id' => $summary->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Błąd podczas pobierania: ' . $e->getMessage());
        }
    }

    /**
     * Helper - nazwa typu streszczenia
     */
    private function getTypeName(string $type): string
    {
        return match($type) {
            'short' => 'Krótkie',
            'medium' => 'Średnie',
            'detailed' => 'Szczegółowe',
            default => 'Nieznany',
        };
    }
}