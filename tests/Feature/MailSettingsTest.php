<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Services\CompanyMailService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = $this->makeCompany();
        $this->admin = $this->makeUser($this->company, 'admin');
        $this->dispatcher = $this->makeUser($this->company, 'dispatcher');
    }

    private $company;

    private $admin;

    private $dispatcher;

    public function test_mail_password_is_encrypted_at_rest(): void
    {
        $this->company->settings->update(['mail_password' => 'super-secret-password']);

        $raw = DB::table('company_settings')->where('company_id', $this->company->id)->value('mail_password');
        $this->assertNotSame('super-secret-password', $raw);
        $this->assertStringNotContainsString('super-secret-password', (string) $raw);
        $this->assertSame('super-secret-password', $this->company->settings->fresh()->mail_password);
    }

    public function test_settings_update_by_dispatcher_is_forbidden(): void
    {
        TenantContext::class;
        app(TenantContext::class)->setTenant($this->company->id);

        $this->actingAs($this->dispatcher)
            ->put(route('settings.update'), ['contact_phone' => '123'])
            ->assertForbidden();
    }

    public function test_blank_mail_password_keeps_existing_credential(): void
    {
        $this->company->settings->update(['mail_password' => 'keep-me-secret']);
        app(TenantContext::class)->setTenant($this->company->id);

        $this->actingAs($this->admin)
            ->put(route('settings.update'), [
                'contact_phone' => '999',
                'mail_password' => '',
            ])
            ->assertRedirect(route('settings.index'));

        $this->assertSame('keep-me-secret', $this->company->settings->fresh()->mail_password);
        $this->assertSame('999', $this->company->settings->fresh()->contact_phone);
    }

    public function test_company_mail_service_applies_db_config_at_runtime(): void
    {
        $this->company->settings->update([
            'mail_enabled' => true,
            'mail_host' => 'smtp.example.com',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'sender@example.com',
            'mail_password' => 'smtp-secret',
            'mail_from_address' => 'sender@example.com',
            'mail_from_name' => 'TrackRide Demo',
        ]);

        app(CompanyMailService::class)->applyForCompany($this->company->fresh());

        $this->assertSame('smtp', Config::get('mail.default'));
        $this->assertSame('smtp.example.com', Config::get('mail.mailers.smtp.host'));
        $this->assertSame('sender@example.com', Config::get('mail.mailers.smtp.username'));
        $this->assertSame('smtp-secret', Config::get('mail.mailers.smtp.password'));
        $this->assertSame('sender@example.com', Config::get('mail.global_from.address'));
    }

    public function test_audit_metadata_never_contains_mail_password(): void
    {
        app(TenantContext::class)->setTenant($this->company->id);

        $this->actingAs($this->admin)
            ->put(route('settings.update'), ['mail_password' => 'do-not-leak-me'])
            ->assertRedirect(route('settings.index'));

        $event = AuditEvent::query()->where('action', 'settings.updated')->latest('id')->first();
        $this->assertNotNull($event);
        $this->assertStringNotContainsString('do-not-leak-me', json_encode($event->metadata));
    }

    public function test_private_range_mail_host_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        app(CompanyMailService::class)->assertHostAllowed('169.254.169.254');
    }
}
