<?php

namespace App\Livewire;

use App\Models\EmailTemplate;
use App\Modules\Core\Activity\Models\EmailLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Component;

class ManageEmailTemplates extends Component
{
    public string $selectedKey = 'client_access_reset_link';
    public string $name = '';
    public string $description = '';
    public string $subject = '';
    public string $heading = '';
    public string $subheading = '';
    public string $body = '';
    public string $buttonText = '';
    public array $placeholders = [];

    public bool $saved = false;
    public bool $resetDone = false;

    public function mount(): void
    {
        $first = EmailTemplate::query()->orderBy('id')->first();
        if ($first) {
            $this->loadTemplate($first->key);
        } else {
            $this->loadTemplate($this->selectedKey);
        }
    }

    public function saveTemplateData(string $key, string $subject, string $heading, ?string $subheading, string $body, ?string $buttonText): array
    {
        $this->selectedKey = $key;
        $this->subject = $subject;
        $this->heading = $heading;
        $this->subheading = (string) ($subheading ?? '');
        $this->body = $body;
        $this->buttonText = (string) ($buttonText ?? '');

        $validated = $this->validate([
            'subject' => ['required', 'string', 'max:255'],
            'heading' => ['required', 'string', 'max:255'],
            'subheading' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'buttonText' => ['nullable', 'string', 'max:120'],
        ]);

        $defaults = EmailTemplate::defaultTemplates();
        $default = $defaults[$key] ?? null;
        $existing = EmailTemplate::query()->where('key', $key)->first();

        $record = EmailTemplate::query()->updateOrCreate(
            ['key' => $key],
            [
                'name' => $existing?->name ?? ($default['name'] ?? $key),
                'description' => $existing?->description ?? ($default['description'] ?? ''),
                'subject' => trim($validated['subject']),
                'heading' => trim($validated['heading']),
                'subheading' => trim((string) ($validated['subheading'] ?? '')) ?: null,
                'body' => trim($validated['body']),
                'button_text' => trim((string) ($validated['buttonText'] ?? '')) ?: null,
                'placeholders' => $existing?->placeholders ?? ($default['placeholders'] ?? []),
                'is_active' => true,
            ]
        );

        EmailTemplate::clearCache($key);
        $this->saved = true;

        return [
            'ok' => true,
            'template' => [
                'key' => $record->key,
                'name' => $record->name,
                'description' => $record->description ?? '',
                'subject' => $record->subject,
                'heading' => $record->heading,
                'subheading' => $record->subheading ?? '',
                'body' => $record->body,
                'button_text' => $record->button_text ?? '',
                'placeholders' => $record->placeholders ?? [],
            ],
        ];
    }

