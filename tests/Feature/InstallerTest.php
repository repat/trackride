<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Services\InstallerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    use RefreshDatabase;

    private ?string $envBackup = null;

    protected function setUp(): void
    {
        parent::setUp();
        $envPath = base_path('.env');
        $this->envBackup = file_exists($envPath) ? (string) file_get_contents($envPath) : null;
    }

    protected function tearDown(): void
    {
        $lock = app(InstallerService::class)->lockPath();
        if (file_exists($lock)) {
            unlink($lock);
        }
        if ($this->envBackup !== null) {
            file_put_contents(base_path('.env'), $this->envBackup);
        }
        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function dbPayload(array $overrides = []): array
    {
        $connection = config('database.connections.mysql');

        return array_merge([
            'db_host' => $connection['host'],
            'db_port' => $connection['port'],
            'db_database' => $connection['database'],
            'db_username' => $connection['username'],
            'db_password' => $connection['password'],
        ], $overrides);
    }

    public function test_installer_visible_before_install_and_gone_after(): void
    {
        $this->get(route('install.index'))->assertOk()->assertSee('Install TrackRide');

        Company::factory()->create();

        $this->get(route('install.index'))->assertNotFound();
    }

    public function test_install_creates_company_admin_and_lock_file(): void
    {
        $this->post(route('install.store'), $this->dbPayload([
            'company_name' => 'Test GmbH',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
            'admin_name' => 'Owner',
            'admin_email' => 'owner@example.com',
            'admin_password' => 'secret-password',
            'admin_password_confirmation' => 'secret-password',
        ]))->assertRedirect(route('login'));

        $this->assertDatabaseHas('companies', ['name' => 'Test GmbH']);
        $this->assertDatabaseHas('users', ['email' => 'owner@example.com', 'role' => 'admin']);
        $this->assertFileExists(app(InstallerService::class)->lockPath());
    }

    public function test_bad_database_credentials_write_nothing(): void
    {
        $envBefore = file_get_contents(base_path('.env'));

        $this->post(route('install.store'), $this->dbPayload([
            'db_password' => 'definitely-wrong-password',
            'company_name' => 'Should Not Exist GmbH',
            'admin_name' => 'Owner',
            'admin_email' => 'owner2@example.com',
            'admin_password' => 'secret-password',
            'admin_password_confirmation' => 'secret-password',
        ]))
            ->assertSessionHasErrors('db');

        $this->assertSame(0, Company::query()->count());
        $this->assertSame($envBefore, file_get_contents(base_path('.env')));
    }
}
