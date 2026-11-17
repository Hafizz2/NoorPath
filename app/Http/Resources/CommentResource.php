<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'post_id' => $this->community_post_id,
            'body' => $this->body,
            'user' => new UserSummaryResource($this->whenLoaded('user')),
            'created_at' => $this->created_at,
        ];
    }
}
