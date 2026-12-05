<?php

namespace App\Console\Commands;

use App\Models\Estate;
use Illuminate\Console\Command;

class ExpireEstateTrials extends Command
{
    protected $signature = 'subscriptions:expire-trials';

    protected $description = 'Suspend estates whose trial or paid period has ended without renewal';

    public function handle(): int
    {
        $expired = Estate::expireOverdueTrials();

        $this->info("Suspended {$expired} estate".($expired === 1 ? '' : 's').' after trial or subscription expiry.');

        return self::SUCCESS;
    }
}
