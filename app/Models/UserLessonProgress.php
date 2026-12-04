<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLessonProgress extends Model
{
    protected $table = 'user_lesson_progress';

    protected $fillable = [
        'user_id',
        'lesson_id',
        'completed_at',
        'quiz_score_percent',
        'quiz_passed',
        'quiz_answers',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'quiz_passed' => 'boolean',
            'quiz_answers' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
