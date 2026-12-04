<?php

namespace Tests\Feature;

use App\Models\ChecklistItem;
use App\Models\CommunityPost;
use App\Models\Guide;
use App\Models\Mentor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MentorsChecklistCommunityTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attributes = []): User
    {
        return User::factory()->create(['phone' => '0911000000', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today(), ...$attributes]);
    }

    public function test_signed_in_users_see_active_mentors_and_their_cities(): void
    {
        \App\Models\Setting::put('mentors_enabled', true);
        Mentor::create(['name' => 'Ahmed', 'phone' => '+251911111111', 'city_id' => $this->cityId('Adama'), 'address' => 'Posta Bet']);
        Mentor::create(['name' => 'Fatuma', 'phone' => '+251922222222', 'city_id' => $this->cityId('Addis Ababa'), 'address' => 'Piassa']);
        Mentor::create(['name' => 'Hidden', 'phone' => '0933', 'city_id' => $this->cityId('Hawassa'), 'is_active' => false]);

        $this->getJson('/api/v1/mentors')->assertUnauthorized();

        $this->actingAs($this->user())->getJson('/api/v1/mentors')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('cities.*.name', ['አዲስ አበባ', 'አዳማ']) // list order, in Amharic
            ->assertJsonPath('data.0.phone', '+251911111111');

        $this->actingAs($this->user())->getJson('/api/v1/mentors?city_id='.$this->cityId('Addis Ababa'))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.address', 'Piassa');
    }

    public function test_mentors_page_is_linked_from_profile(): void
    {
        \App\Models\Setting::put('mentors_enabled', true);
        $this->get('/app/mentors')->assertRedirect(route('login'));

        $user = $this->user();

        $this->actingAs($user)->get('/app/profile')->assertOk()->assertSee(route('mentors'), false)->assertDontSee('Prayer reminders');
        $this->actingAs($user)->get('/app/mentors')->assertOk();
    }

    public function test_a_daily_task_can_open_its_guide(): void
    {
        $guide = Guide::create(['slug' => 'morning-adhkar', 'category' => 'daily-life', 'title' => ['en' => 'Morning adhkar'], 'is_published' => true]);
        ChecklistItem::create(['slug' => 'adhkar', 'type' => 'habit', 'title' => ['en' => 'Morning adhkar'], 'points' => 5, 'order' => 1, 'is_active' => true, 'guide_id' => $guide->id]);
        ChecklistItem::create(['slug' => 'water', 'type' => 'habit', 'title' => ['en' => 'Drink water'], 'points' => 5, 'order' => 2, 'is_active' => true]);

        $this->actingAs($this->user())->getJson('/api/v1/checklist/today')
            ->assertJsonPath('data.0.read_url', '/guides/morning-adhkar')
            ->assertJsonPath('data.1.read_url', null);
    }

    public function test_comments_are_off_and_search_finds_posts(): void
    {
        $author = $this->user(['name' => 'Yusuf']);
        $post = CommunityPost::create(['user_id' => $author->id, 'body' => 'My first Jumuah was beautiful', 'status' => 'approved']);
        CommunityPost::create(['user_id' => $author->id, 'body' => 'Learning wudu today', 'status' => 'approved']);

        $this->actingAs($author)->postJson("/api/v1/community/posts/{$post->id}/comments", ['body' => 'hi'])->assertNotFound();

        $this->getJson('/api/v1/community/posts?q=jumuah')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $post->id);
        $this->getJson('/api/v1/community/posts?q=Yusuf')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/community/posts?q=zzz')->assertJsonCount(0, 'data');
    }
}
