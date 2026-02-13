<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group.
|
*/

// ==========================================
// PUBLIC ROUTES (Guest)
// ==========================================

Route::middleware('guest')->group(function () {
    // Authentication
    Route::post('/register', [AuthController::class, 'register'])
        ->name('api.register');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('api.login');

    // Password Reset
    Route::post('/forgot-password', [PasswordController::class, 'forgotPassword'])
        ->name('api.password.email');

    Route::post('/reset-password', [PasswordController::class, 'resetPassword'])
        ->name('api.password.reset');
});

// ==========================================
// AUTHENTICATED ROUTES
// ==========================================

Route::middleware('auth:sanctum')->group(function () {
    // Current User
    Route::get('/user', [AuthController::class, 'user'])
        ->name('api.user');

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('api.logout');

    Route::post('/logout-all', [AuthController::class, 'logoutAll'])
        ->name('api.logout.all');

    // ==========================================
    // EMAIL VERIFICATION
    // ==========================================

    Route::post('/email/verification-notification', [EmailVerificationController::class, 'sendVerificationEmail'])
        ->middleware('throttle:6,1')
        ->name('api.verification.send');

    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('api.verification.verify');

    Route::get('/email/verification-status', [EmailVerificationController::class, 'status'])
        ->name('api.verification.status');

    // ==========================================
    // PROFILE MANAGEMENT
    // ==========================================

    Route::get('/profile', [ProfileController::class, 'show'])
        ->name('api.profile.show');

    Route::put('/profile', [ProfileController::class, 'update'])
        ->name('api.profile.update');

    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
        ->name('api.profile.avatar.update');

    Route::delete('/profile/avatar', [ProfileController::class, 'deleteAvatar'])
        ->name('api.profile.avatar.delete');
});
