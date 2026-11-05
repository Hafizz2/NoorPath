<?php

namespace App\Providers;

use App\Support\JsonGroupTranslationLoader;
use App\Support\SearchIndex;
use Illuminate\Support\ServiceProvider;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Lets lang/{locale}.json hold grouped lines (validation.*, auth.*) too.
        $this->app->extend('translation.loader', fn ($loader) => new JsonGroupTranslationLoader($loader));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Uploads link from wherever the site is served (a domain root, or XAMPP's
        // htdocs/<project>/public), not a fixed "/storage" that only works at the root.
        if (! app()->runningInConsole()) {
            config(['filesystems.disks.public.url' => asset('storage')]);
        }

        // The admin panel's Livewire script is served as a real file from public/vendor/livewire
        // (copied there by composer, see composer.json) instead of Livewire's /livewire/livewire.js
        // route: many servers answer *.js requests themselves and 404 that route, which also
        // breaks the admin login (the form then posts to /admin/login → 405). asset() also keeps
        // it working when the app lives in a subfolder (XAMPP htdocs/<project>/public).
        if (file_exists(public_path('vendor/livewire/livewire.min.js'))) {
            config(['livewire.asset_url' => asset('vendor/livewire/livewire.min.js').'?v='.filemtime(public_path('vendor/livewire/livewire.min.js'))]);
        } else {
            config(['livewire.asset_url' => url('/livewire/livewire.js')]);
        }

        // Content missing in the current language (and in English) falls back to
        // any language it exists in — e.g. an Amharic-only chapter title still shows.
        Translatable::fallback(fallbackAny: true);

        // Smart search downloads a prebuilt index; rebuild it when content or synonyms change.
        foreach (SearchIndex::SOURCES as $model) {
            $model::saved(fn () => SearchIndex::flush());
            $model::deleted(fn () => SearchIndex::flush());
        }
    }
}
