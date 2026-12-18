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
    public string $sharedPassword;
    public string $loginUrl;
    public string $resetUrl;
    public int $validDays;

    public function __construct(
        Client $client,
        string $recipientName,
        string $recipientEmail,
        string $sharedPassword,
        string $loginUrl,
        string $resetUrl,
        int $validDays = 3
    ) {
        $this->client = $client;
        $this->recipientName = $recipientName;
        $this->recipientEmail = $recipientEmail;
        $this->sharedPassword = $sharedPassword;
        $this->loginUrl = $loginUrl;
        $this->resetUrl = $resetUrl;
        $this->validDays = $validDays;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your AspireHub Client Portal Access & Password Reset Link',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.client-access-invite',
        );
    }
}
