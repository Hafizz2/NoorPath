<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mentor;
use App\Models\Setting;
use Illuminate\Http\Request;

class MentorController extends Controller
{
    /** Active mentors, optionally for one ?city_id=, plus the cities to filter by. */
    public function index(Request $request)
    {
        abort_unless(Setting::mentorsEnabled(), 404);

        $mentors = Mentor::active()
            ->with('city')
            ->when($request->filled('city_id'), fn ($q) => $q->where('city_id', $request->integer('city_id')))
            ->orderBy('order')
            ->orderBy('name')
            ->get()
            ->map(fn (Mentor $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'phone' => $m->phone,
                'telegram' => $m->telegram,
                'telegram_url' => $m->telegram_url,
                'address' => $m->address,
                'city_id' => $m->city_id,
                'city' => $m->city?->name,
            ]);

        return response()->json([
            'data' => $mentors,
            'cities' => Mentor::cities(),
        ]);
    }
}
