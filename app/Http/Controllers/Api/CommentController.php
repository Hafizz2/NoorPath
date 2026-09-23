<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Models\CommunityPost;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, CommunityPost $post)
    {
        if ($post->status !== 'approved') {
            abort(404);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $comment = $post->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return response()->json(new CommentResource($comment->load('user')), 201);
    }
}
