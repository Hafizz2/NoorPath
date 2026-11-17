<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A learner action that can't be done (a day too old to change, too many
 * habits, a post that isn't there). The web endpoints answer it as JSON with
 * this status; POST /sync records it as a rejected event and moves on.
 */
class ActionRejected extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public function render()
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }
}
