<?php

namespace App\Http\Controllers;

use App\Services\AchievementService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AchievementController extends Controller
{
    public function __construct(
        protected AchievementService $service
    ) {}

    /**
     * Display achievements page
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Auto-unlock achievements based on current progress
        $this->service->checkAndUnlock($user);

        // Refresh user to get updated achievements
        $user->refresh();

        $progress = $this->service->getProgressForUser($user);

        // Group by category
        $grouped = collect($progress)->groupBy('category')->map(fn($items) => $items->values());

        // Stats
        $totalUnlocked = collect($progress)->where('is_unlocked', true)->count();
        $totalAchievements = count($progress);

        return Inertia::render('Achievements/Index', [
            'achievements' => $grouped,
            'stats' => [
                'total' => $totalAchievements,
                'unlocked' => $totalUnlocked,
                'percentage' => $totalAchievements > 0 ? round(($totalUnlocked / $totalAchievements) * 100) : 0,
            ],
        ]);
    }

    /**
     * Check and unlock achievements (called after actions)
     */
    public function check(Request $request): array
    {
        $unlocked = $this->service->checkAndUnlock($request->user());

        return [
            'unlocked' => $unlocked,
        ];
    }
}
