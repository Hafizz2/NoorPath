<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * URL names are made for the admin, never typed: Amharic titles have no
 * Latin letters to slugify, so they fall back to "<prefix>-<random>".
 */
class Slug
{
    public static function unique(?string $title, string $prefix, Builder $scope, ?int $ignoreId = null): string
    {
        $base = Str::slug((string) $title) ?: $prefix.'-'.Str::lower(Str::random(6));
        $slug = $base;

        for ($i = 2; self::taken($scope, $slug, $ignoreId); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private static function taken(Builder $scope, string $slug, ?int $ignoreId): bool
    {
        return (clone $scope)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }
}
