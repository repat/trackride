<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\LocationHistory;
use App\Support\TenantContext;
use Illuminate\Console\Command;

class PruneLocations extends Command
{
    protected $signature = 'locations:prune';

    protected $description = 'Delete location history older than each company retention setting';

    public function handle(): int
    {
        $context = app(TenantContext::class);
        $context->setSystem();
        $deleted = 0;

        foreach (Company::query()->with('settings')->get() as $company) {
            $days = (int) ($company->settings?->location_retention_days ?? 7);
            $context->setTenant((int) $company->id);
            $deleted += LocationHistory::query()
                ->where('received_at', '<', now()->subDays($days))
                ->delete();
        }

        $context->setSystem();
        $this->info("Pruned {$deleted} location history rows.");

        return self::SUCCESS;
    }
}
