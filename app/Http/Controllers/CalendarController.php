<?php

namespace App\Http\Controllers;

use App\Models\StudySession;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $userId = $request->user()->id;

        // Get all sessions for current user (last 90 days), grouped by date
        $rawSessions = StudySession::where('user_id', $userId)
            ->where('session_date', '>=', now()->subDays(90))
            ->get(['session_date', 'focus_minutes', 'completed_pomodoros']);

        // Group by date and sum values
        $groupedSessions = $rawSessions->groupBy(fn($s) => $s->session_date->format('Y-m-d'))
            ->map(fn($group, $date) => [
                'session_date' => $date,
                'focus_minutes' => $group->sum('focus_minutes'),
                'completed_pomodoros' => $group->sum('completed_pomodoros'),
            ])
            ->values();

        // Weekly stats
        $weeklyData = StudySession::where('user_id', $userId)
            ->where('session_date', '>=', now()->subDays(7))
            ->selectRaw('SUM(focus_minutes) as total_focus, SUM(completed_pomodoros) as total_pomodoros')
            ->first();

        // Calculate streak
        $streak = 0;
        $checkDate = now()->startOfDay();
        while (true) {
            $hasSession = StudySession::where('user_id', $userId)
                ->whereDate('session_date', $checkDate)
                ->where('completed_pomodoros', '>', 0)
                ->exists();

            if (!$hasSession && $checkDate->isToday()) {
                $checkDate = $checkDate->subDay();
                continue;
            }

            if ($hasSession) {
                $streak++;
                $checkDate = $checkDate->subDay();
            } else {
                break;
            }
        }

        return Inertia::render('Calendar/Index', [
            'sessions' => $groupedSessions,
            'weeklyStats' => [
                'total_focus' => (int) ($weeklyData->total_focus ?? 0),
                'total_pomodoros' => (int) ($weeklyData->total_pomodoros ?? 0),
                'streak' => $streak,
            ],
        ]);
    }
}
