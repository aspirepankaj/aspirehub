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
        $tpl = \App\Models\EmailTemplate::resolve('service_disconnect_alert');
        $vars = $this->templateVars();
        $subject = \App\Models\EmailTemplate::interpolate($tpl['subject'] ?? '', $vars);

        return new Envelope(
            subject: $subject !== '' ? $subject : "Alert: {$this->serviceName} Disconnected — {$this->clientName}",
        );
    }

    public function content(): Content
    {
        $tpl = \App\Models\EmailTemplate::resolve('service_disconnect_alert');
        $vars = $this->templateVars((string) ($tpl['button_text'] ?? 'Review Client Integrations →'));

        return new Content(
            view: 'emails.service-disconnect-alert',
            with: [
                'tplHeading' => \App\Models\EmailTemplate::interpolate($tpl['heading'] ?? '', $vars),
                'tplSubheading' => \App\Models\EmailTemplate::interpolate($tpl['subheading'] ?? '', $vars),
                'tplBodyHtml' => \App\Models\EmailTemplate::formatBodyHtml($tpl['body'] ?? '', $vars),
                'tplButtonText' => \App\Models\EmailTemplate::interpolate($tpl['button_text'] ?? '', $vars),
            ],
        );
    }

    private function templateVars(string $buttonText = 'Review Client Integrations →'): array
    {
        return [
            'client_name' => $this->clientName,
            'website_name' => $this->websiteName,
            'service_name' => $this->serviceName,
            'detected_at' => $this->detectedAt,
            'reason' => $this->reason,
            'client_url' => $this->clientUrl,
            'button_text' => $buttonText,
        ];
    }

    public function attachments(): array
    {
        return [];
    }
}
