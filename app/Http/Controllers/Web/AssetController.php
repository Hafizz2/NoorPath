<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\AppAssets;
use App\Support\Languages;
use Illuminate\Http\Request;

/** Serves App\Support\AppAssets: cached for a year when the version matches. */
class AssetController extends Controller
{
    public function css(Request $request)
    {
        return $this->respond($request, view('assets.app-css')->render(), 'text/css', AppAssets::version('app.css'));
    }

    public function js(Request $request)
    {
        return $this->respond($request, view('assets.app-js')->render(), 'application/javascript', AppAssets::version('app.js'));
    }

    public function lang(Request $request, string $locale)
    {
        abort_unless(in_array($locale, config('cms.locales'), true), 404);

        // JSON is valid JavaScript; real letters instead of \u escapes keep Amharic about half the size.
        $json = json_encode((object) Languages::lines($locale), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $body = '/* The UI text for JavaScript, used by the t() helper. */ const NOOR_LINES = '.$json.';';

        return $this->respond($request, $body, 'application/javascript', AppAssets::version('lang', $locale));
    }

    /**
     * The service worker for the app at /app. It must be fetched fresh every
     * time (browsers check it for updates), and it may control "/app" itself,
     * not only "/app/..." (the server drops trailing slashes).
     */
    public function serviceWorker()
    {
        return response(file_get_contents(resource_path('js/app-sw.js')), 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache',
            'Service-Worker-Allowed' => rtrim(parse_url(url('app'), PHP_URL_PATH) ?: '/app', '/'),
        ]);
    }

    private function respond(Request $request, string $body, string $type, string $version)
    {
        $current = $request->query('v') === $version;

        return response($body, 200, [
            'Content-Type' => $type.'; charset=UTF-8',
            // An old version's URL gets today's file, but must not be kept.
            'Cache-Control' => $current ? 'public, max-age=31536000, immutable' : 'no-cache',
        ]);
    }
}
