<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ServiceDisconnectAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $clientName;
    public string $websiteName;
    public string $serviceName;
    public string $integrationType;
    public string $reason;
    public string $clientUrl;
    public string $detectedAt;

    public function __construct(
        string $clientName,
        string $websiteName,
        string $serviceName,
        string $integrationType,
        string $reason,
        string $clientUrl,
        string $detectedAt
    ) {
        $this->clientName = $clientName;
        $this->websiteName = $websiteName;
        $this->serviceName = $serviceName;
        $this->integrationType = $integrationType;
        $this->reason = $reason;
        $this->clientUrl = $clientUrl;
        $this->detectedAt = $detectedAt;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Alert: {$this->serviceName} Disconnected — {$this->clientName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.service-disconnect-alert',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
