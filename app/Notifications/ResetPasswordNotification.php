<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;

class ResetPasswordNotification extends BaseResetPassword
{
    /**
     * Build the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        $url = $this->resetUrl($notifiable);
        $expireMins = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);
        $expiryText = $expireMins >= 1440
            ? ((int) round($expireMins / 1440) . ' days (' . (int) round($expireMins / 60) . ' hours)')
            : ($expireMins . ' minutes');

        $tpl = \App\Models\EmailTemplate::resolve('forgot_password');
        $vars = [
            'user_name' => $notifiable->name ?? 'there',
            'user_email' => $notifiable->email ?? '',
            'reset_url' => $url,
            'expiry_text' => $expiryText,
            'button_text' => (string) ($tpl['button_text'] ?? 'Reset My Password →'),
        ];

        $subject = \App\Models\EmailTemplate::interpolate($tpl['subject'] ?? '', $vars)
            ?: Lang::get('Reset AspireHub Client Portal Password');

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.reset-password', [
                'url'          => $url,
                'count'        => $expireMins,
                'notifiable'   => $notifiable,
                'tplHeading'   => \App\Models\EmailTemplate::interpolate($tpl['heading'] ?? '', $vars),
                'tplSubheading'=> \App\Models\EmailTemplate::interpolate($tpl['subheading'] ?? '', $vars),
                'tplBodyHtml'  => \App\Models\EmailTemplate::formatBodyHtml($tpl['body'] ?? '', $vars),
                'tplButtonText'=> \App\Models\EmailTemplate::interpolate($tpl['button_text'] ?? '', $vars),
            ]);
    }
}
