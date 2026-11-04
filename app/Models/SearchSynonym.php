<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A group of words search treats as the same (ሰላት = ሶላት = prayer). */
class SearchSynonym extends Model
{
    protected $fillable = ['terms'];

    protected function casts(): array
    {
        return ['terms' => 'array'];
    }
}
