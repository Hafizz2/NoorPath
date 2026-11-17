<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** user_id no longer sees posts and replies written by blocked_user_id. */
class UserBlock extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'blocked_user_id'];
}
