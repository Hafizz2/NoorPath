<?php

use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\EmailController;
use App\Http\Controllers\Web\LegalController;
use App\Http\Controllers\Web\LocaleController;
use App\Models\CommunityPost;
use App\Models\Guide;
use App\Models\Lesson;
use App\Models\Page;
use App\Models\Path;
use App\Models\Setting;
use App\Models\UserLessonProgress;
use App\Support\DailyReminders;
use App\Support\LocalDay;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| The public site (domain root)
|--------------------------------------------------------------------------
| The landing page, the legal pages app stores link to, and the few
| addresses that must never move (signed email links, Google's sign-in
| callback, Android app links). The learner app itself lives under /app.
*/
// The landing page is English only (the app itself stays Amharic-first).
Route::get('/', function () {
    app()->setLocale('en');

    return view('pages.landing');
})->name('landing');

// "Download for Android": the APK now, Google Play later — set in .env, no deploy needed.
Route::get('/download/android', fn () => redirect()->away(
    config('services.android.play_url') ?: config('services.android.apk_url') ?: route('landing').'#download'
))->name('download.android');

// Public policy pages (Play Store listing, landing page footer).
Route::get('/privacy', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/legal/terms', [LegalController::class, 'terms'])->name('legal.terms');

// Digital Asset Links: lets the Android app open rihla links (see mobile/README.md),
// and share saved passwords with the website (Play Console → credential sharing).
Route::get('/.well-known/assetlinks.json', fn () => response()->json(config('services.android.package') ? [[
    'relation' => ['delegate_permission/common.handle_all_urls', 'delegate_permission/common.get_login_creds'],
    'target' => [
        'namespace' => 'android_app',
        'package_name' => config('services.android.package'),
        'sha256_cert_fingerprints' => array_values(config('services.android.sha256_fingerprints')),
    ],
]] : []));

// Deleting an account: the public page app stores link to, and the in-app confirmation.
Route::get('/account/delete', [AccountController::class, 'show'])->name('account.delete');
Route::post('/account/delete', [AccountController::class, 'destroy'])->middleware(['auth', 'throttle:10,1'])->name('account.destroy');

// Email: the confirmation link works without logging in (it's signed, so its address can't move).
Route::get('/email/verify/{id}/{hash}', [EmailController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

// Google sign-in: the callback address is registered in Google Cloud Console.
Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

/*
|--------------------------------------------------------------------------
| The learner app (PWA) at /app
|--------------------------------------------------------------------------
| Route names are unchanged, so every route('...') keeps working. Its
| service worker is served at /app/sw.js (routes/assets.php).
*/
Route::prefix('app')->group(function () {
    Route::get('/', fn () => view('pages.home', ['reminder' => DailyReminders::forDay(LocalDay::today())]))->name('home');
    // Shown by the service worker when a page isn't saved on the phone and there's no connection.
    Route::view('/offline', 'pages.offline')->name('offline');
    Route::view('/search', 'pages.search')->name('search');
    Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

    // Admin-written pages (Settings → Pages).
    $showPage = fn (string $slug, string $fallbackTitle) => view('pages.page', [
        'page' => Page::where('slug', $slug)->where('is_published', true)->first(),
        'fallbackTitle' => $fallbackTitle,
    ]);
    Route::get('/about', fn () => $showPage('about', __('About us')))->name('about');
    Route::get('/terms', fn () => $showPage('terms', __('Terms & Privacy Policy')))->name('terms');

    Route::get('/journey', function () {
        $user = auth()->user();
        $pathId = null;

        if ($user) {
            $lastProgress = UserLessonProgress::where('user_id', $user->id)
                ->latest('updated_at')
                ->with('lesson.level')
                ->first();

            $pathId = $lastProgress?->lesson?->level?->path_id;
        }

        $path = $pathId
            ? Path::find($pathId)
            : Path::where('is_published', true)->orderBy('order')->first();

        abort_unless($path, 404);

        return redirect()->route('paths.show', $path);
    })->name('journey');

    Route::get('/courses', fn () => view('pages.courses-index'))->name('courses.index');
    Route::get('/paths/{path}', fn (Path $path) => view('pages.path-show', ['pathId' => $path->id]))->name('paths.show');
    Route::get('/lessons/{lesson}', fn (Lesson $lesson) => view('pages.lesson-show', ['lessonId' => $lesson->id]))->name('lessons.show');

    Route::middleware('auth')->group(function () {
        Route::get('/lessons/{lesson}/quiz', fn (Lesson $lesson) => view('pages.lesson-quiz', ['lessonId' => $lesson->id]))->name('lessons.quiz');
        Route::get('/lessons/{lesson}/complete', fn (Lesson $lesson) => view('pages.lesson-complete', ['lessonId' => $lesson->id]))->name('lessons.complete');
    });

    // The lesson editor's phone preview; the editor sends it the unsaved article.
    Route::get('/admin-preview', function () {
        abort_unless(auth()->user()?->canWriteContent(), 403);

        return view('pages.article-preview');
    })->middleware('auth')->name('admin.preview');

    Route::get('/community', fn () => view('pages.community-index'))->name('community.index');
    Route::get('/community/{post}', fn (CommunityPost $post) => view('pages.community-show', ['postId' => $post->id]))->name('community.show');

    Route::get('/announcements', fn () => view('pages.announcements-index'))->name('announcements.index');

    Route::get('/guides', fn () => view('pages.guides-index'))->name('guides.index');
    Route::get('/guides/{guide}', function (Guide $guide) {
        abort_unless($guide->is_published || auth()->user()?->canWriteContent(), 404);

        return view('pages.guide-show', ['guide' => $guide]);
    })->name('guides.show');

    Route::middleware('guest')->group(function () {
        Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth');
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');
        Route::get('/forgot-password', [EmailController::class, 'forgotForm'])->name('password.request');
        Route::post('/forgot-password', [EmailController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
        Route::get('/reset-password/{token}', [EmailController::class, 'resetForm'])->name('password.reset');
        Route::post('/reset-password', [EmailController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/email/verify', [EmailController::class, 'notice'])->name('verification.notice');
        Route::post('/email/verification-notification', [EmailController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
        Route::post('/email/change', [EmailController::class, 'changeEmail'])->middleware('throttle:3,1')->name('verification.change');
        Route::get('/welcome/details', [AuthController::class, 'showCompleteProfile'])->name('profile.complete');
        Route::post('/welcome/details', [AuthController::class, 'completeProfile'])->name('profile.complete.store');

        Route::get('/dashboard', fn () => redirect()->route('profile'));
        Route::get('/profile', fn () => view('pages.profile'))->name('profile');
        Route::get('/profile/edit', [AuthController::class, 'showEditProfile'])->name('profile.edit');
        Route::post('/profile/edit', [AuthController::class, 'updateProfile'])->name('profile.update');
        Route::get('/checklist', fn () => view('pages.checklist'))->name('checklist');
        Route::view('/notifications', 'pages.notifications')->name('notifications');
        Route::get('/mentors', fn () => Setting::mentorsEnabled() ? view('pages.mentors') : abort(404))->name('mentors');
    });
});

// The app used to live at the root: old links, bookmarks, emailed reset links and
// home-screen shortcuts are sent on to the same page under /app (query string kept).
Route::get('/{legacy}', function (string $legacy) {
    $query = request()->getQueryString();

    return redirect(url('app/'.$legacy).($query ? '?'.$query : ''), 301);
})->where('legacy', '(journey|courses|paths|lessons|community|announcements|guides|checklist|mentors|profile|dashboard|search|offline|about|terms|login|register|forgot-password|reset-password|welcome|admin-preview)(/.*)?|email/verify');
