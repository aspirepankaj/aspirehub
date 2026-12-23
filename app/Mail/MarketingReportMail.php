<?php

namespace App\Mail;

use App\Modules\CRM\Clients\Models\Client;
use App\Modules\CRM\Websites\Models\Website;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MarketingReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public Client $client;
    public Website $website;
    public array $reportData;
    public string $mailSubject;
    public ?string $personalMessage;
    public string $pdfContent;
    public string $pdfFilename;

    public function __construct(
        Client $client,
        Website $website,
        array $reportData,
        string $subject,
        ?string $personalMessage,
        string $pdfContent,
        string $pdfFilename
    ) {
        $this->client = $client;
        $this->website = $website;
        $this->reportData = $reportData;
        $this->mailSubject = $subject;
        $this->personalMessage = $personalMessage;
        $this->pdfContent = $pdfContent;
        $this->pdfFilename = $pdfFilename;
    }

    public function envelope(): Envelope
    {
        $tpl = \App\Models\EmailTemplate::resolve('marketing_report');
        $vars = $this->templateVars();
        $tplSubject = \App\Models\EmailTemplate::interpolate($tpl['subject'] ?? '', $vars);

        return new Envelope(
            subject: $this->mailSubject !== '' ? $this->mailSubject : ($tplSubject !== '' ? $tplSubject : 'Monthly Marketing & SEO Report'),
        );
    }

    public function content(): Content
    {
        $tpl = \App\Models\EmailTemplate::resolve('marketing_report');
        $vars = $this->templateVars();

        return new Content(
            view: 'emails.marketing-report',
            with: [
                'client' => $this->client,
                'website' => $this->website,
                'reportData' => $this->reportData,
                'personalMessage' => $this->personalMessage,
                'tplHeading' => \App\Models\EmailTemplate::interpolate($tpl['heading'] ?? '', $vars),
                'tplSubheading' => \App\Models\EmailTemplate::interpolate($tpl['subheading'] ?? '', $vars),
                'tplBodyHtml' => \App\Models\EmailTemplate::formatBodyHtml($tpl['body'] ?? '', $vars),
            ],
        );
    }

    private function templateVars(): array
    {
        return [
            'client_name' => $this->client->user->name ?? 'Valued Client',
            'website_name' => $this->website->site_name ?? 'Website',
            'date_range' => (string) ($this->reportData['formattedDateRange'] ?? ''),
            'personal_message' => (string) ($this->personalMessage ?? ''),
        ];
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdfContent, $this->pdfFilename)
                ->withMime('application/pdf'),
        ];
    }
}
