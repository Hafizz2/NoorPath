<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChecklistItemResource;
use App\Models\ChecklistItem;
use App\Services\LearnerActions;
use App\Support\LocalDay;
use Illuminate\Http\Request;

class ChecklistController extends Controller
{
    public const MAX_CUSTOM_HABITS = LearnerActions::MAX_CUSTOM_HABITS;

    public function __construct(private LearnerActions $actions) {}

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

        return response()->json(new ChecklistItemResource($this->actions->createHabit($request->user(), $data['title'])), 201);
    }

    public function toggle(Request $request, ChecklistItem $item)
    {
        // date + completed let the app replay ticks made offline: "set this day to done" is safe to
        // send twice, and a tick made before midnight still counts for that day (up to a week back).
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'completed' => ['nullable', 'boolean'],
        ]);

        $result = $this->actions->setChecklist(
            $request->user(),
            $item,
            empty($data['date']) ? null : LocalDay::parse($data['date']),
            isset($data['completed']) ? (bool) $data['completed'] : null,
        );
        unset($result['date']);

        return response()->json($result);
    }

    /** Removes one of the learner's own habits. */
    public function destroy(Request $request, ChecklistItem $item)
    {
        return response()->json($this->actions->deleteHabit($request->user(), $item));
    }
}
