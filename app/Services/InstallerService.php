<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;

class InstallerService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function lockPath(): string
    {
        return storage_path('app/trackride.installed');
    }

    public function isInstalled(): bool
    {
        if (file_exists($this->lockPath())) {
            return true;
        }

        try {
            return Company::query()->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array<string, array{ok: bool, detail: string}>
     */
    public function hostChecks(): array
    {
        $checks = [];
        $checks['php'] = [
            'ok' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'detail' => __('ui.installer.php_version', ['version' => PHP_VERSION]),
        ];

        foreach (['pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo'] as $extension) {
            $checks['ext_'.$extension] = [
                'ok' => extension_loaded($extension),
                'detail' => __('ui.installer.extension_detail', ['name' => $extension]),
            ];
        }

        $checks['ext_gd_optional'] = [
            'ok' => extension_loaded('gd'),
            'detail' => __('ui.installer.gd_detail'),
        ];

        foreach (['storage', 'bootstrap/cache'] as $name) {
            $path = base_path($name);
            $checks['writable_'.str_replace('/', '_', $name)] = [
                'ok' => is_dir($path) && is_writable($path),
                'detail' => __('ui.installer.writable_detail', ['name' => $name]),
            ];
        }

        $checks['database'] = $this->databaseCheck();

        return $checks;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function install(array $data): Company
    {
        $db = $this->databaseConfigFrom($data);

        // Test first: on failure nothing is written and no company is created.
        $this->testDatabaseConnection($db);
        $this->writeDatabaseEnv($db);
        $this->reconnectIfNeeded($db);

        Artisan::call('migrate', ['--force' => true]);

        $company = DB::transaction(function () use ($data) {
            $company = Company::create([
                'name' => $data['company_name'],
                'slug' => Str::slug($data['company_name']).'-'.Str::lower(Str::random(6)),
                'timezone' => $data['timezone'] ?? 'Europe/Berlin',
                'locale' => $data['locale'] ?? 'de',
            ]);

            CompanySetting::create(['company_id' => $company->id]);

            User::create([
                'company_id' => $company->id,
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => $data['admin_password'],
                'role' => 'admin',
                'status' => 'active',
            ]);

            return $company;
        });

        $this->ensureLockDirectory();
        file_put_contents($this->lockPath(), json_encode([
            'installed_at' => now()->toIso8601String(),
            'version' => config('trackride.version'),
        ]));

        $this->audit->log('installer.completed', $company, null, $company->id);

        return $company;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{host: string, port: int, database: string, username: string, password: string}
     */
    protected function databaseConfigFrom(array $data): array
    {
        $current = config('database.connections.mysql');

        return [
            'host' => (string) ($data['db_host'] ?? $current['host'] ?? '127.0.0.1'),
            'port' => (int) ($data['db_port'] ?? $current['port'] ?? 3306),
            'database' => (string) ($data['db_database'] ?? $current['database'] ?? ''),
            'username' => (string) ($data['db_username'] ?? $current['username'] ?? ''),
            'password' => (string) ($data['db_password'] ?? $current['password'] ?? ''),
        ];
    }

    /**
     * @param  array{host: string, port: int, database: string, username: string, password: string}  $db
     */
    protected function testDatabaseConnection(array $db): void
    {
        try {
            new PDO(
                "mysql:host={$db['host']};port={$db['port']};dbname={$db['database']};charset=utf8mb4",
                $db['username'],
                $db['password'],
                [PDO::ATTR_TIMEOUT => 5]
            );
        } catch (\PDOException) {
            throw new RuntimeException('Database connection failed. Check host, port, database name and credentials — nothing was written.');
        }
    }

    /**
     * @param  array{host: string, port: int, database: string, username: string, password: string}  $db
     */
    protected function writeDatabaseEnv(array $db): void
    {
        $path = base_path('.env');
        $content = file_exists($path) ? (string) file_get_contents($path) : (string) file_get_contents(base_path('.env.example'));

        $values = [
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $db['host'],
            'DB_PORT' => (string) $db['port'],
            'DB_DATABASE' => $db['database'],
            'DB_USERNAME' => $db['username'],
            'DB_PASSWORD' => $db['password'],
        ];

        foreach ($values as $key => $value) {
            $line = $key.'='.$this->envValue($value);
            if (preg_match('/^'.preg_quote($key, '/').'=.*$/m', $content)) {
                $content = preg_replace('/^'.preg_quote($key, '/').'=.*$/m', $line, $content) ?? $content;
            } else {
                $content = rtrim($content)."\n{$line}\n";
            }
        }

        file_put_contents($path, $content);

        if (! preg_match('/^APP_KEY=\S+$/m', $content)) {
            Artisan::call('key:generate', ['--force' => true]);
        }
    }

    protected function envValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/[\s#\'"\\\\$]/', $value)) {
            return '"'.addcslashes($value, '"\\$').'"';
        }

        return $value;
    }

    /**
     * @param  array{host: string, port: int, database: string, username: string, password: string}  $db
     */
    protected function reconnectIfNeeded(array $db): void
    {
        $current = config('database.connections.mysql');

        $differs = ($current['host'] ?? null) !== $db['host']
            || (int) ($current['port'] ?? 0) !== $db['port']
            || ($current['database'] ?? null) !== $db['database']
            || ($current['username'] ?? null) !== $db['username'];

        if (! $differs) {
            return;
        }

        Config::set('database.connections.mysql.host', $db['host']);
        Config::set('database.connections.mysql.port', $db['port']);
        Config::set('database.connections.mysql.database', $db['database']);
        Config::set('database.connections.mysql.username', $db['username']);
        Config::set('database.connections.mysql.password', $db['password']);
        DB::purge('mysql');
    }

    protected function ensureLockDirectory(): void
    {
        $directory = dirname($this->lockPath());
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
    }

    /**
     * @return array{ok: bool, detail: string}
     */
    protected function databaseCheck(): array
    {
        try {
            DB::connection()->getPdo();

            return ['ok' => true, 'detail' => __('ui.installer.database_ok')];
        } catch (\Throwable $e) {
            return ['ok' => false, 'detail' => __('ui.installer.database_failed', ['message' => $e->getMessage()])];
        }
    }
}
