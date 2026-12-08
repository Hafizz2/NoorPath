<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The public landing page at the site root, in front of the app at /app. */
class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_page_is_english_whatever_the_visitors_language(): void
    {
        $this->withSession(['locale' => 'am'])->get('/')->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('Download for Android')
            ->assertSee('Use the web app')
            ->assertDontSee(__('Download for Android', [], 'am'))
            ->assertDontSee('noor-lang-switch"', false)
            ->assertSee(route('download.android'), false)
            ->assertSee(route('home'), false)
            ->assertSee('lp-device--ios', false)
            ->assertSee('lp-device--android', false)
            ->assertSee('images/landing/en/home.webp', false)
            // The journeys, in order, from the real content.
            ->assertSee('lp-steps', false);

        // The app itself keeps the visitor's language.
        $this->withSession(['locale' => 'am'])->get('/app/login')->assertSee('lang="am"', false);
    }

    public function test_the_landing_page_in_english(): void
    {
        $this->withSession(['locale' => 'en'])->get('/')->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('Download for Android')
            ->assertSee('Frequently asked questions')
            ->assertSee('images/landing/en/home.webp', false)
            ->assertSee('Who is Rihla for?');
    }

    public function test_it_leads_with_the_right_button_and_explains_add_to_home_screen(): void
    {
        $this->withSession(['locale' => 'en'])->get('/')->assertOk()
            ->assertSee('data-platform', false)
            ->assertSee('.is-primary-android', false)
            ->assertSee('On iPhone: add Rihla to your Home Screen')
            // A home-screen icon from before the move opens the app, not the website.
            ->assertSee('display-mode: standalone', false)
            // It's a plain website: no service worker of its own, no app manifest.
            ->assertDontSee('serviceWorker.register', false)
            ->assertDontSee('rel="manifest"', false);
    }

    public function test_download_for_android_follows_the_configured_link(): void
    {
        $this->get('/download/android')->assertRedirect(route('landing').'#download');

        config(['services.android.apk_url' => 'https://example.com/rihla.apk']);
        $this->get('/download/android')->assertRedirect('https://example.com/rihla.apk');

        // Once on Google Play, the Play link wins.
        config(['services.android.play_url' => 'https://play.google.com/store/apps/details?id=com.yebirhandana.rihla']);
        $this->get('/download/android')->assertRedirect('https://play.google.com/store/apps/details?id=com.yebirhandana.rihla');
    }

    public function test_a_missing_screenshot_shows_a_placeholder_not_a_broken_image(): void
    {
        $html = view('partials.landing-device', ['src' => null, 'kind' => 'ios', 'alt' => 'Home'])->render();

        $this->assertStringContainsString('lp-screen-empty', $html);
        $this->assertStringNotContainsString('images/landing/', $html); // the logo, never a missing screenshot
    }

    public function test_the_footer_links_to_the_policy_pages(): void
    {
        $this->get('/')->assertSee(route('legal.privacy'), false)
            ->assertSee(route('legal.terms'), false)
            ->assertSee(route('account.delete'), false);
    }
}
