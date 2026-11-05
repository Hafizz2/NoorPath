<?php

namespace App\Models\Concerns;

/**
 * Editors write content but an admin decides when learners see it: whatever
 * an editor creates starts as a draft, and they can't flip "published".
 * Guarded here so it holds for every form, table toggle and builder action.
 */
trait DraftsForEditors
{
    protected static function bootDraftsForEditors(): void
    {
        static::creating(function ($model) {
            if (self::actingAsEditor()) {
                $model->is_published = false;
            }
        });

        static::updating(function ($model) {
            if (self::actingAsEditor() && $model->isDirty('is_published')) {
                $original = $model->getOriginal('is_published');

                if ($original === null) {
                    unset($model->is_published); // never loaded (database default): leave it untouched
                } else {
                    $model->is_published = $original;
                }
            }
        });
    }

    private static function actingAsEditor(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->canWriteContent() && ! $user->isAdmin();
    }
}
