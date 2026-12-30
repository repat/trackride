<?php

namespace Tests\Feature;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private $company;

    private $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = $this->makeCompany();
        $this->user = $this->makeUser($this->company, 'dispatcher');
    }

    public function test_reset_link_flow_ends_with_new_password_login(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => $this->user->email])
            ->assertRedirect()
            ->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($this->user, ResetPasswordNotification::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });
        $this->assertNotEmpty($token);

        $this->get(route('password.reset', ['token' => $token, 'email' => $this->user->email]))
            ->assertOk();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $this->user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Auth::attempt(['email' => $this->user->email, 'password' => 'brand-new-password']));
    }

    public function test_unknown_email_gets_same_generic_response_and_no_mail(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'ghost@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account exists for that e-mail address, a password reset link has been sent.');

        Notification::assertNothingSent();
    }

    public function test_suspended_user_cannot_complete_reset(): void
    {
        Notification::fake();
        $this->user->update(['status' => 'suspended']);

        // request step sends nothing for suspended accounts
        $this->post(route('password.email'), ['email' => $this->user->email])
            ->assertSessionHas('status');
        Notification::assertNothingSent();

        // and a manually crafted reset attempt is rejected too
        $this->post(route('password.update'), [
            'token' => 'some-token-value',
            'email' => $this->user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_reset_notification_applies_company_mail_config(): void
    {
        $this->company->settings->update([
            'mail_enabled' => true,
            'mail_host' => 'smtp.company.example',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'sender@company.example',
            'mail_password' => 'smtp-secret',
            'mail_from_address' => 'sender@company.example',
            'mail_from_name' => 'Company Mail',
        ]);

        Config::set('mail.default', 'array');

        // toMail() must apply company config before the channel sends
        (new ResetPasswordNotification('test-token'))->toMail($this->user);

        $this->assertSame('smtp.company.example', Config::get('mail.mailers.smtp.host'));
        $this->assertSame('sender@company.example', Config::get('mail.global_from.address'));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->post(route('password.update'), [
            'token' => 'wrong-token',
            'email' => $this->user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_forgot_and_reset_pages_render(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSee('Forgot password');
        $this->get(route('password.reset', ['token' => 'abc', 'email' => $this->user->email]))
            ->assertOk()->assertSee('Reset password');
        $this->get(route('login'))->assertSee('Forgot your password?');
    }
}
