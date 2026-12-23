<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CriticalMaintenanceReportAlert extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $report;

    /**
     * Create a new message instance.
     */
    public function __construct(\App\Modules\CRM\Maintenance\Models\MaintenanceReport $report)
    {
        $this->report = $report;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $tpl = \App\Models\EmailTemplate::resolve('critical_maintenance_alert');
        $vars = $this->templateVars();
        $subject = \App\Models\EmailTemplate::interpolate($tpl['subject'] ?? '', $vars);

        return new Envelope(
            subject: $subject !== '' ? $subject : ('CRITICAL ALERT: Maintenance Report for ' . ($this->report->website->url ?? 'Website')),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $tpl = \App\Models\EmailTemplate::resolve('critical_maintenance_alert');
        $vars = $this->templateVars((string) ($tpl['button_text'] ?? 'View Full Report'));

        return new Content(
            view: 'emails.maintenance.critical-alert',
            with: [
                'tplHeading' => \App\Models\EmailTemplate::interpolate($tpl['heading'] ?? '', $vars),
                'tplSubheading' => \App\Models\EmailTemplate::interpolate($tpl['subheading'] ?? '', $vars),
                'tplBodyHtml' => \App\Models\EmailTemplate::formatBodyHtml($tpl['body'] ?? '', $vars),
                'tplButtonText' => \App\Models\EmailTemplate::interpolate($tpl['button_text'] ?? '', $vars),
            ],
        );
    }

    private function templateVars(string $buttonText = 'View Full Report'): array
    {
        return [
            'website_name' => $this->report->website->site_name ?? 'Website',
            'website_url' => $this->report->website->url ?? 'Website',
            'client_name' => $this->report->client->user->name ?? 'N/A',
            'developer_name' => $this->report->developer->name ?? 'N/A',
            'maintenance_month' => (string) ($this->report->maintenance_month ?? ''),
            'critical_reason' => (string) ($this->report->critical_reason ?? ''),
            'report_url' => route('admin.maintenance.edit', $this->report->id),
            'button_text' => $buttonText,
        ];
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
