<?php

use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChecklistController;
use App\Http\Controllers\Api\CommunityPostController;
use App\Http\Controllers\Api\GuideController;
use App\Http\Controllers\Api\LessonController;
use App\Http\Controllers\Api\MentorController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PathController;
use App\Http\Controllers\Api\ProgressController;
use App\Http\Controllers\Web\AccountController;
use App\Models\City;
use App\Models\Page;
use App\Models\SearchMiss;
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

// Signed-in calls: generous for real use (offline replays included), but stops scripted abuse.
Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::delete('/me', [AccountController::class, 'destroyFromApi']);

    Route::post('/lessons/{lesson}/complete', [LessonController::class, 'complete']);
    Route::post('/questions/{question}/check', [LessonController::class, 'checkAnswer']);
    Route::post('/lessons/{lesson}/quiz/submit', [LessonController::class, 'submitQuiz']);

    Route::get('/me/progress', [ProgressController::class, 'summary']);
    Route::get('/me/badges', [ProgressController::class, 'badges']);
    Route::get('/me/continue', [ProgressController::class, 'continueLesson']);
    Route::get('/mentors', [MentorController::class, 'index']);

    Route::post('/checklist', [ChecklistController::class, 'store']);

    Route::get('/checklist/today', [ChecklistController::class, 'today']);
    Route::post('/checklist/{item}/toggle', [ChecklistController::class, 'toggle']);

    Route::post('/push/subscribe', [NotificationController::class, 'subscribe']);
    Route::post('/push/unsubscribe', [NotificationController::class, 'unsubscribe']);
    Route::get('/me/reminders', [NotificationController::class, 'reminders']);
    Route::post('/me/reminders', [NotificationController::class, 'updateReminders']);
    Route::get('/me/notices', [NotificationController::class, 'notices']);
    Route::post('/me/notices/{id}/read', [NotificationController::class, 'readNotice']);

    Route::post('/community/posts', [CommunityPostController::class, 'store']);
    Route::post('/community/posts/{post}/like', [CommunityPostController::class, 'toggleLike']);
});
