<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ActionRejected;
use App\Http\Controllers\Controller;
use App\Models\ChecklistItem;
use App\Models\Comment;
use App\Models\CommunityPost;
use App\Models\ContentReport;
use App\Models\Lesson;
use App\Models\Popup;
use App\Models\SyncEvent;
use App\Models\User;
use App\Services\LearnerActions;
use App\Support\ContentPackages;
use App\Support\LearnerState;
use App\Support\LocalDay;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

/**
 * POST /api/v1/sync — the phone app's offline actions, sent in a batch.
 *
 * Each event has the phone's own id (a UUID), its type, when it happened
 * ("at", the phone's clock) and its payload. Events are applied in order,
 * each on its own, and recorded in sync_events: an event sent again (the
 * answer got lost, the app retried) is answered from that record and never
 * applied twice. The answer ends with the learner's whole state, which the
 * phone takes as the truth.
 *
 * Offline actions count for the day they were made (the learner's day), up
 * to MAX_DAYS_BACK days ago; a clock in the future counts as today.
 */
class SyncController extends Controller
{
    public const MAX_EVENTS = 200;

    public const MAX_DAYS_BACK = 30;

    public const TYPES = ['lesson.complete', 'lesson.read', 'quiz.submit', 'checklist.set', 'checklist.create', 'checklist.delete',
        'post.create', 'comment.create', 'post.like', 'report.create', 'user.block', 'popup.ack'];

    /** A fresh token is handed out when the current one has fewer days than this left. */
    private const RENEW_TOKEN_DAYS = 30;

