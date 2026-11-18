<?php

namespace Tests\Feature;

use App\Models\ChecklistItem;
use App\Models\Comment;
use App\Models\CommunityPost;
use App\Models\ContentReport;
use App\Models\Lesson;
use App\Models\Path;
use App\Models\SyncEvent;
use App\Models\User;
use App\Models\UserChecklistLog;
use App\Support\ContentPackages;
use App\Support\LocalDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The API the Android app uses: token sign-in, offline content packages and POST /sync. */
class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    // --- Sign-in -------------------------------------------------------------

    public function test_login_gives_a_device_token_and_the_learners_state(): void
    {
        $user = $this->user(['password' => bcrypt('secret-password')]);

        $response = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'secret-password', 'device_name' => 'Pixel 7'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user', 'state' => ['user', 'stats', 'progress', 'checklist_logs', 'habits', 'badges', 'my_posts', 'server_time', 'today']]);

        $this->assertSame('Pixel 7', $user->tokens()->first()->name);

        $this->withToken($response->json('token'))->getJson('/api/v1/auth/me')
            ->assertOk()->assertJsonPath('user.email', $user->email);
    }

    public function test_wrong_password_is_refused(): void
    {
        $user = $this->user(['password' => bcrypt('secret-password')]);

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'nope'])->assertUnauthorized();
    }

    public function test_the_app_can_edit_the_learners_details(): void
    {
        $user = $this->user();
        $city = \App\Models\City::create(['name' => ['en' => 'Adama', 'am' => 'አዳማ'], 'order' => 1, 'is_active' => true]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/me/profile?locale=en', [
            'name' => 'Amina Yusuf',
            'phone' => '+251 911 000 000',
            'city_id' => $city->id,
            'shahada_date' => '2024-03-15',
        ])->assertOk()
            ->assertJsonPath('user.name', 'Amina Yusuf')
            ->assertJsonPath('user.city_id', $city->id)
            ->assertJsonPath('user.city_name', 'Adama')
            ->assertJsonPath('user.muslim_since', '2024-03-15');

        // "Other": a typed city is saved for the team to review, and its name still shows.
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/me/profile?locale=en', [
            'name' => 'Amina Yusuf',
            'phone' => '+251 911 000 000',
            'city_other' => 'Bishoftu',
            'shahada_date' => '2024-03-15',
        ])->assertOk()->assertJsonPath('user.city_name', 'Bishoftu');

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/me/profile?locale=en', ['name' => '', 'phone' => 'abc'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone']);
    }

    // --- Content packages ----------------------------------------------------

    public function test_the_manifest_lists_core_and_each_journey_with_checksums(): void
    {
        $lesson = $this->lesson();

        $manifest = $this->getJson('/api/v1/content/manifest?locale=en')->assertOk()->json();

        $this->assertSame(ContentPackages::FORMAT, $manifest['format']);
        $this->assertSame(['core', 'search', 'path-'.$lesson->level->path_id], array_column($manifest['packages'], 'id'));
        $this->assertSame(['package' => 'path-'.$lesson->level->path_id, 'level_id' => $lesson->level_id], $manifest['first_unit']);

        foreach ($manifest['packages'] as $entry) {
            $body = $this->get('/api/v1/content/package/'.$entry['id'].'?locale=en')->assertOk()->streamedContent();
            $this->assertSame($entry['checksum'], 'sha256:'.hash('sha256', $body), 'checksum of '.$entry['id']);
            $this->assertSame($entry['bytes'], strlen($body));
        }
    }

    public function test_a_journey_package_has_its_lessons_quiz_answers_and_no_personal_progress(): void
    {
        $lesson = $this->lesson();
        $lesson->quiz->questions()->create([
            'question' => ['en' => 'Q'], 'options' => ['en' => ['A', 'B']], 'correct_index' => 1, 'points' => 5, 'order' => 1,
        ]);
        $this->actingAs($this->user())->postJson("/api/v1/lessons/{$lesson->id}/complete");

        $package = json_decode($this->get('/api/v1/content/package/path-'.$lesson->level->path_id.'?locale=en')->streamedContent(), true);

        $this->assertSame('Wudu', $package['lessons'][0]['title']);
        $this->assertSame(1, $package['lessons'][0]['quiz']['questions'][0]['correct_index']);
        $this->assertArrayNotHasKey('progress', $package['lessons'][0]);
        $this->assertArrayNotHasKey('completed', $package['path']['levels'][0]['lessons'][0]);
    }

    public function test_packages_list_their_media_with_size_and_md5(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('lessons/cover.webp', 'picture-bytes');
        Storage::disk('public')->put('lessons/talk.mp3', 'audio-bytes');

        $lesson = $this->lesson();
        $lesson->update(['cover_image' => 'lessons/cover.webp', 'content' => ['en' => [['type' => 'audio', 'audio' => 'lessons/talk.mp3', 'title' => 'Listen']]]]);

        $package = json_decode($this->get('/api/v1/content/package/path-'.$lesson->level->path_id.'?locale=en')->streamedContent(), true);
        $media = collect($package['media'])->keyBy('kind');

        $this->assertSame(md5('picture-bytes'), $media['image']['md5']);
        $this->assertSame(strlen('audio-bytes'), $media['audio']['bytes']);
        $this->assertSame($lesson->level_id, $media['audio']['level_id']);
        $this->assertStringStartsWith('http', $media['audio']['url']);

        $manifest = $this->getJson('/api/v1/content/manifest?locale=en')->json();
        $entry = collect($manifest['packages'])->firstWhere('id', 'path-'.$lesson->level->path_id);
        $this->assertSame(['count' => 1, 'bytes' => strlen('audio-bytes')], $entry['media']['audio']);
    }

    public function test_changing_content_changes_the_version_and_only_that_package(): void
    {
        $lesson = $this->lesson();
        $before = collect($this->getJson('/api/v1/content/manifest?locale=en')->json('packages'))->pluck('checksum', 'id');
        $version = $this->getJson('/api/v1/content/manifest?locale=en')->json('version');

        $lesson->update(['title' => ['en' => 'Wudu, step by step']]);

        $after = $this->getJson('/api/v1/content/manifest?locale=en')->json();
        $this->assertNotSame($version, $after['version']);
        $checksums = collect($after['packages'])->pluck('checksum', 'id');
        $this->assertNotSame($before['path-'.$lesson->level->path_id], $checksums['path-'.$lesson->level->path_id]);
        $this->assertSame($before['core'], $checksums['core']);
    }

    public function test_a_learners_own_habit_is_not_a_content_change(): void
    {
        $this->lesson();
        $version = ContentPackages::version();

        ChecklistItem::create(['slug' => 'mine', 'type' => 'habit', 'title' => ['en' => 'Mine'], 'points' => 5, 'order' => 1, 'is_active' => true, 'is_custom' => true, 'user_id' => $this->user()->id]);

        $this->assertSame($version, ContentPackages::version());
    }

    public function test_unknown_packages_are_not_found(): void
    {
        $this->get('/api/v1/content/package/path-999999')->assertNotFound();
        $this->get('/api/v1/content/package/../../.env')->assertNotFound();
    }

    // --- Sync ----------------------------------------------------------------

    public function test_sync_applies_each_event_once(): void
    {
        $user = $this->user();
        $lesson = $this->lesson();
        $event = $this->event('lesson.complete', ['lesson_id' => $lesson->id]);

        $first = $this->sync($user, [$event])->assertOk();
        $first->assertJsonPath('results.0.status', 'applied')->assertJsonPath('results.0.result.points_awarded', 10);
        $first->assertJsonPath('state.stats.points_total', 10);

        $again = $this->sync($user, [$event])->assertOk();
        $again->assertJsonPath('results.0.status', 'applied')->assertJsonPath('results.0.duplicate', true);
        $again->assertJsonPath('state.stats.points_total', 10);

        $this->assertSame(1, SyncEvent::count());
        $this->assertSame(1, $user->pointsLedger()->count());
    }

    public function test_an_offline_quiz_is_graded_by_the_server(): void
    {
        $user = $this->user();
        $lesson = $this->lesson();
        $question = $lesson->quiz->questions()->create([
            'question' => ['en' => 'Q'], 'options' => ['en' => ['A', 'B']], 'correct_index' => 1, 'points' => 5, 'order' => 1,
        ]);

        $this->sync($user, [$this->event('quiz.submit', ['lesson_id' => $lesson->id, 'answers' => [['question_id' => $question->id, 'answer' => 0]]])])
            ->assertJsonPath('results.0.result.passed', false)
            ->assertJsonPath('state.progress.0.quiz_passed', false)
            ->assertJsonPath('state.progress.0.completed_at', null);

        $this->sync($user, [$this->event('quiz.submit', ['lesson_id' => $lesson->id, 'answers' => [['question_id' => $question->id, 'answer' => 1]]])])
            ->assertJsonPath('results.0.result.passed', true)
            ->assertJsonPath('state.progress.0.quiz_passed', true);
    }

    public function test_offline_days_count_for_the_day_they_were_made(): void
    {
        $user = $this->user();
        $item = ChecklistItem::create(['slug' => 'fajr', 'type' => 'prayer', 'title' => ['en' => 'Fajr'], 'points' => 5, 'order' => 1, 'is_active' => true]);
        $threeDaysAgo = LocalDay::today()->subDays(3);
        $twoDaysAgo = LocalDay::today()->subDays(2);

        $this->sync($user, [
            $this->event('checklist.set', ['item_id' => $item->id, 'date' => $threeDaysAgo->toDateString(), 'completed' => true], $threeDaysAgo->copy()->setTime(6, 0)),
            $this->event('checklist.set', ['item_id' => $item->id, 'date' => $twoDaysAgo->toDateString(), 'completed' => true], $twoDaysAgo->copy()->setTime(6, 0)),
        ])->assertJsonPath('results.1.status', 'applied');

        $this->assertSame(2, UserChecklistLog::where('user_id', $user->id)->count());
        $user->refresh();
        $this->assertSame(2, $user->current_streak_days);
        $this->assertSame($twoDaysAgo->toDateString(), $user->last_activity_date->toDateString());
    }

    public function test_days_older_than_30_are_refused_but_the_batch_goes_on(): void
    {
        $user = $this->user();
        $item = ChecklistItem::create(['slug' => 'fajr', 'type' => 'prayer', 'title' => ['en' => 'Fajr'], 'points' => 5, 'order' => 1, 'is_active' => true]);
        $lesson = $this->lesson();
        $old = LocalDay::today()->subDays(40)->toDateString();

        $this->sync($user, [
            $this->event('checklist.set', ['item_id' => $item->id, 'date' => $old, 'completed' => true]),
            $this->event('lesson.complete', ['lesson_id' => $lesson->id]),
        ])
            ->assertJsonPath('results.0.status', 'rejected')
            ->assertJsonPath('results.0.message', __('That day can no longer be changed.'))
            ->assertJsonPath('results.1.status', 'applied');
    }

    public function test_a_habit_made_offline_can_be_ticked_in_the_same_batch(): void
    {
        $user = $this->user();
        $create = $this->event('checklist.create', ['title' => 'Read Quran']);

        $response = $this->sync($user, [
            $create,
            $this->event('checklist.set', ['item_client_id' => $create['id'], 'date' => LocalDay::today()->toDateString(), 'completed' => true]),
        ]);

        $response->assertJsonPath('results.1.status', 'applied')->assertJsonPath('state.habits.0.title', 'Read Quran');
        $this->assertSame(1, $response->json('state.checklist_logs') ? count($response->json('state.checklist_logs')) : 0);
    }

    public function test_posts_replies_likes_reports_and_blocks_sync(): void
    {
        config(['cms.community_replies' => true]);
        $user = $this->user();
        $other = $this->user();
        $post = CommunityPost::create(['user_id' => $other->id, 'body' => 'My story', 'status' => 'approved']);

        $response = $this->sync($user, [
            $this->event('post.create', ['body' => 'Alhamdulillah', 'tag' => 'Milestone']),
            $this->event('comment.create', ['post_id' => $post->id, 'body' => 'MashaAllah']),
            $this->event('post.like', ['post_id' => $post->id, 'liked' => true]),
            $this->event('report.create', ['type' => 'post', 'id' => $post->id, 'reason' => 'spam']),
            $this->event('user.block', ['user_id' => $other->id, 'blocked' => true]),
        ])->assertOk();

        $this->assertSame(['applied'], array_values(array_unique(array_column($response->json('results'), 'status'))));
        $response->assertJsonPath('state.my_posts.0.status', 'pending');
        $response->assertJsonPath('state.blocked_user_ids', [$other->id]);
        $this->assertSame(1, Comment::where('community_post_id', $post->id)->count());
        $this->assertSame(1, ContentReport::count());

        // Blocked: their posts no longer show for this learner.
        $this->actingAs($user)->getJson('/api/v1/community/posts')->assertJsonCount(0, 'data');
        $this->actingAs($this->user())->getJson('/api/v1/community/posts')->assertJsonCount(1, 'data');
    }

    public function test_an_unknown_event_type_is_refused_not_fatal(): void
    {
        $this->sync($this->user(), [$this->event('teleport', [])])->assertOk()->assertJsonPath('results.0.status', 'rejected');
    }

    public function test_a_token_close_to_expiry_is_renewed(): void
    {
        $user = $this->user();
        $token = $user->createToken('Pixel');
        $token->accessToken->forceFill(['created_at' => now()->subDays(80)])->save();

        $response = $this->withToken($token->plainTextToken)->postJson('/api/v1/sync', ['events' => []])->assertOk();

        $this->assertNotEmpty($response->json('token'));
        $this->withToken($response->json('token'))->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_sync_needs_a_signed_in_learner(): void
    {
        $this->postJson('/api/v1/sync', ['events' => []])->assertUnauthorized();
    }

    // --- Community endpoints -----------------------------------------------

    public function test_replies_and_reports_from_the_api(): void
    {
        config(['cms.community_replies' => true]);
        $user = $this->user();
        $post = CommunityPost::create(['user_id' => $this->user()->id, 'body' => 'Story', 'status' => 'approved']);

        $this->actingAs($user)->postJson("/api/v1/community/posts/{$post->id}/comments", ['body' => 'Ameen'])->assertCreated()
            ->assertJsonPath('comment.post_id', $post->id);
        $this->getJson("/api/v1/community/posts/{$post->id}")->assertJsonPath('data.comments.0.body', 'Ameen');

        $this->postJson("/api/v1/community/posts/{$post->id}/report", ['reason' => 'offensive'])->assertCreated();
        $this->postJson("/api/v1/community/posts/{$post->id}/report", ['reason' => 'nonsense'])->assertUnprocessable();
    }

    public function test_replies_stay_off_unless_switched_on(): void
    {
        $user = $this->user();
        $post = CommunityPost::create(['user_id' => $this->user()->id, 'body' => 'Story', 'status' => 'approved']);

        $this->sync($user, [$this->event('comment.create', ['post_id' => $post->id, 'body' => 'Hi'])])
            ->assertJsonPath('results.0.status', 'rejected');

        $core = json_decode($this->get('/api/v1/content/package/core?locale=en')->streamedContent(), true);
        $this->assertFalse($core['features']['community_replies']);
    }

    // --- Helpers -------------------------------------------------------------

    private function sync(User $user, array $events)
    {
        return $this->actingAs($user, 'sanctum')->postJson('/api/v1/sync', ['events' => $events]);
    }

    private function event(string $type, array $payload, $at = null): array
    {
        return ['id' => (string) Str::uuid(), 'type' => $type, 'at' => ($at ?? now())->toIso8601String(), 'payload' => $payload];
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(['phone' => '0911000000', 'city_id' => $this->cityId('Adama'), 'muslim_since' => today(), ...$attributes]);
    }

    private function lesson(): Lesson
    {
        $path = Path::create(['slug' => 'p-'.Str::random(5), 'title' => ['en' => 'Faith'], 'order' => 1, 'is_published' => true]);
        $level = $path->levels()->create(['slug' => 'l', 'title' => ['en' => 'Basics'], 'order' => 1, 'is_published' => true]);

        return $level->lessons()->create(['slug' => 'wudu', 'title' => ['en' => 'Wudu'], 'points' => 10, 'order' => 1, 'is_published' => true]);
    }
}
