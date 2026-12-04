<?php

namespace App\Support;

use App\Models\City;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Details every account needs, however it signed up (web form, mobile API
 * or Google): phone, city and the day they took their shahada.
 */
class ProfileFields
{
    public static function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,}$/'],
            // A city from the list, or "Other" with the city typed in (city_other).
            'city_id' => ['required_without:city_other', 'nullable', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'city_other' => ['required_without:city_id', 'nullable', 'string', 'min:2', 'max:60'],
            // "Muslim since birth": then there is no shahada date to ask for.
            'born_muslim' => ['nullable', 'boolean'],
            'shahada_date' => ['exclude_if:born_muslim,1,true,on', 'required_without:islam_amount', 'nullable', 'date', 'before_or_equal:today', 'after_or_equal:1900-01-01'],
            // Older app versions send "how long have you been Muslim" instead of the date.
            'islam_amount' => ['exclude_if:born_muslim,1,true,on', 'required_without:shahada_date', 'nullable', 'integer', 'min:0', 'max:100'],
            'islam_unit' => ['required_with:islam_amount', 'nullable', 'in:months,years'],
        ];
    }

    /**
     * The city to save: the one picked from the list, or — for "Other" — the
     * typed name, matched to an existing city (any language, any case) or
     * added as a new city that is hidden until an admin reviews it
     * (Settings → Cities: correct the name, add the other language, publish).
     */
    public static function cityId(array $data): int
    {
        if (! empty($data['city_id'])) {
            return (int) $data['city_id'];
        }

        $name = trim(preg_replace('/\s+/u', ' ', (string) $data['city_other']));
        $key = mb_strtolower($name);

        $existing = City::query()->get()->first(fn (City $city) => collect($city->getTranslations('name'))
            ->contains(fn ($translated) => mb_strtolower(trim((string) $translated)) === $key));

        return ($existing ?? City::create([
            'name' => collect(config('cms.locales'))->mapWithKeys(fn ($locale) => [$locale => $name])->all(),
            'order' => 999,
            'is_active' => false,
        ]))->id;
    }

    /** Whether they ticked "Muslim since birth". */
    public static function bornMuslim(array $data): bool
    {
        return filter_var($data['born_muslim'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /** The day they became Muslim: the date they picked, worked out from "10 years", or none (Muslim since birth). */
    public static function muslimSince(array $data): ?Carbon
    {
        if (self::bornMuslim($data)) {
            return null;
        }

        if (! empty($data['shahada_date'])) {
            return Carbon::parse($data['shahada_date'])->startOfDay();
        }

        $amount = (int) $data['islam_amount'];

        return $data['islam_unit'] === 'years'
            ? today()->subYears($amount)
            : today()->subMonths($amount);
    }

    /**
     * "12 March 2025" — or in Amharic, the Ethiopian calendar date people
     * actually use: "3 መጋቢት 2017 ዓ.ም".
     */
    public static function longDate(Carbon $date, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if ($locale === 'am' && class_exists(\IntlDateFormatter::class)) {
            $formatter = new \IntlDateFormatter('am_ET@calendar=ethiopic', \IntlDateFormatter::NONE, \IntlDateFormatter::NONE,
                'Africa/Addis_Ababa', \IntlDateFormatter::TRADITIONAL, 'd MMMM y');

            return $formatter->format($date->copy()->setTime(12, 0)).' ዓ.ም';
        }

        return $date->locale($locale)->translatedFormat('j F Y');
    }

    /** "2 years, 3 months" / "5 months" / "12 days" since the shahada. */
    public static function timeInIslam(Carbon $since): string
    {
        $diff = $since->copy()->startOfDay()->diff(today());

        if ($diff->y > 0) {
            return $diff->m > 0
                ? __(':years years, :months months', ['years' => $diff->y, 'months' => $diff->m])
                : __(':count years', ['count' => $diff->y]);
        }
        if ($diff->m > 0) {
            return __(':count months', ['count' => $diff->m]);
        }

        return __(':count days', ['count' => $diff->d]);
    }
}
