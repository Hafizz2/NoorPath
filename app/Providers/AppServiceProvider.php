<?php

namespace App\Providers;

use App\Support\JsonGroupTranslationLoader;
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
        // Livewire's own <script> tag defaults to a root-relative URL
        // ("/livewire/livewire.js"), which 404s whenever the app is served
        // from a subdirectory (e.g. XAMPP's default htdocs/<project>/public
        // mapping) rather than a vhost rooted at /public. Routing it through
        // url() makes it correctly include that subdirectory, the same way
        // route()/asset() already do elsewhere in the app.
        config(['livewire.asset_url' => url('/livewire/livewire.js')]);

        // Content missing in the current language (and in English) falls back to
        // any language it exists in — e.g. an Amharic-only chapter title still shows.
        Translatable::fallback(fallbackAny: true);
    }
}
