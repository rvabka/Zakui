<?php
// filepath: /Users/wiktorstefaniak/Desktop/Summly/app/Http/Controllers/DashboardController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $stats = [
            'uploads' => [
                'total' => $user->uploads()->count(),
                'this_week' => $user->uploads()
                    ->where('created_at', '>=', Carbon::now()->startOfWeek())
                    ->count(),
            ],
            'materials' => [
                'summaries' => $user->summaries()->count(),
                'flashcards' => $user->flashcards()->count(),
                'quizzes' => $user->quizzes()->count(),
            ],
            'flashcards' => [
                'total' => $user->flashcards()->count(),
                'due_today' => $user->flashcards()
                    ->dueForReview()
                    ->count(),
                'reviewed_today' => $user->flashcards()
                    ->whereDate('last_reviewed_at', Carbon::today())
                    ->count(),
            ],
            'streak' => $this->calculateStreak($user),
        ];

        $recentUploads = $this->getRecentUploads($user);

        $hour = Carbon::now()->hour;

        if ($hour >= 5 && $hour < 12) {
            $greeting = 'Hej!';
            $timeContext = 'morning';
        } elseif ($hour >= 12 && $hour < 18) {
            $greeting = 'Yo 👋';
            $timeContext = 'afternoon';
        } elseif ($hour >= 18 && $hour < 22) {
            $greeting = 'Siema!';
            $timeContext = 'evening';
        } else {
            $greeting = 'Nocna nauka? 🌙';
            $timeContext = 'night';
        }

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recentUploads' => $recentUploads, // ✅ Zmienione!
            'greeting' => $greeting,
            'timeContext' => $timeContext,
        ]);
    }

    /**
     * Oblicz serię dni nauki (comprehensive activity tracking)
     */
    private function calculateStreak($user)
    {
        // Try to use UserActivity table first (comprehensive tracking)
        try {
            $activityDates = \App\Models\UserActivity::where('user_id', $user->id)
                ->where('activity_date', '>=', Carbon::now()->subDays(365))
                ->selectRaw('activity_date')
                ->groupBy('activity_date')
                ->orderByDesc('activity_date')
                ->pluck('activity_date')
                ->toArray();

            if (!empty($activityDates)) {
                return $this->calculateStreakFromDates($activityDates);
            }
        } catch (\Exception $e) {
            // UserActivity table doesn't exist yet - fallback to legacy
        }

        // Fallback: Get activity from flashcards + quizzes
        $flashcardDates = $user->flashcards()
            ->where('last_reviewed_at', '>=', Carbon::now()->subDays(30))
            ->selectRaw('DATE(last_reviewed_at) as activity_date')
            ->groupBy('activity_date')
            ->pluck('activity_date')
            ->toArray();

        $quizDates = $user->quizzes()
            ->where('status', 'completed')
            ->where('updated_at', '>=', Carbon::now()->subDays(30))
            ->selectRaw('DATE(updated_at) as activity_date')
            ->groupBy('activity_date')
            ->pluck('activity_date')
            ->toArray();

        $allDates = collect(array_merge($flashcardDates, $quizDates))
            ->unique()
            ->sort()
            ->reverse()
            ->values()
            ->toArray();

        return $this->calculateStreakFromDates($allDates);
    }

    /**
     * Calculate streak from array of dates (sorted desc)
     */
    private function calculateStreakFromDates(array $dates): int
    {
        if (empty($dates)) {
            return 0;
        }

        $streak = 0;
        $today = Carbon::today();
        $yesterday = $today->copy()->subDay();

        // Sort dates descending
        $sortedDates = collect($dates)
            ->map(fn($d) => Carbon::parse($d)->format('Y-m-d'))
            ->unique()
            ->sort()
            ->reverse()
            ->values()
            ->toArray();

        $lastDate = Carbon::parse($sortedDates[0]);

        // Must have activity today or yesterday to have a streak
        if (!$lastDate->isSameDay($today) && !$lastDate->isSameDay($yesterday)) {
            return 0;
        }

        // Start counting from yesterday if no activity today
        $checkDate = $lastDate->isSameDay($today) ? $today : $yesterday;
        $streak = 1;

        // Count consecutive days backwards
        for ($i = 1; $i < count($sortedDates); $i++) {
            $currentDate = Carbon::parse($sortedDates[$i]);
            $expectedDate = $checkDate->copy()->subDays($i);

            if ($currentDate->isSameDay($expectedDate)) {
                $streak++;
            } else {
                break;
            }
        }

        return $streak;
    }

    private function getRecentUploads($user)
    {
        return $user->uploads()
            ->with(['summaries', 'flashcards', 'quizzes', 'processingJob', 'audioCasts'])
            ->latest('updated_at')
            ->limit(6)
            ->get()
            ->map(function ($upload) {
                // Statystyki materiałów
                $summariesCount = $upload->summaries->count();
                $flashcardsCount = $upload->flashcards->count();
                $quizzesCount = $upload->quizzes->count();

                // Podcast status
                $podcastStatus = 'none';
                if ($upload->audioCasts->count() > 0) {
                    $latestPodcast = $upload->audioCasts->sortByDesc('created_at')->first();
                    if ($latestPodcast->status === 'completed') {
                        $podcastStatus = 'ready';
                    } elseif (in_array($latestPodcast->status, ['pending', 'generating_script', 'synthesizing'])) {
                        $podcastStatus = 'processing';
                    } elseif ($latestPodcast->status === 'failed') {
                        $podcastStatus = 'failed';
                    }
                }

                // Postęp fiszek
                $totalFlashcards = $flashcardsCount;
                $reviewedFlashcards = $upload->flashcards->where('repetitions', '>', 0)->count();
                $flashcardsProgress = $totalFlashcards > 0
                    ? round(($reviewedFlashcards / $totalFlashcards) * 100)
                    : 0;

                // Dostępne materiały
                $availableMaterials = [];
                if ($summariesCount > 0) $availableMaterials[] = 'summary';
                if ($flashcardsCount > 0) $availableMaterials[] = 'flashcards';
                if ($quizzesCount > 0) $availableMaterials[] = 'quiz';

                return [
                    'id' => $upload->id,
                    'title' => $upload->filename,
                    'original_name' => $upload->original_name,
                    'status' => $upload->status,
                    'file_size' => $upload->file_size,
                    'mime_type' => $upload->mime_type,
                    'created_at' => $upload->created_at,
                    'updated_at' => $upload->updated_at,
                    'ai_title' => $upload->ai_title,

                    // ✅ Statystyki materiałów
                    'materials' => [
                        'summaries' => $summariesCount,
                        'flashcards' => $flashcardsCount,
                        'quizzes' => $quizzesCount,
                        'total' => $summariesCount + $flashcardsCount + $quizzesCount,
                    ],

                    // ✅ Postęp
                    'progress' => [
                        'flashcards' => [
                            'total' => $totalFlashcards,
                            'reviewed' => $reviewedFlashcards,
                            'percent' => $flashcardsProgress,
                        ],
                    ],

                    // ✅ Dostępne akcje
                    'available_materials' => $availableMaterials,

                    // ✅ Podcast data
                    'has_requested_podcast' => (bool) $upload->generate_podcast,
                    'podcast_status' => $podcastStatus,

                    // ✅ Quick actions URLs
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
            })
            ->toArray();
    }
}