    public function createTemplateData(string $name, string $key, ?string $description, string $subject, string $heading, ?string $subheading, string $body, ?string $buttonText, ?string $placeholdersCsv = ''): array
    {
        $slugKey = Str::slug(trim($key !== '' ? $key : $name), '_');
        if ($slugKey === '') {
            return ['ok' => false, 'error' => 'Please enter a valid template name or key.'];
        }

        if (EmailTemplate::query()->where('key', $slugKey)->exists()) {
            return ['ok' => false, 'error' => "A template with key '{$slugKey}' already exists."];
        }

        $this->name = trim($name);
        $this->subject = trim($subject);
        $this->heading = trim($heading);
        $this->subheading = trim((string) ($subheading ?? ''));
        $this->body = trim($body);
        $this->buttonText = trim((string) ($buttonText ?? ''));

        $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:255'],
            'heading' => ['required', 'string', 'max:255'],
            'subheading' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'buttonText' => ['nullable', 'string', 'max:120'],
        ]);

        $placeholders = collect(explode(',', (string) $placeholdersCsv))
            ->map(fn($p) => trim(str_replace(['{{', '}}'], '', $p)))
            ->filter()
            ->values()
            ->all();

        if (empty($placeholders)) {
            $placeholders = array_keys($this->getSampleVariables());
        }

        $record = EmailTemplate::query()->create([
            'key' => $slugKey,
            'name' => $this->name,
            'description' => trim((string) ($description ?? '')) ?: 'Custom email template created in Admin Settings.',
            'subject' => $this->subject,
            'heading' => $this->heading,
            'subheading' => $this->subheading ?: null,
            'body' => $this->body,
            'button_text' => $this->buttonText ?: null,
            'placeholders' => $placeholders,
            'is_active' => true,
        ]);

        EmailTemplate::clearCache($slugKey);
        $sampleVars = $this->getSampleVariables();

        return [
            'ok' => true,
            'template' => [
                'key' => $record->key,
                'name' => $record->name,
                'description' => $record->description ?? '',
                'subject' => $record->subject,
                'heading' => $record->heading,
                'subheading' => $record->subheading ?? '',
                'body' => $record->body,
                'button_text' => $record->button_text ?? '',
                'placeholders' => $record->placeholders ?? [],
            ],
            'previewShell' => $this->buildPreviewShell($slugKey, $sampleVars),
        ];
    }

    public function resetTemplateToDefault(string $key): array
    {
        $defaults = EmailTemplate::defaultTemplates();
        $default = $defaults[$key] ?? null;
        if (!$default) {
            return ['ok' => false];
        }

        $record = EmailTemplate::query()->updateOrCreate(
            ['key' => $key],
            [
                'name' => $default['name'],
                'description' => $default['description'],
                'subject' => $default['subject'],
                'heading' => $default['heading'],
                'subheading' => $default['subheading'],
                'body' => $default['body'],
                'button_text' => $default['button_text'],
                'placeholders' => $default['placeholders'],
                'is_active' => true,
            ]
        );

        EmailTemplate::clearCache($key);
        $this->loadTemplate($key);
        $this->resetDone = true;

        return [
            'ok' => true,
            'template' => [
                'key' => $record->key,
                'name' => $record->name,
                'description' => $record->description ?? '',
                'subject' => $record->subject,
                'heading' => $record->heading,
                'subheading' => $record->subheading ?? '',
                'body' => $record->body,
                'button_text' => $record->button_text ?? '',
                'placeholders' => $record->placeholders ?? [],
            ],
        ];
    }

    public function sendTestEmail(string $recipientEmail, string $key, string $subject, string $heading, ?string $subheading, string $body, ?string $buttonText): array
    {
        $recipientEmail = trim($recipientEmail);
        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.'];
        }

        $sampleVars = $this->getSampleVariables();
        $btn = trim((string) ($buttonText ?? '')) ?: ($sampleVars['button_text'] ?? 'Submit');
        $sampleVars['button_text'] = $btn;

        $renderedSubject = EmailTemplate::interpolate($subject, $sampleVars) ?: 'Test Email Preview';
        $renderedHeading = EmailTemplate::interpolate($heading, $sampleVars);
        $renderedSubheading = EmailTemplate::interpolate((string) ($subheading ?? ''), $sampleVars);

        $rawVars = [
            'personal_note_html' => $sampleVars['personal_note_html'] ?? '',
            'stats_grid_html' => $sampleVars['stats_grid_html'] ?? '',
            'scores_grid_html' => $sampleVars['scores_grid_html'] ?? '',
            'activity_chips_html' => $sampleVars['activity_chips_html'] ?? '',
            'summary_box_html' => $sampleVars['summary_box_html'] ?? '',
        ];
        $renderedBodyHtml = EmailTemplate::formatBodyHtml($body, $sampleVars, $rawVars);

        $common = [
            'tplHeading' => $renderedHeading,
            'tplSubheading' => $renderedSubheading,
            'tplBodyHtml' => $renderedBodyHtml,
            'tplButtonText' => $btn,
        ];

        $viewAndData = match ($key) {
            'client_access_reset_link' => ['emails.client-access-invite', array_merge($common, [
                'client' => new \App\Modules\CRM\Clients\Models\Client(['company_name' => $sampleVars['company_name']]),
                'recipientName' => $sampleVars['recipient_name'],
                'recipientEmail' => $sampleVars['recipient_email'],
                'sharedPassword' => null,
                'loginUrl' => $sampleVars['login_url'],
                'resetUrl' => $sampleVars['reset_url'],
                'validDays' => 3,
                'mode' => 'reset_link',
            ])],
            'client_access_share_password' => ['emails.client-access-invite', array_merge($common, [
                'client' => new \App\Modules\CRM\Clients\Models\Client(['company_name' => $sampleVars['company_name']]),
                'recipientName' => $sampleVars['recipient_name'],
                'recipientEmail' => $sampleVars['recipient_email'],
                'sharedPassword' => $sampleVars['shared_password'],
                'loginUrl' => $sampleVars['login_url'],
                'resetUrl' => null,
                'validDays' => 3,
                'mode' => 'share_password',
            ])],
            'forgot_password' => ['emails.reset-password', array_merge($common, [
                'url' => $sampleVars['reset_url'],
                'count' => 4320,
                'notifiable' => (object) ['name' => $sampleVars['user_name'], 'email' => $sampleVars['user_email']],
            ])],
            'marketing_report' => ['emails.marketing-report', array_merge($common, [
                'subject' => $renderedSubject,
                'client' => (object) ['user' => (object) ['name' => $sampleVars['client_name']]],
                'website' => (object) ['site_name' => $sampleVars['website_name']],
                'personalMessage' => $sampleVars['personal_message'],
                'reportData' => [
                    'formattedDateRange' => $sampleVars['date_range'],
                    'isExplicitCompare' => false,
                    'hasGa4' => false,
                    'hasGsc' => false,
                    'hasGbp' => false,
                    'hasGads' => false,
                    'hasYoutube' => false,
                    'hasKeyword' => false,
                ],
            ])],
            'maintenance_report' => ['emails.maintenance-report', array_merge($common, [
                'report' => (object) [
                    'id' => 1,
                    'maintenance_month' => $sampleVars['maintenance_month'],
                    'health_score' => $sampleVars['health_score'],
                    'performance_desktop' => $sampleVars['desktop_score'],
                    'performance_mobile' => $sampleVars['mobile_score'],
                    'backups_count' => 4,
                    'updates_count' => 12,
                    'security_health' => 'Clean',
                    'client_summary' => '',
                    'website' => (object) ['site_name' => $sampleVars['website_name'], 'url' => $sampleVars['website_url']],
                    'client' => (object) ['user' => (object) ['name' => $sampleVars['client_name']]],
                ],
            ])],
            'critical_maintenance_alert' => ['emails.maintenance.critical-alert', array_merge($common, [
                'report' => (object) [
                    'id' => 1,
                    'maintenance_month' => $sampleVars['maintenance_month'],
                    'critical_reason' => $sampleVars['critical_reason'],
                    'website' => (object) ['site_name' => $sampleVars['website_name'], 'url' => $sampleVars['website_url']],
                    'client' => (object) ['user' => (object) ['name' => $sampleVars['client_name']]],
                    'developer' => (object) ['name' => 'Pankaj Verma'],
                ],
            ])],
            'service_disconnect_alert' => ['emails.service-disconnect-alert', array_merge($common, [
                'clientName' => $sampleVars['client_name'],
                'websiteName' => $sampleVars['website_name'],
                'serviceName' => $sampleVars['service_name'],
                'integrationType' => 'ga4',
                'reason' => $sampleVars['reason'],
                'clientUrl' => $sampleVars['client_url'],
                'detectedAt' => $sampleVars['detected_at'],
            ])],
            default => ['emails.custom-template', $common],
        };

        [$viewName, $viewData] = $viewAndData;
        $fullSubject = '[Test] ' . $renderedSubject;

        try {
            $previewBody = view($viewName, $viewData)->render();

            Mail::send($viewName, $viewData, function ($message) use ($recipientEmail, $fullSubject) {
                $message->to($recipientEmail)->subject($fullSubject);
            });

            EmailLog::create([
                'sender_id' => Auth::id(),
                'recipient_email' => $recipientEmail,
                'subject' => $fullSubject,
                'body' => $previewBody,
                'status' => 'sent',
            ]);

            return ['ok' => true, 'message' => "Test email sent to {$recipientEmail}!"];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Failed to send test email: ' . $e->getMessage()];
        }
    }

    public function getSampleVariables(): array
    {
        return [
            'recipient_name' => 'Raj Sharma',
            'user_name' => 'Raj Sharma',
            'client_name' => 'HERA Women\'s Health',
            'company_name' => 'HERA Health',
            'recipient_email' => 'raj@hera-health.com',
            'user_email' => 'raj@hera-health.com',
            'shared_password' => 'Aspire#92xK',
            'login_url' => url('/login'),
            'reset_url' => url('/reset-password/sample-token'),
            'valid_days' => '3',
            'expiry_text' => '3 days (72 hours)',
            'website_name' => 'Myobgyne',
            'website_url' => 'https://myobgyne.com',
            'date_range' => 'Nov 1, 2026 - Nov 30, 2026',
            'personal_message' => 'Great growth in organic traffic this month!',
            'maintenance_month' => 'December 2026',
            'health_score' => '98',
            'desktop_score' => '95',
            'mobile_score' => '88',
            'critical_reason' => 'SSL certificate expires in 2 days.',
            'developer_name' => 'Pankaj Verma',
            'button_text' => 'Submit',
            'personal_note_html' => '<div style="background:#f8fafc;border-left:4px solid #17475a;padding:12px 16px;margin-bottom:20px;font-size:13px;font-style:italic;color:#334155;">"Great growth in organic traffic this month!"</div>',
            'stats_grid_html' => '<div style="padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:20px;font-size:13px;color:#334155;"><strong>Highlights:</strong> GA4 Sessions: <strong>4,820</strong> &bull; Total Users: <strong>3,590</strong> &bull; GSC Clicks: <strong>1,240</strong></div>',
            'scores_grid_html' => '<div style="font-size: 11px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: #64748b; margin-bottom: 10px;">Performance Scores</div><table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border: 1px solid #dce6ec; border-radius: 14px; background: #ffffff; margin-bottom: 22px;"><tr><td style="width: 33.33%; text-align: center; padding: 20px 10px; border-right: 1px solid #e2e8f0;"><div style="font-size: 32px; font-weight: 900; color: #135266; line-height: 1;">98<span style="font-size: 16px;">%</span></div><div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-top: 6px;">Health</div></td><td style="width: 33.33%; text-align: center; padding: 20px 10px; border-right: 1px solid #e2e8f0;"><div style="font-size: 32px; font-weight: 900; color: #0f766e; line-height: 1;">95</div><div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-top: 6px;">Desktop Speed</div></td><td style="width: 33.33%; text-align: center; padding: 20px 10px;"><div style="font-size: 32px; font-weight: 900; color: #196880; line-height: 1;">88</div><div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-top: 6px;">Mobile Speed</div></td></tr></table>',
            'summary_box_html' => '<div style="background: #f0f7f9; border: 1px solid #cce5ec; border-left: 4px solid #135266; border-radius: 0 10px 10px 0; padding: 16px 18px; margin-bottom: 22px;"><div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: #135266; margin-bottom: 6px;">Summary of Updates</div><p style="font-size: 13.5px; color: #334155; line-height: 1.6; margin: 0;">All WordPress core, theme, and plugin updates completed smoothly.</p></div>',
            'report_url' => url('/adminadspnl/maintenance-reports'),
            'service_name' => 'Google Analytics (GA4)',
            'detected_at' => now()->format('d M Y, h:i A'),
            'reason' => 'Google OAuth access lost (Token has been expired or revoked.).',
            'client_url' => url('/adminadspnl/clients/354?tab=integrations'),
        ];
    }

    private function buildPreviewShell(string $key, array $sampleVars): string
    {
        $common = [
            'tplHeading' => '__TPL_HEADING__',
            'tplSubheading' => '__TPL_SUBHEADING__',
            'tplBodyHtml' => '__TPL_BODY_HTML__',
            'tplButtonText' => '__TPL_BUTTON_TEXT__',
        ];

        try {
            return match ($key) {
                'client_access_reset_link' => view('emails.client-access-invite', array_merge($common, [
                    'client' => new \App\Modules\CRM\Clients\Models\Client(['company_name' => $sampleVars['company_name']]),
                    'recipientName' => $sampleVars['recipient_name'],
                    'recipientEmail' => $sampleVars['recipient_email'],
                    'sharedPassword' => null,
                    'loginUrl' => $sampleVars['login_url'],
                    'resetUrl' => $sampleVars['reset_url'],
                    'validDays' => 3,
                    'mode' => 'reset_link',
                ]))->render(),
                'client_access_share_password' => view('emails.client-access-invite', array_merge($common, [
                    'client' => new \App\Modules\CRM\Clients\Models\Client(['company_name' => $sampleVars['company_name']]),
                    'recipientName' => $sampleVars['recipient_name'],
                    'recipientEmail' => $sampleVars['recipient_email'],
                    'sharedPassword' => $sampleVars['shared_password'],
                    'loginUrl' => $sampleVars['login_url'],
                    'resetUrl' => null,
                    'validDays' => 3,
                    'mode' => 'share_password',
                ]))->render(),
                'forgot_password' => view('emails.reset-password', array_merge($common, [
                    'url' => $sampleVars['reset_url'],
                    'count' => 4320,
                    'notifiable' => (object) ['name' => $sampleVars['user_name'], 'email' => $sampleVars['user_email']],
                ]))->render(),
                'marketing_report' => view('emails.marketing-report', array_merge($common, [
                    'subject' => 'Marketing Report',
                    'client' => (object) ['user' => (object) ['name' => $sampleVars['client_name']]],
                    'website' => (object) ['site_name' => $sampleVars['website_name']],
                    'personalMessage' => $sampleVars['personal_message'],
                    'reportData' => [
                        'formattedDateRange' => $sampleVars['date_range'],
                        'isExplicitCompare' => false,
                        'hasGa4' => false,
                        'hasGsc' => false,
                        'hasGbp' => false,
                        'hasGads' => false,
                        'hasYoutube' => false,
                        'hasKeyword' => false,
                    ],
                ]))->render(),
                'maintenance_report' => view('emails.maintenance-report', array_merge($common, [
                    'report' => (object) [
                        'id' => 1,
                        'maintenance_month' => $sampleVars['maintenance_month'],
                        'health_score' => $sampleVars['health_score'],
                        'performance_desktop' => $sampleVars['desktop_score'],
                        'performance_mobile' => $sampleVars['mobile_score'],
                        'backups_count' => 4,
                        'updates_count' => 12,
                        'security_health' => 'Clean',
                        'client_summary' => '',
                        'website' => (object) ['site_name' => $sampleVars['website_name'], 'url' => $sampleVars['website_url']],
                        'client' => (object) ['user' => (object) ['name' => $sampleVars['client_name']]],
                    ],
                ]))->render(),
                'critical_maintenance_alert' => view('emails.maintenance.critical-alert', array_merge($common, [
                    'report' => (object) [
                        'id' => 1,
                        'maintenance_month' => $sampleVars['maintenance_month'],
                        'critical_reason' => $sampleVars['critical_reason'],
                        'website' => (object) ['site_name' => $sampleVars['website_name'], 'url' => $sampleVars['website_url']],
                        'client' => (object) ['user' => (object) ['name' => $sampleVars['client_name']]],
                        'developer' => (object) ['name' => 'Pankaj Verma'],
                    ],
                ]))->render(),
                'service_disconnect_alert' => view('emails.service-disconnect-alert', array_merge($common, [
                    'clientName' => $sampleVars['client_name'],
                    'websiteName' => $sampleVars['website_name'],
                    'serviceName' => $sampleVars['service_name'],
                    'integrationType' => 'ga4',
                    'reason' => $sampleVars['reason'],
                    'clientUrl' => $sampleVars['client_url'],
                    'detectedAt' => $sampleVars['detected_at'],
                ]))->render(),
                default => view('emails.custom-template', $common)->render(),
            };
        } catch (\Throwable $e) {
            return '<div style="padding:24px;font-family:sans-serif;color:#b91c1c;">Preview shell error: ' . e($e->getMessage()) . '</div>';
        }
    }

    private function loadTemplate(string $key): void
    {
        $tpl = EmailTemplate::resolve($key);

        $this->selectedKey = $key;
        $this->name = (string) ($tpl['name'] ?? $key);
        $this->description = (string) ($tpl['description'] ?? '');
        $this->subject = (string) ($tpl['subject'] ?? '');
        $this->heading = (string) ($tpl['heading'] ?? '');
        $this->subheading = (string) ($tpl['subheading'] ?? '');
        $this->body = (string) ($tpl['body'] ?? '');
        $this->buttonText = (string) ($tpl['button_text'] ?? '');
        $this->placeholders = (array) ($tpl['placeholders'] ?? []);
    }

    public function render()
    {
        $rows = EmailTemplate::query()->orderBy('id')->get();
        if ($rows->isEmpty()) {
            $rows = collect(EmailTemplate::defaultTemplates())->map(fn($t) => (object) $t);
        }

        $sampleVars = $this->getSampleVariables();
        $templatesList = [];
        $previewShells = [];

        foreach ($rows as $row) {
            $arr = is_array($row) ? $row : $row->toArray();
            $key = (string) $arr['key'];
            $templatesList[] = [
                'key' => $key,
                'name' => (string) ($arr['name'] ?? $key),
                'description' => (string) ($arr['description'] ?? ''),
                'subject' => (string) ($arr['subject'] ?? ''),
                'heading' => (string) ($arr['heading'] ?? ''),
                'subheading' => (string) ($arr['subheading'] ?? ''),
                'body' => (string) ($arr['body'] ?? ''),
                'button_text' => (string) ($arr['button_text'] ?? ''),
                'placeholders' => (array) ($arr['placeholders'] ?? []),
            ];
            $previewShells[$key] = $this->buildPreviewShell($key, $sampleVars);
        }

        $customShell = $this->buildPreviewShell('__custom__', $sampleVars);

        return view('livewire.manage-email-templates', [
            'templatesList' => $templatesList,
            'previewShells' => $previewShells,
            'customPreviewShell' => $customShell,
            'sampleVars' => $sampleVars,
            'defaultTestEmail' => Auth::user()?->email ?? '',
        ]);
    }
}
