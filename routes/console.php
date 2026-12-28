<?php

use App\Console\Commands\PruneLocations;
use App\Console\Commands\PrunePairings;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(PruneLocations::class)->daily()->withoutOverlapping();
Schedule::command(PrunePairings::class)->daily()->withoutOverlapping();
