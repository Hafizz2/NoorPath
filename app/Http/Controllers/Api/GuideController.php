<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GuideDetailResource;
use App\Http\Resources\GuideSummaryResource;
use App\Models\Guide;
use Illuminate\Http\Request;

class GuideController extends Controller
{
    /** Published guides, optionally filtered by ?category= or ?featured=1. */
    public function index(Request $request)
    {
        $guides = Guide::published()
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->query('category')))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        return GuideSummaryResource::collection($guides)->additional([
            'categories' => collect(Guide::categories())
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values(),
        ]);
    }

    public function show(Guide $guide)
    {
        // Admins may preview drafts from the admin panel.
        abort_unless($guide->is_published || auth('sanctum')->user()?->canWriteContent(), 404);

        return new GuideDetailResource($guide);
    }
}
