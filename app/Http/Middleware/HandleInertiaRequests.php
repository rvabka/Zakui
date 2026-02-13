<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
            ],
            'sidebarStats' => $user ? [
                'uploads' => $user->uploads()->count(),
                'summaries' => $user->summaries()->count(),
                'flashcards' => $user->flashcards()->count(),
                'quizzes' => $user->quizzes()->count(),
                'podcasts' => \App\Models\AudioCast::where('user_id', $user->id)->count(),
                'folders' => $user->folders()->withCount('uploads')->orderBy('name')->get(),
            ] : null,
            'studySessions' => $user ? $user->studySessions()
                ->where('session_date', '>=', now()->subDays(60)->toDateString())
                ->get(['session_date', 'completed_pomodoros', 'focus_minutes'])
                ->groupBy(fn($s) => $s->session_date->format('Y-m-d'))
                ->map(fn($group, $date) => [
                    'session_date' => $date,
                    'completed_pomodoros' => $group->sum('completed_pomodoros'),
                    'focus_minutes' => $group->sum('focus_minutes'),
                ])
                ->values()
                ->toArray() : [],
        ];
    }
}
