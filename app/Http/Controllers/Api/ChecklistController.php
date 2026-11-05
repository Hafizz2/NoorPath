<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChecklistItemResource;
use App\Models\ChecklistItem;
use App\Models\UserChecklistLog;
use App\Services\GamificationService;
use App\Support\LocalDay;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChecklistController extends Controller
{
    public const MAX_CUSTOM_HABITS = 10;

    public function __construct(private GamificationService $gamification) {}

    public function today(Request $request)
    {
        $userId = $request->user()->id;

        $date = LocalDay::today();
        if ($request->filled('date')) {
            $requested = rescue(fn () => LocalDay::parse((string) $request->query('date')), null, false);
            if ($requested && $requested->lte($date)) {
                $date = $requested;
            }
        }

        $items = ChecklistItem::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $userId))
            ->orderBy('order')
            ->with(['lesson', 'guide'])
            ->withCount(['logs as today_log_count' => fn ($q) => $q->where('user_id', $userId)->where('log_date', $date)])
            ->get();

        return ChecklistItemResource::collection($items);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();

        // Each habit earns points every day; a cap keeps that honest.
        if (ChecklistItem::where('user_id', $user->id)->where('is_active', true)->count() >= self::MAX_CUSTOM_HABITS) {
            return response()->json(['message' => __('You can have up to :count of your own habits.', ['count' => self::MAX_CUSTOM_HABITS])], 422);
        }

        $item = ChecklistItem::create([
            'slug' => 'custom-'.$user->id.'-'.Str::random(8),
            'type' => 'habit',
            'icon' => 'star',
            // The user's own words, shown whatever language they switch to.
            'title' => collect(config('cms.locales'))->mapWithKeys(fn ($locale) => [$locale => $data['title']])->all(),
            'points' => 5,
            'order' => 999,
            'is_active' => true,
            'is_custom' => true,
            'user_id' => $user->id,
        ]);

        return response()->json(new ChecklistItemResource($item), 201);
    }

    public function toggle(Request $request, ChecklistItem $item)
    {
        // date + completed let the app replay ticks made offline: "set this day to done" is safe to
        // send twice, and a tick made before midnight still counts for that day (up to a week back).
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'completed' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        // Shared tasks, or the learner's own habits — never someone else's.
        abort_if(! $item->is_active || ($item->user_id !== null && $item->user_id !== $user->id), 404);

        $today = LocalDay::today();
        if (! empty($data['date'])) {
            $requested = LocalDay::parse($data['date']);
            if ($requested->gt($today) || $requested->lt($today->copy()->subDays(7))) {
                return response()->json(['message' => __('That day can no longer be changed.')], 422);
            }
            $today = $requested;
        }

        $log = UserChecklistLog::where([
            'user_id' => $user->id,
            'checklist_item_id' => $item->id,
            'log_date' => $today,
        ])->first();

        if (isset($data['completed']) && (bool) $data['completed'] === (bool) $log) {
            return response()->json(['completed' => (bool) $log]);
        }

        if ($log) {
            $log->delete();
            // Gems go back too, or ticking and un-ticking would mint gems.
            $this->gamification->revokePoints($user, $item->points, 'checklist', $item->id, "Un-checked: {$item->slug}");

            return response()->json(['completed' => false]);
        }

        UserChecklistLog::create([
            'user_id' => $user->id,
            'checklist_item_id' => $item->id,
            'log_date' => $today,
            'completed_at' => now(),
        ]);

        $this->gamification->awardPoints($user, $item->points, 'checklist', $item->id, "Checked: {$item->slug}");

        return response()->json(['completed' => true, 'points_awarded' => $item->points]);
    }
}
