<?php

namespace Tests\Feature;

use App\Models\ChecklistItem;
use App\Models\CommunityPost;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use App\Notifications\VerifyEmailAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountAndEmailTest extends TestCase
{
    use RefreshDatabase;

    private function learner(array $attributes = []): User
    {
        return User::factory()->create(['phone' => '0911', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today(), ...$attributes]);
    }

    // ── Deleting an account ─────────────────────────────────────────────

    public function test_a_learner_deletes_their_account_and_everything_in_it(): void
    {
        $user = $this->learner(['email' => 'amina@example.com']);
        CommunityPost::create(['user_id' => $user->id, 'body' => 'My story', 'status' => 'approved']);
        ChecklistItem::create(['slug' => 'mine', 'title' => ['am' => 'የኔ'], 'points' => 5, 'is_active' => true, 'is_custom' => true, 'user_id' => $user->id]);
        PushSubscription::create(['user_id' => $user->id, 'endpoint' => 'https://p/1', 'endpoint_hash' => PushSubscription::hashOf('https://p/1'), 'public_key' => 'k', 'auth_token' => 'a']);
        $user->createToken('mobile');

        $this->actingAs($user)->get('/account/delete')->assertOk()->assertSee('amina@example.com');

        // A wrong confirmation changes nothing.
        $this->post('/account/delete', ['confirm' => 'someone@else.com'])->assertSessionHasErrors('confirm');
        $this->assertModelExists($user);

        $this->post('/account/delete', ['confirm' => ' Amina@Example.com '])
            ->assertRedirect(route('account.delete'));

        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertSame(0, CommunityPost::count());
        $this->assertSame(0, ChecklistItem::count());
        $this->assertSame(0, PushSubscription::count());
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->get('/account/delete')->assertOk()->assertSee(__('Your account has been deleted'));
    }

    public function test_profile_shows_delete_my_account_to_everyone(): void
    {
        $this->actingAs($this->learner())->get('/app/profile')->assertOk()
            ->assertSee(__('Delete my account'))->assertSee(route('account.delete'));

        // Team accounts see it too; the page then explains they're removed in the admin.
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/app/profile')->assertSee(__('Delete my account'));
        $this->get('/account/delete')->assertSee(__('Team accounts are removed by an admin in the admin panel.'));
    }

    public function test_the_public_deletion_page_explains_how_for_app_stores(): void
    {
        $this->get('/account/delete')->assertOk()
            ->assertSee(__('What is deleted'))
            ->assertSee(__('Log in to delete your account'));

        // "Log in to delete" comes back to the page after logging in.
        $this->get('/account/delete?login=1')->assertRedirect(route('login'));
        $this->assertSame(url('/account/delete?login=1'), session('url.intended'));
    }

    public function test_the_android_app_can_delete_the_account_too(): void
    {
        $user = $this->learner(['email' => 'yusuf@example.com']);

        $this->actingAs($user)->deleteJson('/api/v1/me', ['confirm' => 'nope@example.com'])->assertUnprocessable();
        $this->deleteJson('/api/v1/me', ['confirm' => 'yusuf@example.com'])->assertOk();

        $this->assertModelMissing($user);
    }

    public function test_team_accounts_are_not_deleted_from_the_app(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'boss@example.com']);

        $this->actingAs($admin)->post('/account/delete', ['confirm' => 'boss@example.com'])->assertSessionHasErrors('confirm');
        $this->assertModelExists($admin);
    }

    // ── Confirming the email ────────────────────────────────────────────

    public function test_signing_up_sends_a_confirmation_email_and_the_link_confirms_it(): void
    {
        Notification::fake();

        $this->post('/app/register', [
            'name' => 'Amina', 'email' => 'amina@example.com', 'password' => 'secret123',
            'phone' => '0911223344', 'city_id' => $this->cityId('Adama'), 'islam_amount' => 2, 'islam_unit' => 'months',
            'terms' => '1',
        ])->assertRedirect(route('home'));

        $user = User::where('email', 'amina@example.com')->sole();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmailAddress::class);

        // Opened in the mail app's browser, without being logged in.
        auth()->logout();
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($link)->assertRedirect(route('login'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_the_confirmation_email_is_in_amharic(): void
    {
        $user = $this->learner(['locale' => 'am']);
        Notification::fake();

        $user->sendEmailVerificationNotification();

        Notification::assertSentTo($user, VerifyEmailAddress::class, function (VerifyEmailAddress $notification, array $channels, User $notifiable, ?string $locale) {
            $this->assertSame('am', $locale);
            app()->setLocale($locale);

            return $notification->toMail($notifiable)->subject === 'ኢሜይልዎን ለሪሕላ ያረጋግጡ';
        });
    }

    public function test_a_forged_or_expired_link_does_not_confirm(): void
    {
        $user = $this->learner(['email_verified_at' => null]);

        $this->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))->assertForbidden();
        $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($expired)->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_mistyped_email_can_be_fixed_before_it_is_confirmed(): void
    {
        Notification::fake();
        $user = $this->learner(['email' => 'amina@gmial.com', 'email_verified_at' => null]);

        $this->actingAs($user)->post('/app/email/change', ['email' => 'amina@gmail.com'])->assertSessionHas('status');

        $this->assertSame('amina@gmail.com', $user->fresh()->email);
        Notification::assertSentTo($user, VerifyEmailAddress::class);
    }

    public function test_learning_is_open_until_strict_mode_requires_a_confirmed_email(): void
    {
        $user = $this->learner(['email_verified_at' => null]);

        $this->actingAs($user)->get('/app')->assertOk()->assertSee(__('Confirm your email'));

        config(['cms.require_verified_email' => true]);
        $this->get('/app')->assertRedirect(route('verification.notice'));
        $this->get('/app/email/verify')->assertOk();
        $this->get('/account/delete')->assertOk(); // deleting is always possible
    }

    // ── Forgot password ─────────────────────────────────────────────────

    public function test_a_forgotten_password_is_reset_with_an_emailed_link(): void
    {
        Notification::fake();
        $user = $this->learner(['email' => 'amina@example.com', 'email_verified_at' => null]);

        // Same answer whether or not the email has an account.
        $this->post('/app/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status');
        $this->post('/app/forgot-password', ['email' => 'amina@example.com'])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPasswordLink::class, function (ResetPasswordLink $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->get('/app/reset-password/'.$token.'?email=amina@example.com')->assertOk()->assertSee('amina@example.com');
        $this->post('/app/reset-password', ['token' => $token, 'email' => 'amina@example.com', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
        $this->assertTrue($user->fresh()->hasVerifiedEmail()); // the link proved they own the email

        // The link only works once.
        $this->post('/app/reset-password', ['token' => $token, 'email' => 'amina@example.com', 'password' => 'again1234', 'password_confirmation' => 'again1234'])
            ->assertSessionHasErrors('email');
    }

    public function test_signing_up_still_works_when_email_cannot_be_sent(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1]);

        $this->post('/app/register', [
            'name' => 'Bilal', 'email' => 'bilal@example.com', 'password' => 'secret123',
            'phone' => '0911223355', 'city_id' => $this->cityId('Adama'), 'islam_amount' => 1, 'islam_unit' => 'months',
            'terms' => '1',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
    }
}
