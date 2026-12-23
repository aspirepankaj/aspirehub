<?php

namespace App\Mail;

use App\Modules\CRM\Maintenance\Models\MaintenanceReport;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;

class MaintenanceReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public MaintenanceReport $report;

    public function __construct(MaintenanceReport $report)
    {
        $this->report = $report;
    }

    public function envelope(): Envelope
    {
        $tpl = \App\Models\EmailTemplate::resolve('maintenance_report');
        $vars = $this->templateVars();
        $subject = \App\Models\EmailTemplate::interpolate($tpl['subject'] ?? '', $vars);

        return new Envelope(
            subject: $subject !== '' ? $subject : ('Website Maintenance Report - ' . $this->report->maintenance_month . ' - ' . ($this->report->website?->site_name ?? 'Website')),
        );
    }

    public function content(): Content
    {
        $tpl = \App\Models\EmailTemplate::resolve('maintenance_report');
        $vars = $this->templateVars((string) ($tpl['button_text'] ?? 'Visit Your Website →'));

        $health = (int) ($this->report->health_score ?? 0);
        $desktop = (int) ($this->report->performance_desktop ?? 0);
        $mobile = (int) ($this->report->performance_mobile ?? 0);

        $scoresGridHtml = '<div style="font-size: 11px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: #64748b; margin-bottom: 10px;">Performance Scores</div>'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border: 1px solid #dce6ec; border-radius: 14px; background: #ffffff; margin-bottom: 22px;">'
            . '<tr>'
            . '<td style="width: 33.33%; text-align: center; padding: 20px 10px; border-right: 1px solid #e2e8f0;"><div style="font-size: 32px; font-weight: 900; color: #135266; line-height: 1;">' . $health . '<span style="font-size: 16px;">%</span></div><div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-top: 6px;">Health</div></td>'
            . '<td style="width: 33.33%; text-align: center; padding: 20px 10px; border-right: 1px solid #e2e8f0;"><div style="font-size: 32px; font-weight: 900; color: #0f766e; line-height: 1;">' . $desktop . '</div><div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-top: 6px;">Desktop Speed</div></td>'
            . '<td style="width: 33.33%; text-align: center; padding: 20px 10px;"><div style="font-size: 32px; font-weight: 900; color: #196880; line-height: 1;">' . $mobile . '</div><div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-top: 6px;">Mobile Speed</div></td>'
            . '</tr></table>';

        $summaryBoxHtml = '';
        if (!empty($this->report->client_summary)) {
            $summaryBoxHtml = '<div style="background: #f0f7f9; border: 1px solid #cce5ec; border-left: 4px solid #135266; border-radius: 0 10px 10px 0; padding: 16px 18px; margin-bottom: 22px;">'
                . '<div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: #135266; margin-bottom: 6px;">Summary of Updates</div>'
                . '<p style="font-size: 13.5px; color: #334155; line-height: 1.6; margin: 0;">' . e($this->report->client_summary) . '</p>'
                . '</div>';
        }

        return new Content(
            view: 'emails.maintenance-report',
            with: [
                'tplHeading' => \App\Models\EmailTemplate::interpolate($tpl['heading'] ?? '', $vars),
                'tplSubheading' => \App\Models\EmailTemplate::interpolate($tpl['subheading'] ?? '', $vars),
                'tplBodyHtml' => \App\Models\EmailTemplate::formatBodyHtml($tpl['body'] ?? '', $vars, [
                    'scores_grid_html' => $scoresGridHtml,
                    'summary_box_html' => $summaryBoxHtml,
                ]),
                'tplButtonText' => \App\Models\EmailTemplate::interpolate($tpl['button_text'] ?? '', $vars),
            ],
        );
    }

    private function templateVars(string $buttonText = 'Visit Your Website →'): array
    {
        return [
            'client_name' => $this->report->client->user->name ?? 'Client',
            'website_name' => $this->report->website?->site_name ?? 'Website',
            'website_url' => $this->report->website?->url ?? '',
            'maintenance_month' => (string) $this->report->maintenance_month,
            'health_score' => (string) ($this->report->health_score ?? ''),
            'desktop_score' => (string) ($this->report->performance_desktop ?? ''),
            'mobile_score' => (string) ($this->report->performance_mobile ?? ''),
            'button_text' => $buttonText,
        ];
    }

    public function attachments(): array
    {
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('modules.crm.maintenance.pdf-maintenance-report', ['report' => $this->report]);
        
        return [
            Attachment::fromData(fn () => $pdf->output(), "Maintenance-Report-{$this->report->id}-" . str_replace(' ', '-', $this->report->maintenance_month) . ".pdf")
                ->withMime('application/pdf'),
        ];
    }
}
