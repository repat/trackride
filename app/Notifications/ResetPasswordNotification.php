<?php

namespace App\Notifications;

use App\Models\User;
use App\Services\CompanyMailService;
use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends BaseResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        // Send through the company's own SMTP settings (if configured) so the
        // reset mail comes from the company mailbox, like all other mail.
        if ($notifiable instanceof User) {
            app(CompanyMailService::class)->applyForUser($notifiable);
        }

        return parent::toMail($notifiable);
    }
}
