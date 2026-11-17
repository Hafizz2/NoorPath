<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Page;

/**
 * The public policy pages at the site root (/privacy, /legal/terms): stable
 * addresses for the Play Store listing and the landing page footer. Their
 * text is written by the admin (Settings → Pages). Until a separate
 * "privacy" page exists, the combined "terms" page (Terms & Privacy Policy)
 * is shown.
 */
class LegalController extends Controller
{
    public function privacy()
    {
        return view('pages.page', [
            'page' => $this->published('privacy') ?? $this->published('terms'),
            'fallbackTitle' => __('Privacy Policy'),
        ]);
    }

    public function terms()
    {
        return view('pages.page', [
            'page' => $this->published('terms'),
            'fallbackTitle' => __('Terms & Privacy Policy'),
        ]);
    }

    private function published(string $slug): ?Page
    {
        return Page::where('slug', $slug)->where('is_published', true)->first();
    }
}
