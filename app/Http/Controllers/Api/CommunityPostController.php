<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Http\Resources\CommunityPostResource;
use App\Models\Comment;
use App\Models\CommunityPost;
use App\Models\ContentReport;
use App\Models\User;
use App\Services\LearnerActions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommunityPostController extends Controller
{
    public function __construct(private LearnerActions $actions) {}

    /** Approved posts, newest first, without the ones by people the viewer blocked. */
    public function index(Request $request)
    {
        $blocked = $this->blockedBy($request);

        $posts = CommunityPost::query()
            ->approved()
            ->when($blocked, fn ($q) => $q->whereNotIn('user_id', $blocked))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.addcslashes(trim($request->query('q')), '%_\\').'%';
                $query->where(fn ($q) => $q->where('title', 'like', $term)
                    ->orWhere('body', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)));
            })
            ->with('user')
            ->withCount(['likes', 'comments' => fn ($q) => $q->where('status', 'approved')->when($blocked, fn ($c) => $c->whereNotIn('user_id', $blocked))])
            ->latest()
            ->paginate(15);

        return CommunityPostResource::collection($posts);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'tag' => ['nullable', 'string', Rule::in(LearnerActions::POST_TAGS)],
        ]);

        return response()->json([
            'message' => __('Your story has been submitted and is awaiting review.'),
            'post' => new CommunityPostResource($this->actions->createPost($request->user(), $data)),
        ], 201);
    }

    /** One post with its replies (oldest first). */
    public function show(Request $request, CommunityPost $post)
    {
        $user = $request->user();

        if ($post->status !== 'approved' && $post->user_id !== $user?->id && ! $user?->isAdmin()) {
            abort(404);
        }

        $blocked = $this->blockedBy($request);
        $post->load(['user', 'comments' => fn ($q) => $q->where('status', 'approved')
            ->when($blocked, fn ($c) => $c->whereNotIn('user_id', $blocked))
            ->with('user')->oldest()])
            ->loadCount('likes');
        $post->setAttribute('comments_count', $post->comments->count());

        return new CommunityPostResource($post);
    }

    public function toggleLike(Request $request, CommunityPost $post)
    {
        return response()->json($this->actions->setLike($request->user(), $post));
    }

    public function storeComment(Request $request, CommunityPost $post)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        return response()->json(['comment' => new CommentResource($this->actions->createComment($request->user(), $post, $data['body']))], 201);
    }

    public function reportPost(Request $request, CommunityPost $post)
    {
        return $this->report($request, $post);
    }

    public function reportComment(Request $request, Comment $comment)
    {
        return $this->report($request, $comment);
    }

    public function block(Request $request, User $user)
    {
        return response()->json($this->actions->setBlock($request->user(), $user, true));
    }

    public function unblock(Request $request, User $user)
    {
        return response()->json($this->actions->setBlock($request->user(), $user, false));
    }

    private function report(Request $request, CommunityPost|Comment $content)
    {
        $data = $request->validate([
            'reason' => ['required', Rule::in(ContentReport::REASONS)],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->actions->report($request->user(), $content, $data['reason'], $data['details'] ?? null);

        return response()->json(['message' => __('Thank you. Our moderators will look at it.')], 201);
    }

    /** @return int[] */
    private function blockedBy(Request $request): array
    {
        return $request->user('sanctum')?->blockedUserIds() ?? [];
    }
}
