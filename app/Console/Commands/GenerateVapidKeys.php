<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeys extends Command
{
    protected $signature = 'rihla:vapid';

    protected $description = 'Make the key pair for phone notifications (put the lines in .env once, then keep them)';

    public function handle(): int
    {
        $keys = VAPID::createVapidKeys();

        $this->line('Add these to .env (keep them — new keys sign everyone out of notifications):');
        $this->newLine();
        $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);

        return self::SUCCESS;
    }
}
