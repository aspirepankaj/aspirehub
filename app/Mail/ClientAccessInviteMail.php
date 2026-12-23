<?php

namespace App\Mail;

use App\Modules\CRM\Clients\Models\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClientAccessInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public Client $client;
    public string $recipientName;
    public string $recipientEmail;
    public ?string $sharedPassword;
    public string $loginUrl;
    public ?string $resetUrl;
    public int $validDays;
    public string $mode;

    public function __construct(
        Client $client,
        string $recipientName,
        string $recipientEmail,
        ?string $sharedPassword,
        string $loginUrl,
        ?string $resetUrl,
        int $validDays = 3,
        string $mode = 'reset_link'
    ) {
        $this->client = $client;
        $this->recipientName = $recipientName;
        $this->recipientEmail = $recipientEmail;
        $this->sharedPassword = $sharedPassword;
        $this->loginUrl = $loginUrl;
        $this->resetUrl = $resetUrl;
        $this->validDays = $validDays;
        $this->mode = $mode;
    }

    public function envelope(): Envelope
    {
        $key = $this->mode === 'share_password'
            ? 'client_access_share_password'
            : 'client_access_reset_link';

        $tpl = \App\Models\EmailTemplate::resolve($key);
        $vars = [
            'recipient_name' => $this->recipientName,
            'company_name' => $this->client->company_name ?? '',
            'recipient_email' => $this->recipientEmail,
            'shared_password' => $this->sharedPassword ?? '',
            'login_url' => $this->loginUrl,
            'reset_url' => $this->resetUrl ?? '',
            'valid_days' => (string) $this->validDays,
            'button_text' => (string) ($tpl['button_text'] ?? ($this->mode === 'share_password' ? 'Sign In to Portal →' : 'Reset My Password →')),
        ];

        $subject = \App\Models\EmailTemplate::interpolate($tpl['subject'] ?? '', $vars);

        return new Envelope(
            subject: $subject !== '' ? $subject : ($this->mode === 'share_password'
                ? 'AspireHub Client Portal Login Credentials'
                : 'Reset AspireHub Client Portal Password'),
        );
    }

    public function content(): Content
    {
        $key = $this->mode === 'share_password'
            ? 'client_access_share_password'
            : 'client_access_reset_link';

        $tpl = \App\Models\EmailTemplate::resolve($key);
        $vars = [
            'recipient_name' => $this->recipientName,
            'company_name' => $this->client->company_name ?? '',
            'recipient_email' => $this->recipientEmail,
            'shared_password' => $this->sharedPassword ?? '',
            'login_url' => $this->loginUrl,
            'reset_url' => $this->resetUrl ?? '',
            'valid_days' => (string) $this->validDays,
            'button_text' => (string) ($tpl['button_text'] ?? ($this->mode === 'share_password' ? 'Sign In to Portal →' : 'Reset My Password →')),
        ];

        return new Content(
            view: 'emails.client-access-invite',
            with: [
                'tplHeading' => \App\Models\EmailTemplate::interpolate($tpl['heading'] ?? '', $vars),
                'tplSubheading' => \App\Models\EmailTemplate::interpolate($tpl['subheading'] ?? '', $vars),
                'tplBodyHtml' => \App\Models\EmailTemplate::formatBodyHtml($tpl['body'] ?? '', $vars),
                'tplButtonText' => \App\Models\EmailTemplate::interpolate($tpl['button_text'] ?? '', $vars),
            ],
        );
    }
}
