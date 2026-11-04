<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A search that found nothing, counted per (normalised) query and language. */
class SearchMiss extends Model
{
    protected $fillable = ['query', 'locale', 'count', 'last_searched_at'];

    protected function casts(): array
    {
        return ['last_searched_at' => 'datetime'];
    }

    public static function record(string $query, string $locale): void
    {
        $miss = static::firstOrNew(['query' => $query, 'locale' => $locale]);
        $miss->count = $miss->exists ? $miss->count + 1 : 1;
        $miss->last_searched_at = now();
        $miss->save();
    }
}
