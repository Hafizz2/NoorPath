<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Help & support contacts from the admin, and signing up with a city that isn't listed. */
class SupportAndSignupTest extends TestCase
{
    use RefreshDatabase;

    public function test_support_contacts_come_from_the_database(): void
    {
        Setting::put('support_telegram', '@rihla_help');
        Setting::put('support_phone', '+251 911 22 33 44');

        $this->getJson('/api/v1/support')->assertOk()
            ->assertJsonPath('data.telegram', 'rihla_help')
            ->assertJsonPath('data.telegram_url', 'https://t.me/rihla_help')
            ->assertJsonPath('data.phone_url', 'tel:+251911223344');

        $user = User::factory()->create(['phone' => '0911', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today()]);
        $this->actingAs($user)->get('/app/profile')->assertOk()
            ->assertSee('https://t.me/rihla_help', false)
            ->assertSee('+251 911 22 33 44')
            ->assertDontSee('0932018486');

        // The phone app gets them with its offline content.
        $core = json_decode($this->get('/api/v1/content/package/core?locale=en')->streamedContent(), true);
        $this->assertSame('rihla_help', $core['support']['telegram']);
    }

    public function test_empty_contacts_are_hidden(): void
    {
        Setting::put('support_telegram', '');
        Setting::put('support_phone', '');

        $this->get('/app/forgot-password')->assertOk()->assertDontSee('t.me/', false);
        $this->getJson('/api/v1/support')->assertJsonPath('data.telegram_url', null)->assertJsonPath('data.phone_url', null);
    }

    public function test_signing_up_with_a_city_that_is_not_listed(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Hawa', 'email' => 'hawa@example.com', 'password' => 'secret-password', 'phone' => '0911000000',
            'city_other' => '  Wolkite ', 'shahada_date' => today()->subMonths(3)->toDateString(),
        ])->assertCreated();

        $city = User::where('email', 'hawa@example.com')->first()->city;
        $this->assertSame('Wolkite', $city->getTranslation('name', 'en'));
        $this->assertFalse((bool) $city->is_active); // waits for the team to review it
        $this->assertArrayNotHasKey($city->id, City::options());

        // The next person typing the same town (any case) gets the same city, not a duplicate.
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'secret-password', 'phone' => '0911000001',
            'city_other' => 'wolkite', 'shahada_date' => today()->toDateString(),
        ])->assertCreated();
        $this->assertSame($city->id, User::where('email', 'ali@example.com')->value('city_id'));
    }

    public function test_a_learner_still_sees_their_own_unreviewed_city_when_editing_their_profile(): void
    {
        $own = City::create(['name' => ['am' => 'ወልቂጤ', 'en' => 'Wolkite'], 'is_active' => false, 'order' => 999]);
        $user = User::factory()->create(['phone' => '0911', 'city_id' => $own->id, 'muslim_since' => today()]);

        $this->actingAs($user)->get('/app/profile/edit')->assertOk()->assertSee('ወልቂጤ');
        $this->post('/app/logout');
        $this->get('/app/register')->assertDontSee('ወልቂጤ');
    }

    public function test_a_listed_city_name_typed_as_other_uses_that_city(): void
    {
        $this->post('/app/register', [
            'name' => 'Musa', 'email' => 'musa@example.com', 'password' => 'secret-password', 'password_confirmation' => 'secret-password',
            'phone' => '0911000002', 'city_other' => 'adama', 'shahada_date' => today()->toDateString(), 'terms' => '1',
        ])->assertRedirect();

        $this->assertSame($this->cityId('Adama'), User::where('email', 'musa@example.com')->value('city_id'));
    }

    public function test_a_city_or_other_is_required(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'X', 'email' => 'x@example.com', 'password' => 'secret-password', 'phone' => '0911000003', 'shahada_date' => today()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['city_id', 'city_other']);
    }

    public function test_the_signup_form_offers_other_and_the_shahada_chooser(): void
    {
        $this->get('/app/register')->assertOk()
            ->assertSee(__('Other — my city is not listed'))
            ->assertSee('name="city_other"', false)
            ->assertSee('noorShahada(', false)
            ->assertSee(__('I know the month and year'))
            ->assertDontSee('type="date"', false);
    }
}