    public function __construct(private LearnerActions $actions) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'events' => ['present', 'array', 'max:'.self::MAX_EVENTS],
            'events.*.id' => ['required', 'uuid'],
            'events.*.type' => ['required', 'string'],
            'events.*.at' => ['nullable', 'date'],
            'events.*.payload' => ['nullable', 'array'],
        ]);

        $user = $request->user();
        $results = [];

        foreach ($data['events'] as $event) {
            $results[] = $this->apply($user, $event);
        }

        $response = [
            'results' => $results,
            'state' => LearnerState::for($user),
            'content_version' => ContentPackages::manifest($this->locale($request, $user))['version'],
        ];

        if ($token = $this->renewedToken($request)) {
            $response['token'] = $token;
        }

        return response()->json($response);
    }

    private function apply(User $user, array $event): array
    {
        $id = strtolower($event['id']);

        if ($done = SyncEvent::where('user_id', $user->id)->where('client_event_id', $id)->first()) {
            return $this->answer($done, duplicate: true);
        }

        $at = $this->moment($event['at'] ?? null);

        try {
            $record = DB::transaction(function () use ($user, $event, $id, $at) {
                try {
                    $status = 'applied';
                    $result = $this->handle($user, $event['type'], $event['payload'] ?? [], $at);
                } catch (ActionRejected $e) {
                    [$status, $result] = ['rejected', ['message' => $e->getMessage(), 'code' => $e->status]];
                } catch (ValidationException $e) {
                    [$status, $result] = ['rejected', ['message' => collect($e->errors())->flatten()->first(), 'code' => 422]];
                } catch (ModelNotFoundException) {
                    [$status, $result] = ['rejected', ['message' => __('Not found.'), 'code' => 404]];
                } catch (QueryException $e) {
                    throw $e; // the database had a moment: the phone sends it again later
                } catch (Throwable $e) {
                    // A bug must not block the phone's queue for ever (the learner's
                    // later actions wait behind this one): log it, answer, move on.
                    report($e);
                    [$status, $result] = ['rejected', ['message' => __('Something went wrong on our side. Please try again later.'), 'code' => 500]];
                }

                return SyncEvent::create([
                    'user_id' => $user->id,
                    'client_event_id' => $id,
                    'type' => $event['type'],
                    'client_created_at' => $at,
                    'status' => $status,
                    'result' => $result,
                ]);
            });
        } catch (QueryException $e) {
            // The same event arrived twice at the same moment: the other request applied it.
            $record = SyncEvent::where('user_id', $user->id)->where('client_event_id', $id)->first();
            if (! $record) {
                throw $e;
            }

            return $this->answer($record, duplicate: true);
        }

        return $this->answer($record);
    }

    private function handle(User $user, string $type, array $payload, CarbonInterface $at): array
    {
        $day = LocalDay::parse($at->copy()->setTimezone(LocalDay::timezone())->toDateString());

        switch ($type) {
            case 'lesson.complete':
                $p = $this->validate($payload, ['lesson_id' => ['required', 'integer']]);

                return $this->actions->completeLesson($user, $this->publishedLesson($p['lesson_id']), $day);

            case 'lesson.read':
                $p = $this->validate($payload, ['lesson_id' => ['required', 'integer']]);

                return $this->actions->readLesson($user, $this->publishedLesson($p['lesson_id']), $day);

            case 'quiz.submit':
                $p = $this->validate($payload, [
                    'lesson_id' => ['required', 'integer'],
                    'answers' => ['required', 'array'],
                    'answers.*.question_id' => ['required', 'integer'],
                    'answers.*.answer' => ['nullable'],
                ]);

                return $this->actions->submitQuiz($user, $this->publishedLesson($p['lesson_id']), $p['answers'], $day);

            case 'checklist.set':
                $p = $this->validate($payload, [
                    'item_id' => ['required_without:item_client_id', 'nullable', 'integer'],
                    'item_client_id' => ['required_without:item_id', 'nullable', 'uuid'], // a habit made offline, in an earlier event
                    'date' => ['required', 'date_format:Y-m-d'],
                    'completed' => ['required', 'boolean'],
                ]);
                $item = ChecklistItem::findOrFail($p['item_id'] ?? $this->habitMadeOffline($user, $p['item_client_id']));

                return $this->actions->setChecklist($user, $item, LocalDay::parse($p['date']), (bool) $p['completed'], self::MAX_DAYS_BACK);

            case 'checklist.create':
                $p = $this->validate($payload, ['title' => ['required', 'string', 'max:255']]);

                return ['item' => LearnerActions::habitResource($this->actions->createHabit($user, $p['title']))->resolve()];

            case 'checklist.delete':
                $p = $this->validate($payload, [
                    'item_id' => ['required_without:item_client_id', 'nullable', 'integer'],
                    'item_client_id' => ['required_without:item_id', 'nullable', 'uuid'],
                ]);

                return $this->actions->deleteHabit($user, ChecklistItem::findOrFail($p['item_id'] ?? $this->habitMadeOffline($user, $p['item_client_id'])));

            case 'popup.ack':
                $p = $this->validate($payload, ['popup_id' => ['required', 'integer']]);
                Popup::findOrFail($p['popup_id'])->acknowledge($user, 'app', $at);

                return ['popup_id' => $p['popup_id']];

            case 'post.create':
                $p = $this->validate($payload, [
                    'title' => ['nullable', 'string', 'max:255'],
                    'body' => ['required', 'string', 'max:5000'],
                    'tag' => ['nullable', 'string', Rule::in(LearnerActions::POST_TAGS)],
                ]);

                return ['post' => json_decode(json_encode(LearnerActions::postResource($this->actions->createPost($user, $p))), true)];

            case 'comment.create':
                $p = $this->validate($payload, ['post_id' => ['required', 'integer'], 'body' => ['required', 'string', 'max:2000']]);

                return ['comment' => json_decode(json_encode(LearnerActions::commentResource(
                    $this->actions->createComment($user, CommunityPost::findOrFail($p['post_id']), $p['body'])
                )), true)];

            case 'post.like':
                $p = $this->validate($payload, ['post_id' => ['required', 'integer'], 'liked' => ['required', 'boolean']]);

                return $this->actions->setLike($user, CommunityPost::findOrFail($p['post_id']), (bool) $p['liked']);

            case 'report.create':
                $p = $this->validate($payload, [
                    'type' => ['required', Rule::in(['post', 'comment'])],
                    'id' => ['required', 'integer'],
                    'reason' => ['required', Rule::in(ContentReport::REASONS)],
                    'details' => ['nullable', 'string', 'max:1000'],
                ]);
                $content = $p['type'] === 'post' ? CommunityPost::findOrFail($p['id']) : Comment::findOrFail($p['id']);
                $report = $this->actions->report($user, $content, $p['reason'], $p['details'] ?? null);

                return ['report_id' => $report->id];

            case 'user.block':
                $p = $this->validate($payload, ['user_id' => ['required', 'integer'], 'blocked' => ['required', 'boolean']]);

                return $this->actions->setBlock($user, User::findOrFail($p['user_id']), (bool) $p['blocked']);
        }

        throw new ActionRejected(__('This app version sent something the server does not understand. Please update the app.'));
    }

    private function validate(array $payload, array $rules): array
    {
        return Validator::make($payload, $rules)->validate();
    }

    private function publishedLesson(int $id): Lesson
    {
        return Lesson::where('is_published', true)->findOrFail($id);
    }

    /** The server id of a habit the phone created offline (checklist.create with that event id). */
    private function habitMadeOffline(User $user, string $clientId): int
    {
        $created = SyncEvent::where('user_id', $user->id)->where('client_event_id', strtolower($clientId))
            ->where('type', 'checklist.create')->where('status', 'applied')->first();

        return $created?->result['item']['id'] ?? throw new ActionRejected(__('Not found.'), 404);
    }

    /** When the event happened by the phone's clock, kept between MAX_DAYS_BACK days ago and now. */
    private function moment(?string $at): CarbonInterface
    {
        $now = Carbon::now();
        $moment = $at ? rescue(fn () => Carbon::parse($at), $now, false) : $now;
        $oldest = LocalDay::today()->subDays(self::MAX_DAYS_BACK);

        return $moment->gt($now) ? $now : ($moment->lt($oldest) ? $oldest->utc() : $moment->utc());
    }

    private function answer(SyncEvent $record, bool $duplicate = false): array
    {
        return array_filter([
            'id' => $record->client_event_id,
            'type' => $record->type,
            'status' => $record->status,
            'duplicate' => $duplicate ?: null,
            'result' => $record->status === 'applied' ? $record->result : null,
            'message' => $record->status === 'rejected' ? ($record->result['message'] ?? null) : null,
        ], fn ($value) => $value !== null);
    }

    private function locale(Request $request, User $user): string
    {
        $locale = (string) $request->query('locale', $user->locale ?: app()->getLocale());

        return in_array($locale, config('cms.locales'), true) ? $locale : config('cms.default_locale');
    }

    /**
     * App tokens expire (config sanctum.expiration). A phone that keeps
     * syncing gets a new token before that, so a learner who uses the app
     * offline for weeks is never logged out. The old token keeps working
     * for a week, in case this answer never reaches the phone.
     */
    private function renewedToken(Request $request): ?string
    {
        $token = $request->user()->currentAccessToken();
        $minutes = (int) config('sanctum.expiration');

        if (! $token instanceof PersonalAccessToken || $minutes <= 0) {
            return null;
        }

        $expires = $token->expires_at ?? $token->created_at->copy()->addMinutes($minutes);
        if ($expires->gt(now()->addDays(self::RENEW_TOKEN_DAYS))) {
            return null;
        }

        $new = $request->user()->createToken($token->name)->plainTextToken;
        $token->forceFill(['expires_at' => $expires->copy()->min(now()->addDays(7))])->save();

        return $new;
    }
}
