<?php

namespace Tests\Feature;

use App\Models\ChecklistItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private function completeUser(array $attributes = []): User
    {
        return User::factory()->create([
            'phone' => '+251911000000',
            'city_id' => $this->cityId('Addis Ababa'),
            'muslim_since' => today()->subYear(),
            ...$attributes,
        ]);
    }

    /**
     * Regression: on the deployed domain the Daily page's fetch() calls got
     * 401 because the host wasn't in SANCTUM_STATEFUL_DOMAINS, so Sanctum
     * never started the session for them.
     */
    public function test_logged_in_session_can_call_checklist_api_from_any_deployed_host(): void
    {
        $user = $this->completeUser(['password' => 'secret-password']);
        ChecklistItem::create(['slug' => 'fajr', 'type' => 'prayer', 'title' => ['en' => 'Fajr'], 'points' => 5, 'order' => 1, 'is_active' => true]);

        $login = $this->post('https://noor.example.test/login', ['email' => $user->email, 'password' => 'secret-password']);
        $login->assertRedirect();
        $sessionCookie = $login->getCookie(config('session.cookie'));

        // Drop the in-memory login so the API call must rely on the session cookie.
        $this->app['auth']->forgetGuards();
        $this->app['session']->driver()->flush();

        $this->withCredentials()
            ->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->withHeader('Referer', 'https://noor.example.test/checklist')
            ->getJson('https://noor.example.test/api/v1/checklist/today?date='.today()->toDateString())
            ->assertOk()
            ->assertJsonPath('data.0.type', 'prayer');
    }

    public function test_signup_stores_phone_city_and_time_in_islam(): void
    {
        $this->post('/register', [
            'name' => 'Amina Yusuf',
            'email' => 'amina@example.com',
            'phone' => '+251 911 223 344',
            'city_id' => $this->cityId('Dire Dawa'),
            'islam_amount' => 10,
            'islam_unit' => 'years',
            'password' => 'password123',
            'journey_stage' => 'new',
            'terms' => '1',
        ])->assertRedirect(route('home'));

        $user = User::where('email', 'amina@example.com')->firstOrFail();
        $this->assertSame('+251 911 223 344', $user->phone);
        $this->assertSame('Dire Dawa', $user->city->getTranslation('name', 'en'));
        $this->assertSame(today()->subYears(10)->toDateString(), $user->muslim_since->toDateString());
    }

    public function test_google_routes_are_off_until_enabled(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('auth/google/redirect');
        $this->get('/auth/google/redirect')->assertNotFound();
    }

    public function test_signup_requires_the_new_fields(): void
    {
        $this->post('/register', [
            'name' => 'Amina',
            'email' => 'amina@example.com',
            'password' => 'password123',
            'terms' => '1',
        ])->assertSessionHasErrors(['phone', 'city_id', 'islam_amount', 'islam_unit']);
    }

    public function test_google_sign_up_creates_user_and_asks_for_missing_details(): void
    {
        $this->mockGoogleUser('g-123', 'new@example.com', 'New Person');

        $this->get('/auth/google/callback')->assertRedirect(route('profile.complete'));

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('g-123', $user->google_id);
        $this->assertNull($user->password);

        // Other pages bounce back until the details are filled in.
        $this->get('/profile')->assertRedirect(route('profile.complete'));

        $this->post('/welcome/details', [
            'name' => 'New Person',
            'phone' => '0911223344',
            'city_id' => $this->cityId('Hawassa'),
            'islam_amount' => 6,
            'islam_unit' => 'months',
            'journey_stage' => 'new',
        ])->assertRedirect();

        $this->assertTrue($user->fresh()->hasCompletedProfile());
        $this->get('/profile')->assertOk();
    }

    public function test_google_sign_in_links_existing_email_account(): void
    {
        $user = $this->completeUser(['email' => 'existing@example.com']);
        $this->mockGoogleUser('g-456', 'existing@example.com', 'Existing');

        $this->get('/auth/google/callback')->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('g-456', $user->fresh()->google_id);
        $this->assertSame(1, User::count());
    }

    private function mockGoogleUser(string $id, string $email, string $name): void
    {
        config(['services.google.enabled' => true]);

        $googleUser = (new SocialiteUser)->map(['id' => $id, 'email' => $email, 'name' => $name, 'avatar' => null]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }
}
