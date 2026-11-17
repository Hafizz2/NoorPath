<?php

namespace Tests;

use App\Models\City;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Offline content packages built by tests never mix with the real ones.
        $dir = storage_path('framework/testing/content-packages-'.getmypid());
        File::deleteDirectory($dir);
        config(['cms.content_packages_path' => $dir]);
    }

    /** Id of a seeded city by its English name (the cities migration seeds 32). */
    protected function cityId(string $englishName): int
    {
        return City::where('name->en', $englishName)->valueOrFail('id');
    }
}
