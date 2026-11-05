<?php

namespace App\Filament\Concerns;

/**
 * People, community and settings screens: hidden from editors, who only
 * see the content tools (Course Builder, lessons, guides, daily tasks).
 */
trait AdminOnly
{
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }
}
