<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ContentPackages;
use Illuminate\Http\Request;

/**
 * Offline content for the phone app (App\Support\ContentPackages):
 * the manifest says which packages exist and their checksums; each package
 * is one journey (or the "core" guides, daily tasks and search index).
 */
class ContentController extends Controller
{
    public function manifest(Request $request)
    {
        $manifest = ContentPackages::manifest($this->locale($request));
        $etag = '"'.$manifest['version'].'"';

        if ($request->header('If-None-Match') === $etag) {
            return response('', 304, ['ETag' => $etag]);
        }

        return response()->json($manifest, 200, ['ETag' => $etag, 'Cache-Control' => 'no-cache'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function package(Request $request, string $id)
    {
        $file = ContentPackages::packageFile($id, $this->locale($request));
        abort_unless($file, 404);

        $etag = '"'.hash_file('sha256', $file).'"';
        if ($request->header('If-None-Match') === $etag) {
            return response('', 304, ['ETag' => $etag]);
        }

        return response()->file($file, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'ETag' => $etag,
            'Cache-Control' => 'no-cache',
        ]);
    }

    private function locale(Request $request): string
    {
        $locale = (string) $request->query('locale', app()->getLocale());

        return in_array($locale, config('cms.locales'), true) ? $locale : config('cms.default_locale');
    }
}
