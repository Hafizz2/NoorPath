<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * "Today" as learners live it. Times are stored in UTC, but a streak or a
 * daily task belongs to the learner's calendar day — in Ethiopia that
 * starts at 00:00 local time (21:00 UTC), not at 03:00 local.
 */
class LocalDay
{
    public static function timezone(): string
    {
        return config('cms.timezone');
    }

    public static function today(): Carbon
    {
        return Carbon::today(self::timezone());
    }

    public static function now(): Carbon
    {
        return Carbon::now(self::timezone());
    }

    /** A Y-m-d date from the app, read as a day in the learners' timezone. */
    public static function parse(string $date): Carbon
    {
        return Carbon::parse($date, self::timezone())->startOfDay();
    }
}
