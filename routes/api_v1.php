<?php

use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChecklistController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\CommunityPostController;
use App\Http\Controllers\Api\LessonController;
use App\Http\Controllers\Api\PathController;
use App\Http\Controllers\Api\ProgressController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::get('/paths', [PathController::class, 'index']);
Route::get('/paths/{path}', [PathController::class, 'show']);
Route::get('/lessons/{lesson}', [LessonController::class, 'show']);

Route::get('/announcements', [AnnouncementController::class, 'index']);

Route::get('/community/posts', [CommunityPostController::class, 'index']);
Route::get('/community/posts/{post}', [CommunityPostController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::post('/lessons/{lesson}/complete', [LessonController::class, 'complete']);
    Route::post('/questions/{question}/check', [LessonController::class, 'checkAnswer']);
    Route::post('/lessons/{lesson}/quiz/submit', [LessonController::class, 'submitQuiz']);

    Route::get('/me/progress', [ProgressController::class, 'summary']);
    Route::get('/me/badges', [ProgressController::class, 'badges']);
    Route::get('/me/continue', [ProgressController::class, 'continueLesson']);
    Route::post('/me/hearts/lose', [ProgressController::class, 'loseHeart']);
    Route::patch('/me/settings', [ProgressController::class, 'updateSettings']);
    Route::post('/checklist', [ChecklistController::class, 'store']);

    Route::get('/checklist/today', [ChecklistController::class, 'today']);
    Route::post('/checklist/{item}/toggle', [ChecklistController::class, 'toggle']);

    Route::post('/community/posts', [CommunityPostController::class, 'store']);
    Route::post('/community/posts/{post}/like', [CommunityPostController::class, 'toggleLike']);
    Route::post('/community/posts/{post}/comments', [CommentController::class, 'store']);
});
