<?php

namespace App\Console\Commands;

use App\Models\VisitorPass;
use Illuminate\Console\Command;

class ExpireVisitorPasses extends Command
{
    protected $signature = 'passes:expire';

    protected $description = 'Mark overdue visitor passes as expired';

    public function handle(): int
    {
        $expired = VisitorPass::expireOverduePasses();

        $this->info("Expired {$expired} visitor pass".($expired === 1 ? '' : 'es').'.');

        return self::SUCCESS;
    }
}
