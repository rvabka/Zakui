<?php

namespace App\Http\Controllers;

use App\Models\StudySession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudySessionController extends Controller
{
    /**
     * Get today's study stats for a specific upload
     */
    public function show(Request $request, ?int $uploadId = null): JsonResponse
    {
        $session = StudySession::getOrCreateToday($request->user()->id, $uploadId);

        // Also get total stats for all time
        $totalStats = StudySession::where('user_id', $request->user()->id)
            ->when($uploadId, fn($q) => $q->where('upload_id', $uploadId))
            ->selectRaw('SUM(focus_minutes) as total_focus, SUM(completed_pomodoros) as total_pomodoros')
            ->first();

        return response()->json([
            'today' => [
                'focus_minutes' => $session->focus_minutes,
                'break_minutes' => $session->break_minutes,
                'completed_pomodoros' => $session->completed_pomodoros,
            ],
            'total' => [
                'focus_minutes' => (int) $totalStats->total_focus,
                'completed_pomodoros' => (int) $totalStats->total_pomodoros,
            ],
        ]);
    }

    /**
     * Record completed focus session
     */
    public function completeFocus(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'upload_id' => 'nullable|exists:uploads,id',
            'minutes' => 'required|integer|min:1|max:60',
        ]);

        $session = StudySession::getOrCreateToday(
            $request->user()->id,
            $validated['upload_id'] ?? null
        );

        $session->addFocusTime($validated['minutes']);
        $session->completePomodoro();

        // Log activity for streak tracking
        try {
            \App\Models\UserActivity::log(
                $request->user()->id,
                \App\Models\UserActivity::TYPE_POMODORO_COMPLETED,
                ['minutes' => $validated['minutes'], 'upload_id' => $validated['upload_id'] ?? null]
            );
        } catch (\Exception $e) {
            // Silently fail if table doesn't exist yet
        }

        return back();
    }

    /**
     * Record break time
     */
    public function completeBreak(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'upload_id' => 'nullable|exists:uploads,id',
            'minutes' => 'required|integer|min:1|max:30',
        ]);

        $session = StudySession::getOrCreateToday(
            $request->user()->id,
            $validated['upload_id'] ?? null
        );

        $session->addBreakTime($validated['minutes']);

        return response()->json([
            'success' => true,
        ]);
    }

    /**
     * Get weekly summary
     */
    public function weekly(Request $request): JsonResponse
    {
        $sessions = StudySession::where('user_id', $request->user()->id)
            ->where('session_date', '>=', now()->subDays(7))
            ->orderBy('session_date')
            ->get()
            ->groupBy(fn($s) => $s->session_date->format('Y-m-d'));

        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $dayData = $sessions->get($date, collect());
            $days[] = [
                'date' => $date,
                'day' => now()->subDays($i)->locale('pl')->isoFormat('ddd'),
                'focus_minutes' => $dayData->sum('focus_minutes'),
                'pomodoros' => $dayData->sum('completed_pomodoros'),
            ];
        }

        return response()->json([
            'days' => $days,
            'total_focus' => collect($days)->sum('focus_minutes'),
            'total_pomodoros' => collect($days)->sum('pomodoros'),
        ]);
    }
}
