<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class OnboardingController extends Controller
{
    /**
     * Display the onboarding wizard.
     */
    public function index()
    {
        $user = Auth::user();

        // If already completed, redirect to dashboard
        if ($user->hasCompletedOnboarding()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Onboarding/Index', [
            'questions' => config('onboarding.questions'),
            'currentPreferences' => $user->preferences ?? [],
        ]);
    }

    /**
     * Store the user's preferences.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'goal' => 'required|string|in:exam,exploration,career,hobby',
            'time' => 'required|string|in:plenty,rush,weekends,evenings',
            'tone' => 'required|string|in:formal,casual,storytelling',
            'attitude' => 'required|string|in:stress,curiosity,routine,motivation',
            'format' => 'required|string|in:short,detailed,bullets',
        ]);

        $user = Auth::user();
        $user->update([
            'preferences' => $validated,
            'onboarding_completed' => true,
        ]);

        return redirect()->route('dashboard')->with('success', 'Profil utworzony! Zaczynamy naukę 🚀');
    }

    /**
     * Skip onboarding (set defaults).
     */
    public function skip()
    {
        $user = Auth::user();
        $user->update([
            'preferences' => [
                'goal' => 'exploration',
                'time' => 'rush',
                'tone' => 'casual',
                'attitude' => 'curiosity',
                'format' => 'bullets',
            ],
            'onboarding_completed' => true,
        ]);

        return redirect()->route('dashboard');
    }
}
