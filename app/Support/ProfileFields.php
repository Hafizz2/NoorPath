<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Details every account needs, however it signed up (web form, mobile API
 * or Google): phone, city and how long they have been Muslim.
 */
class ProfileFields
{
    public static function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,}$/'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('is_active', true)],
            'islam_amount' => ['required', 'integer', 'min:0', 'max:100'],
            'islam_unit' => ['required', 'in:months,years'],
        ];
    }

    /** "10 years in Islam" → the date they became Muslim. */
    public static function muslimSince(array $data): Carbon
    {
        $amount = (int) $data['islam_amount'];

        return $data['islam_unit'] === 'years'
            ? today()->subYears($amount)
            : today()->subMonths($amount);
    }
}
