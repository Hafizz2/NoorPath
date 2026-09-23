<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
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
    }
}
