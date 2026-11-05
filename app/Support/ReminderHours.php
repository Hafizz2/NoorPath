<?php

namespace App\Support;

/**
 * Choices for "remind me at". Amharic shows the Ethiopian clock, which
 * counts from 6 in the morning (19:00 is "evening, 1 o'clock"), with the
 * 24-hour time beside it so nobody is unsure.
 */
class ReminderHours
{
    /** @return array<int, string> hour (0-23, learner's local time) => label */
    public static function options(): array
    {
        return collect(range(5, 23))->mapWithKeys(fn (int $hour) => [$hour => self::label($hour)])->all();
    }

    public static function label(int $hour): string
    {
        $part = $hour < 12 ? __('Morning') : ($hour < 18 ? __('Afternoon') : __('Evening'));
        $clock = sprintf('%02d:00', $hour);

        if (app()->getLocale() === 'am') {
            $ethiopian = (($hour + 6) % 12) ?: 12;

            return __(':part :hour o\'clock', ['part' => $part, 'hour' => $ethiopian]).' ('.$clock.')';
        }

        return $part.' · '.$clock;
    }
}
