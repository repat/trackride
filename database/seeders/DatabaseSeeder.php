<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Production seeding is intentionally a no-op: installations create their
     * company + administrator through the browser installer. For local/demo
     * data run: php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        //
    }
}
