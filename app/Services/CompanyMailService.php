<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class CompanyMailService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function assertHostAllowed(string $host): void
    {
        $host = trim($host);

        if ($host === '') {
            throw ValidationException::withMessages(['mail_host' => 'Mail host is required.']);
        }

        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $resolved = gethostbynamel($host);
            $ips = is_array($resolved) ? $resolved : [];
        }

        foreach ($ips as $ip) {
            $isPrivateOrReserved = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
            if ($isPrivateOrReserved) {
                throw ValidationException::withMessages([
                    'mail_host' => 'Mail host resolves to a private or reserved IP address and is not allowed.',
                ]);
            }
        }
    }

    public function applyForCompany(?Company $company): void
    {
        if ($company === null) {
            return;
        }

        $settings = $company->settings;
        if ($settings === null || ! $settings->hasMailConfig()) {
            return;
        }

        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp.host', $settings->mail_host);
        Config::set('mail.mailers.smtp.port', (int) $settings->mail_port);
        Config::set('mail.mailers.smtp.username', $settings->mail_username);
        Config::set('mail.mailers.smtp.password', $settings->mail_password);
        Config::set('mail.mailers.smtp.encryption', $settings->mail_encryption === 'none' ? null : $settings->mail_encryption);
        Config::set('mail.global_from.address', $settings->mail_from_address);
        Config::set('mail.global_from.name', $settings->mail_from_name ?: $company->name);
    }

    public function applyForUser(?User $user): void
    {
        if ($user?->company !== null) {
            $this->applyForCompany($user->company);
        }
    }

    public function sendTestEmail(Company $company, string $recipient): void
    {
        $this->assertHostAllowed((string) $company->settings?->mail_host);
        $this->applyForCompany($company);

        Mail::raw('TrackRide test email — SMTP configuration works.', function ($message) use ($recipient, $company) {
            $message->to($recipient)
                ->subject('TrackRide SMTP test from '.$company->name);
        });

        $this->audit->log('mail.test_sent', $company, ['recipient' => $recipient], $company->id);
    }
}
