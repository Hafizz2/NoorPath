<?php

use App\Support\ContentPackages;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Scholars asked that love of Allah and the Prophet's character come before
 * the fiqh: "Knowing and Loving Allah" goes right after the introduction and
 * "The Prophet in Daily Life" right after "Your Faith". The content files
 * (database/data/book, content-seed.json) carry the same order.
 *
 * Only the journeys' order changes, so learners' progress is untouched.
 * Journeys not imported yet are skipped; their import sets the same order.
 */
return new class extends Migration
{
    private const ORDER = [
        'path-00-foundations' => 0, 'path-13-loving-allah' => 1, 'path-01-faith' => 2, 'path-14-prophet-daily' => 3,
        'path-02-purity' => 4, 'path-03-prayer' => 5, 'path-04-fasting' => 6, 'path-05-zakat' => 7, 'path-06-hajj' => 8,
        'path-07-business' => 9, 'path-08-food' => 10, 'path-09-clothing' => 11, 'path-10-family' => 12,
        'path-11-character' => 13, 'path-12-new-life' => 14,
    ];

    private const OLD = [
        'path-00-foundations' => 0, 'path-01-faith' => 1, 'path-02-purity' => 2, 'path-03-prayer' => 3, 'path-04-fasting' => 4,
        'path-05-zakat' => 5, 'path-06-hajj' => 6, 'path-07-business' => 7, 'path-08-food' => 8, 'path-09-clothing' => 9,
        'path-10-family' => 10, 'path-11-character' => 11, 'path-12-new-life' => 12, 'path-13-loving-allah' => 13, 'path-14-prophet-daily' => 14,
    ];

    public function up(): void
    {
        $this->apply(self::ORDER);
    }

    public function down(): void
    {
        $this->apply(self::OLD);
    }

    private function apply(array $order): void
    {
        foreach ($order as $slug => $position) {
            DB::table('paths')->where('slug', $slug)->update(['order' => $position]);
        }
        // Query-builder updates skip model events: tell the phone app's packages to rebuild.
        ContentPackages::flush();
    }
};
