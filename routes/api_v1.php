<?php

use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChecklistController;
use App\Http\Controllers\Api\CommunityPostController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\GuideController;
use App\Http\Controllers\Api\LessonController;
use App\Http\Controllers\Api\MentorController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PathController;
use App\Http\Controllers\Api\ProgressController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Web\AccountController;
use App\Models\City;
use App\Models\Page;
use App\Models\SearchMiss;
use App\Models\Setting;
use App\Support\ArticleContent;
use App\Support\SearchIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::get('/paths', [PathController::class, 'index']);
Route::get('/paths/{path}', [PathController::class, 'show']);
Route::get('/lessons/{lesson}', [LessonController::class, 'show']);

Route::get('/announcements', [AnnouncementController::class, 'index']);

Route::get('/cities', fn () => ['data' => collect(City::options())->map(fn ($name, $id) => ['id' => $id, 'name' => $name])->values()]);
Route::get('/pages/{page}', fn (Page $page) => $page->is_published
    ? ['data' => ['slug' => $page->slug, 'title' => $page->getTranslation('title', app()->getLocale()), 'content' => ArticleContent::forApi($page->getTranslation('content', app()->getLocale()))]]
    : abort(404));
Route::get('/guides', [GuideController::class, 'index']);
// Help & support contacts (admin: Settings → Help & support).
Route::get('/support', fn () => ['data' => Setting::support()]);
// Smart search: the phone downloads the index and searches it itself (works offline).
Route::get('/search/index', fn () => response()->json(SearchIndex::for(app()->getLocale()), 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
Route::post('/search/misses', function (Request $request) {
    $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:120']]);
    SearchMiss::record(mb_strtolower(trim($data['q'])), app()->getLocale());

    return response()->noContent();
})->middleware('throttle:20,1');
Route::get('/guides/{guide}', [GuideController::class, 'show']);

Route::get('/community/posts', [CommunityPostController::class, 'index']);
Route::get('/community/posts/{post}', [CommunityPostController::class, 'show']);

// Offline content for the phone app: which packages exist (with checksums), and each package.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/content/manifest', [ContentController::class, 'manifest']);
    Route::get('/content/package/{id}', [ContentController::class, 'package'])->where('id', 'core|search|path-\d+');
});

// Signed-in calls: generous for real use (offline replays included), but stops scripted abuse.
Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::delete('/me', [AccountController::class, 'destroyFromApi']);
    Route::post('/me/profile', [AuthController::class, 'updateProfile']);

    Route::post('/lessons/{lesson}/complete', [LessonController::class, 'complete']);
    Route::post('/lessons/{lesson}/read', [LessonController::class, 'read']);
    Route::post('/questions/{question}/check', [LessonController::class, 'checkAnswer']);
    Route::post('/lessons/{lesson}/quiz/submit', [LessonController::class, 'submitQuiz']);

    Route::get('/me/progress', [ProgressController::class, 'summary']);
    Route::get('/me/badges', [ProgressController::class, 'badges']);
    Route::get('/me/continue', [ProgressController::class, 'continueLesson']);
    Route::get('/mentors', [MentorController::class, 'index']);

    Route::post('/checklist', [ChecklistController::class, 'store']);

    Route::get('/checklist/today', [ChecklistController::class, 'today']);
    Route::post('/checklist/{item}/toggle', [ChecklistController::class, 'toggle']);
    Route::delete('/checklist/{item}', [ChecklistController::class, 'destroy']);

    Route::post('/push/subscribe', [NotificationController::class, 'subscribe']);
    Route::post('/push/unsubscribe', [NotificationController::class, 'unsubscribe']);
    Route::post('/push/devices', [NotificationController::class, 'registerDevice']);
    Route::delete('/push/devices', [NotificationController::class, 'forgetDevice']);
    Route::get('/me/reminders', [NotificationController::class, 'reminders']);
    Route::post('/me/reminders', [NotificationController::class, 'updateReminders']);
    Route::get('/me/notices', [NotificationController::class, 'notices']);
    Route::post('/me/notices/{id}/read', [NotificationController::class, 'readNotice']);
    Route::get('/me/inbox', [NotificationController::class, 'inbox']);
    Route::post('/me/inbox/read-all', [NotificationController::class, 'readAllNotices']);
    Route::get('/popups', [NotificationController::class, 'popups']);
    Route::post('/popups/{popup}/ack', [NotificationController::class, 'acknowledgePopup']);

    Route::post('/community/posts', [CommunityPostController::class, 'store']);
    Route::post('/community/posts/{post}/like', [CommunityPostController::class, 'toggleLike']);
    Route::post('/community/posts/{post}/comments', [CommunityPostController::class, 'storeComment'])->middleware('throttle:20,1');
    Route::post('/community/posts/{post}/report', [CommunityPostController::class, 'reportPost'])->middleware('throttle:20,1');
    Route::post('/community/comments/{comment}/report', [CommunityPostController::class, 'reportComment'])->middleware('throttle:20,1');
    Route::post('/users/{user}/block', [CommunityPostController::class, 'block']);
    Route::delete('/users/{user}/block', [CommunityPostController::class, 'unblock']);

    // The phone app's offline actions, applied once each (see SyncController).
    Route::post('/sync', [SyncController::class, 'store']);
});
