<?php

namespace Tests\Feature;

use App\Enums\StopStatus;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_enum_labels_follow_the_current_locale(): void
    {
        app()->setLocale('en');
        $this->assertSame('En Route', StopStatus::EN_ROUTE->label());

        app()->setLocale('de');
        $this->assertSame('Unterwegs', StopStatus::EN_ROUTE->label());
    }

    public function test_locale_dropdown_persists_to_session_and_user(): void
    {
        $company = $this->makeCompany();
        $admin = $this->makeUser($company, 'admin');
        app(TenantContext::class)->setTenant($company->id);

        $this->actingAs($admin)
            ->post(route('locale.update'), ['locale' => 'de'])
            ->assertRedirect();

        $this->assertSame('de', session('locale'));
        $this->assertSame('de', $admin->fresh()->locale);
    }

    public function test_dashboard_renders_german_after_locale_switch(): void
    {
        $company = $this->makeCompany();
        $admin = $this->makeUser($company, 'admin');
        app(TenantContext::class)->setTenant($company->id);

        $this->actingAs($admin)
            ->post(route('locale.update'), ['locale' => 'de'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Routen heute')
            ->assertSee('Fahrer');
    }

    public function test_english_dashboard_renders_after_switching_back(): void
    {
        $company = $this->makeCompany();
        $admin = $this->makeUser($company, 'admin');
        app(TenantContext::class)->setTenant($company->id);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('routes today');
    }

    public function test_german_validation_message_and_attribute(): void
    {
        app()->setLocale('de');

        $validator = Validator::make([], ['email' => 'required|email']);
        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('E-Mail', $validator->errors()->first('email'));
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $company = $this->makeCompany();
        $admin = $this->makeUser($company, 'admin');
        app(TenantContext::class)->setTenant($company->id);

        $this->actingAs($admin)
            ->post(route('locale.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }
}
