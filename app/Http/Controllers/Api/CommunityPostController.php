<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommunityPostResource;
use App\Models\CommunityPost;
use App\Models\PostLike;
use Illuminate\Http\Request;

class CommunityPostController extends Controller
{
    public function index(Request $request)
    {
        $posts = CommunityPost::query()
            ->approved()
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.addcslashes(trim($request->query('q')), '%_\\').'%';
                $query->where(fn ($q) => $q->where('title', 'like', $term)
                    ->orWhere('body', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)));
            })
            ->with('user')
            ->withCount('likes')
            ->latest()
            ->paginate(15);

        return CommunityPostResource::collection($posts);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'tag' => ['nullable', 'string', 'in:My story,Milestone,Question'],
        ]);

        $post = $request->user()->communityPosts()->create([
            ...$data,
            'status' => 'pending',
        ]);

        $post->setRelation('user', $request->user());
        $post->loadCount('likes');

        return response()->json([
            'message' => __('Your story has been submitted and is awaiting review.'),
            'post' => new CommunityPostResource($post),
        ], 201);
    }

    public function show(Request $request, CommunityPost $post)
    {
        $user = $request->user();

        if ($post->status !== 'approved' && $post->user_id !== $user?->id && ! $user?->isAdmin()) {
            abort(404);
        }

        $post->load('user')->loadCount('likes');

        return new CommunityPostResource($post);
    }

    public function toggleLike(Request $request, CommunityPost $post)
    {
        $user = $request->user();

        $like = PostLike::where('community_post_id', $post->id)->where('user_id', $user->id)->first();

        if ($like) {
            $like->delete();

            return response()->json(['liked' => false]);
        }

        PostLike::create(['community_post_id' => $post->id, 'user_id' => $user->id]);

        return response()->json(['liked' => true]);
    }
}
