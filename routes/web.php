<?php
// filepath: routes/web.php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\FlashcardController;
use App\Http\Controllers\QuizController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // ==========================================
    // PROFILE
    // ==========================================
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'deleteAvatar'])->name('profile.avatar.delete');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ==========================================
    // UPLOADS
    // ==========================================
    Route::resource('uploads', UploadController::class)->except(['edit']);
    Route::post('/uploads/youtube', [UploadController::class, 'storeYouTube'])
        ->name('uploads.store-youtube');
    Route::delete('/uploads/{upload}/force', [UploadController::class, 'forceDestroy'])
        ->name('uploads.force-destroy');
    Route::get('/uploads/{upload}/download', [UploadController::class, 'download'])
        ->name('uploads.download');
    Route::patch('/uploads/{upload}/rename', [UploadController::class, 'rename'])
        ->name('uploads.rename');
    Route::get('/uploads/{upload}/preview', [UploadController::class, 'preview'])
        ->name('uploads.preview');

    // ==========================================
    // SUMMARIES
    // ==========================================
    Route::get('/summaries', [SummaryController::class, 'index'])
        ->name('summaries.index');
    Route::get('/summaries/{summary}', [SummaryController::class, 'show'])
        ->name('summaries.show');
    Route::post('/uploads/{upload}/summaries', [SummaryController::class, 'store'])
        ->name('summaries.store');
    Route::post('/summaries/{summary}/regenerate', [SummaryController::class, 'regenerate'])
        ->name('summaries.regenerate');
    Route::put('/summaries/{summary}', [SummaryController::class, 'update'])
        ->name('summaries.update');
    Route::delete('/summaries/{summary}', [SummaryController::class, 'destroy'])
        ->name('summaries.destroy');
    Route::get('/summaries/{summary}/download/pdf', [SummaryController::class, 'downloadPdf'])
        ->name('summaries.download.pdf');
    Route::get('/summaries/{summary}/download/txt', [SummaryController::class, 'downloadTxt'])
        ->name('summaries.download.txt');

    // ==========================================
    // FLASHCARDS - ✅ POPRAWIONA KOLEJNOŚĆ!
    // ==========================================

    // 1️⃣ NAJPIERW statyczne route (review) - MUSI być PRZED {flashcard}!
    Route::get('/flashcards/review', [FlashcardController::class, 'reviewSession'])
        ->name('flashcards.review');

    // 2️⃣ POTEM lista fiszek
    Route::get('/flashcards', [FlashcardController::class, 'index'])
        ->name('flashcards.index');

    // 3️⃣ NA KOŃCU dynamiczne route z {flashcard}
    Route::get('/flashcards/{flashcard}', [FlashcardController::class, 'show'])
        ->name('flashcards.show');

    Route::post('/flashcards', [FlashcardController::class, 'store'])
        ->name('flashcards.store');

    Route::put('/flashcards/{flashcard}', [FlashcardController::class, 'update'])
        ->name('flashcards.update');

    Route::post('/flashcards/{flashcard}/review', [FlashcardController::class, 'review'])
        ->name('flashcards.review.submit');

    Route::delete('/flashcards/{flashcard}', [FlashcardController::class, 'destroy'])
        ->name('flashcards.destroy');

    // 4️⃣ Generowanie fiszek dla uploadu
    Route::post('/uploads/{upload}/flashcards/generate', [FlashcardController::class, 'generate'])
        ->name('flashcards.generate');

    // 5️⃣ Usuwanie wszystkich fiszek dla uploadu
    Route::delete('/uploads/{upload}/flashcards', [FlashcardController::class, 'destroyAll'])
        ->name('flashcards.destroy-all');

    // ==========================================
    // QUIZZES
    // ==========================================

    Route::get('/quizzes', [QuizController::class, 'index'])
        ->name('quizzes.index');

    Route::get('/quizzes/{quiz}', [QuizController::class, 'show'])
        ->name('quizzes.show');

    Route::get('/quizzes/{quiz}/take', [QuizController::class, 'take'])
        ->name('quizzes.take');

    Route::post('/quizzes/{quiz}/start', [QuizController::class, 'start'])
        ->name('quizzes.start');

    Route::post('/quizzes/{quiz}/answer', [QuizController::class, 'answer'])
        ->name('quizzes.answer');

    Route::post('/quizzes/{quiz}/submit', [QuizController::class, 'submit'])
        ->name('quizzes.submit');

    Route::get('/quizzes/{quiz}/results', [QuizController::class, 'results'])
        ->name('quizzes.results');

    Route::post('/quizzes/{quiz}/reset', [QuizController::class, 'reset'])
        ->name('quizzes.reset');

    Route::put('/quizzes/{quiz}/question', [QuizController::class, 'updateQuestion'])
        ->name('quizzes.question.update');

    Route::post('/quizzes/{quiz}/question', [QuizController::class, 'addQuestion'])
        ->name('quizzes.question.add');

    Route::delete('/quizzes/{quiz}/question', [QuizController::class, 'deleteQuestion'])
        ->name('quizzes.question.delete');

    Route::delete('/quizzes/{quiz}', [QuizController::class, 'destroy'])
        ->name('quizzes.destroy');

    // 🎯 Generowanie quizu dla uploadu
    Route::post('/uploads/{upload}/quizzes/generate', [QuizController::class, 'generate'])
        ->name('quizzes.generate');

    // ==========================================
    // STUDY SESSIONS (Pomodoro Tracking)
    // ==========================================
    Route::get('/study-sessions/{upload?}', [\App\Http\Controllers\StudySessionController::class, 'show'])
        ->name('study-sessions.show');
    Route::post('/study-sessions/complete-focus', [\App\Http\Controllers\StudySessionController::class, 'completeFocus'])
        ->name('study-sessions.complete-focus');
    Route::post('/study-sessions/complete-break', [\App\Http\Controllers\StudySessionController::class, 'completeBreak'])
        ->name('study-sessions.complete-break');
    Route::get('/study-sessions-weekly', [\App\Http\Controllers\StudySessionController::class, 'weekly'])
        ->name('study-sessions.weekly');

    // ==========================================
    // CALENDAR
    // ==========================================
    Route::get('/calendar', [\App\Http\Controllers\CalendarController::class, 'index'])
        ->name('calendar.index');

    // ==========================================
    // ACHIEVEMENTS
    // ==========================================
    Route::get('/achievements', [\App\Http\Controllers\AchievementController::class, 'index'])
        ->name('achievements.index');
    Route::post('/achievements/check', [\App\Http\Controllers\AchievementController::class, 'check'])
        ->name('achievements.check');

    // ==========================================
    // FOLDERS
    // ==========================================
    Route::get('/folders', [\App\Http\Controllers\FolderController::class, 'index'])
        ->name('folders.index');
    Route::post('/folders', [\App\Http\Controllers\FolderController::class, 'store'])
        ->name('folders.store');
    Route::put('/folders/{folder}', [\App\Http\Controllers\FolderController::class, 'update'])
        ->name('folders.update');
    Route::delete('/folders/{folder}', [\App\Http\Controllers\FolderController::class, 'destroy'])
        ->name('folders.destroy');
    Route::post('/folders/move-upload', [\App\Http\Controllers\FolderController::class, 'moveUpload'])
        ->name('folders.move-upload');

    // ==========================================
    // PODCASTS (AI Audio Studio)
    // ==========================================
    Route::get('/podcasts', [\App\Http\Controllers\PodcastController::class, 'index'])
        ->name('podcasts.index');
    Route::get('/podcasts/{audioCast}', [\App\Http\Controllers\PodcastController::class, 'show'])
        ->name('podcasts.show');
    Route::get('/podcasts/{audioCast}/stream', [\App\Http\Controllers\PodcastController::class, 'stream'])
        ->name('podcasts.stream');
    Route::get('/podcasts/{audioCast}/download', [\App\Http\Controllers\PodcastController::class, 'download'])
        ->name('podcasts.download');
    Route::post('/podcasts/{audioCast}/regenerate', [\App\Http\Controllers\PodcastController::class, 'regenerate'])
        ->name('podcasts.regenerate');
    Route::delete('/podcasts/{audioCast}', [\App\Http\Controllers\PodcastController::class, 'destroy'])
        ->name('podcasts.destroy');

    // 🎯 Generowanie podcastu dla uploadu
    Route::post('/uploads/{upload}/podcasts/generate', [\App\Http\Controllers\PodcastController::class, 'generate'])
        ->name('podcasts.generate');

    // 🛑 Anulowanie generowania
    Route::post('/uploads/{upload}/cancel-generation', [\App\Http\Controllers\UploadController::class, 'cancelGeneration'])
        ->name('uploads.cancel-generation');

    // ==========================================
    // ONBOARDING
    // ==========================================
    Route::get('/onboarding', [\App\Http\Controllers\OnboardingController::class, 'index'])
        ->name('onboarding.index');
    Route::post('/onboarding', [\App\Http\Controllers\OnboardingController::class, 'store'])
        ->name('onboarding.store');
    Route::post('/onboarding/skip', [\App\Http\Controllers\OnboardingController::class, 'skip'])
        ->name('onboarding.skip');
});

require __DIR__.'/auth.php';