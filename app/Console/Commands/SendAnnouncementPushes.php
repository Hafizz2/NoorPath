<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use Illuminate\Console\Command;

/** Announcements marked "send as a push notification" go out once they are published (also ones scheduled for later). */
class SendAnnouncementPushes extends Command
{
    protected $signature = 'rihla:send-announcements';

    protected $description = 'Send published announcements as push notifications (once each)';

    public function handle(): int
    {
        $sent = 0;
        foreach (Announcement::query()->pushDue()->get() as $announcement) {
            $sent += $announcement->sendPush();
        }
        $this->info("Sent announcements to {$sent} learners.");

        return self::SUCCESS;
    }
}
