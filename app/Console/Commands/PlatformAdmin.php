<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PlatformAdmin extends Command
{
    protected $signature = 'trackride:platform-admin {action=create : create|list|suspend|activate} {--email= : Admin email} {--name= : Admin name} {--password= : Admin password (prompted if omitted)}';

    protected $description = 'Manage global platform administrators (users with role=platform_admin); cloud edition only';

    public function handle(): int
    {
        if (config('trackride.edition') !== 'cloud') {
            $this->error('Platform admins are only available in the cloud edition (APP_EDITION=cloud).');

            return self::FAILURE;
        }

        return match ($this->argument('action')) {
            'list' => $this->listAdmins(),
            'suspend' => $this->setStatus('suspended'),
            'activate' => $this->setStatus('active'),
            default => $this->createAdmin(),
        };
    }

    protected function createAdmin(): int
    {
        $email = $this->option('email') ?: $this->ask('Email');
        $name = $this->option('name') ?: $this->ask('Name', 'Platform Admin');
        $password = $this->option('password') ?: $this->secret('Password');

        if ($email === null || $password === null || $password === '') {
            $this->error('Email and password are required.');

            return self::FAILURE;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'company_id' => null,
                'name' => $name,
                'password' => $password,
                'role' => 'platform_admin',
                'status' => 'active',
            ]
        );

        $this->info("Platform admin ready: {$user->email} (id {$user->id})");

        return self::SUCCESS;
    }

    protected function listAdmins(): int
    {
        $admins = User::query()
            ->where('role', 'platform_admin')
            ->withTrashed()
            ->get(['id', 'name', 'email', 'status', 'deleted_at']);

        $this->table(['ID', 'Name', 'Email', 'Status'], $admins->map(fn ($a) => [
            $a->id, $a->name, $a->email, $a->deleted_at ? 'deleted' : $a->status,
        ])->all());

        return self::SUCCESS;
    }

    protected function setStatus(string $status): int
    {
        $email = $this->option('email') ?: $this->ask('Email of platform admin');

        $user = User::query()->where('email', $email)->where('role', 'platform_admin')->first();
        if ($user === null) {
            $this->error('Platform admin not found.');

            return self::FAILURE;
        }

        $user->update(['status' => $status]);
        $this->info("Platform admin {$email} is now {$status}.");

        return self::SUCCESS;
    }
}
