<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PathResource;
use App\Models\Path;
use Illuminate\Http\Request;

class PathController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()?->id;

        $paths = Path::query()
            ->where('is_published', true)
            ->orderBy('order')
            ->with([
                'levels' => fn ($q) => $q->where('is_published', true),
                'levels.lessons' => fn ($q) => $q->where('is_published', true),
                'levels.lessons.quiz',
                'levels.lessons.progress' => fn ($q) => $q->where('user_id', $userId),
            ])
            ->get();

        return PathResource::collection($paths);
    }

    public function show(Request $request, Path $path)
    {
        $userId = $request->user()?->id;

        $path->load([
            'levels' => fn ($q) => $q->where('is_published', true),
            'levels.lessons' => fn ($q) => $q->where('is_published', true),
            'levels.lessons.quiz',
            'levels.lessons.progress' => fn ($q) => $q->where('user_id', $userId),
        ]);

        return new PathResource($path);
    }
}
