<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One action from the phone app, applied once (see SyncController). */
class SyncEvent extends Model
{
    protected $fillable = ['user_id', 'client_event_id', 'type', 'client_created_at', 'status', 'result'];

    protected function casts(): array
    {
        return [
            'client_created_at' => 'datetime',
            'result' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
