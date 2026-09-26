<?php

namespace Tests;

use App\Models\City;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Id of a seeded city by its English name (the cities migration seeds 32). */
    protected function cityId(string $englishName): int
    {
        return City::where('name->en', $englishName)->valueOrFail('id');
    }
}
