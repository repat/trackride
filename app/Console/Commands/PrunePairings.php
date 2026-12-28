<?php

namespace App\Console\Commands;

use App\Models\DevicePairingToken;
use Illuminate\Console\Command;

class PrunePairings extends Command
{
    protected $signature = 'pairings:prune';

    protected $description = 'Delete expired or used device pairing tokens';

    public function handle(): int
    {
        $deleted = DevicePairingToken::query()
            ->whereNotNull('used_at')
            ->orWhere('expires_at', '<', now())
            ->delete();

        $this->info("Pruned {$deleted} pairing tokens.");

        return self::SUCCESS;
    }
}
