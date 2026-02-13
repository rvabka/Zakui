<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingCompleted
{
    /**
     * Routes to exclude from onboarding check
     */
    protected array $except = [
        'onboarding*',
        'logout',
        'login',
        'register',
        'password*',
        'email/verify*',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Skip if no user or if user has completed onboarding
        if (!$user || $user->onboarding_completed) {
            return $next($request);
        }

        // Check if current route is in exceptions
        foreach ($this->except as $pattern) {
            if ($request->is($pattern)) {
                return $next($request);
            }
        }

        // Redirect to onboarding
        return redirect()->route('onboarding.index');
    }
}
