<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['trackride.edition' => 'cloud']);
        $this->company = $this->makeCompany();
    }

    private $company;

    public function test_platform_admin_sees_company_metadata_and_can_suspend(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertSee($this->company->name);

        $this->actingAs($platform)
            ->post(route('platform.companies.suspend', $this->company))
            ->assertRedirect();

        $this->assertSame('suspended', $this->company->fresh()->status);
        $this->assertDatabaseHas('audit_events', [
            'company_id' => $this->company->id,
            'actor_type' => 'user',
            'actor_id' => $platform->id,
            'action' => 'platform.company.suspended',
        ]);
    }

    public function test_tenant_user_is_forbidden_from_platform(): void
    {
        $admin = $this->makeUser($this->company, 'admin');
        app(TenantContext::class)->setTenant($this->company->id);

        $this->actingAs($admin)->get(route('platform.dashboard'))->assertForbidden();
    }

    public function test_platform_admin_is_redirected_away_from_tenant_ui(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)->get(route('dashboard'))->assertRedirect(route('platform.dashboard'));
    }

    public function test_platform_routes_404_in_self_hosted_edition(): void
    {
        config(['trackride.edition' => 'self-hosted']);
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)->get(route('platform.dashboard'))->assertNotFound();
    }

    public function test_suspended_company_blocks_tenant_session(): void
    {
        $admin = $this->makeUser($this->company, 'admin');
        $this->company->update(['status' => 'suspended']);
        app(TenantContext::class)->setTenant($this->company->id);

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_database_check_constraint_on_role_and_company(): void
    {
        $this->expectException(QueryException::class);
        DB::table('users')->insert([
            'company_id' => $this->company->id,
            'name' => 'Bad Platform',
            'email' => 'bad-platform@example.com',
            'password' => 'x',
            'role' => 'platform_admin',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_tenant_role_without_company_is_rejected_by_check_constraint(): void
    {
        $this->expectException(QueryException::class);
        DB::table('users')->insert([
            'company_id' => null,
            'name' => 'Bad Dispatcher',
            'email' => 'bad-dispatcher@example.com',
            'password' => 'x',
            'role' => 'dispatcher',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
