<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChecklistItemResource;
use App\Models\ChecklistItem;
use App\Models\UserChecklistLog;
use App\Services\GamificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ChecklistController extends Controller
{
    public function __construct(private GamificationService $gamification) {}

    public function today(Request $request)
    {
        $userId = $request->user()->id;

        $date = Carbon::today();
        if ($request->filled('date')) {
            $requested = Carbon::parse($request->query('date'))->startOfDay();
            if (! $requested->isFuture()) {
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
        $today = Carbon::today();
        if (! empty($data['date'])) {
            $requested = Carbon::parse($data['date'])->startOfDay();
            if ($requested->isFuture() || $requested->lt($today->copy()->subDays(7))) {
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
            $user->decrement('points_total', $item->points);
            $user->pointsLedger()->create([
                'points' => -$item->points,
                'source_type' => 'checklist',
                'source_id' => $item->id,
                'description' => "Un-checked: {$item->slug}",
            ]);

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
