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
        $subject = $this->mode === 'share_password'
            ? 'AspireHub Client Portal Login Credentials'
            : 'Reset AspireHub Client Portal Password';

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.client-access-invite',
        );
    }
}
