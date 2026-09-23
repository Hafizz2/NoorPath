<?php

use App\Http\Controllers\Web\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('pages.home'))->name('home');

Route::get('/journey', function () {
    $user = auth()->user();
    $pathId = null;

    if ($user) {
        $lastProgress = \App\Models\UserLessonProgress::where('user_id', $user->id)
            ->latest('updated_at')
            ->with('lesson.level')
            ->first();

        $pathId = $lastProgress?->lesson?->level?->path_id;
    }

    $path = $pathId
        ? \App\Models\Path::find($pathId)
        : \App\Models\Path::where('is_published', true)->orderBy('order')->first();

    abort_unless($path, 404);

    return redirect()->route('paths.show', $path);
})->name('journey');

Route::get('/courses', fn () => view('pages.courses-index'))->name('courses.index');
Route::get('/paths/{path}', fn (\App\Models\Path $path) => view('pages.path-show', ['pathId' => $path->id]))->name('paths.show');
Route::get('/lessons/{lesson}', fn (\App\Models\Lesson $lesson) => view('pages.lesson-show', ['lessonId' => $lesson->id]))->name('lessons.show');

Route::middleware('auth')->group(function () {
    Route::get('/lessons/{lesson}/quiz', fn (\App\Models\Lesson $lesson) => view('pages.lesson-quiz', ['lessonId' => $lesson->id]))->name('lessons.quiz');
    Route::get('/lessons/{lesson}/complete', fn (\App\Models\Lesson $lesson) => view('pages.lesson-complete', ['lessonId' => $lesson->id]))->name('lessons.complete');
});

Route::get('/community', fn () => view('pages.community-index'))->name('community.index');
Route::get('/community/{post}', fn (\App\Models\CommunityPost $post) => view('pages.community-show', ['postId' => $post->id]))->name('community.show');

Route::get('/announcements', fn () => view('pages.announcements-index'))->name('announcements.index');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', fn () => redirect()->route('profile'));
    Route::get('/profile', fn () => view('pages.profile'))->name('profile');
    Route::get('/checklist', fn () => view('pages.checklist'))->name('checklist');
});
