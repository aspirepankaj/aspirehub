<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class EmailTemplate extends Model
{
    protected $table = 'adspv_email_templates';

    protected $fillable = [
        'key',
        'name',
        'description',
        'subject',
        'heading',
        'subheading',
        'body',
        'button_text',
        'placeholders',
        'is_active',
    ];

    protected $casts = [
        'placeholders' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Full inner HTML default templates matching the existing codebase copy and design.
     */
    public static function defaultTemplates(): array
    {
        return [
            'client_access_reset_link' => [
                'key' => 'client_access_reset_link',
                'name' => 'Client Access — Reset Password Link',
                'description' => 'Sent when Admin/Staff chooses "Send Reset Password Link" from the Clients list.',
                'subject' => 'Reset AspireHub Client Portal Password',
                'heading' => 'Reset AspireHub Client Portal Password',
                'subheading' => 'Use the secure link below to set a new password for your account.',
                'button_text' => 'Reset My Password →',
                'placeholders' => ['recipient_name', 'company_name', 'recipient_email', 'reset_url', 'valid_days', 'login_url', 'button_text'],
                'is_active' => true,
                'body' => <<<'HTML'
<p style="margin: 0 0 12px 0; font-size: 16px; font-weight: 700; color: #135266;">
    Hi {{recipient_name}},
</p>
<p style="margin: 0 0 24px 0; font-size: 14.5px; line-height: 1.65; color: #475569;">
    Please use the button below to set or reset your password for your <strong style="color: #0f172a;">AspireHub Client Portal</strong> account ({{company_name}}).
</p>

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: rgba(240, 253, 250, 0.58); border: 1px solid #99f6e4; border-radius: 14px;">
    <tr>
        <td style="padding: 22px;">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.9px; color: #0f766e; margin-bottom: 8px;">
                Set Your Portal Password
            </div>
            <p style="margin: 0 0 18px 0; font-size: 13.5px; line-height: 1.6; color: #334155;">
                Click the button below to choose your new password and access your dashboard.
            </p>
            <a href="{{reset_url}}" style="display: inline-block; background-color: #135266; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none; padding: 12px 26px; border-radius: 9px;">
                {{button_text}}
            </a>
            <div style="margin-top: 14px; font-size: 12px; font-weight: 700; color: #0f766e;">
                This password reset link is valid for {{valid_days}} days (72 hours).
            </div>
        </td>
    </tr>
</table>
HTML,
            ],
            'client_access_share_password' => [
                'key' => 'client_access_share_password',
                'name' => 'Client Access — Share Password',
                'description' => 'Sent when Admin/Staff chooses "Generate & Share Password" from the Clients list.',
                'subject' => 'AspireHub Client Portal Login Credentials',
                'heading' => 'Your Dashboard Access Is Ready',
                'subheading' => 'Use the login credentials below to sign in to your client dashboard.',
                'button_text' => 'Sign In to Portal →',
                'placeholders' => ['recipient_name', 'company_name', 'recipient_email', 'shared_password', 'login_url', 'button_text'],
                'is_active' => true,
                'body' => <<<'HTML'
<p style="margin: 0 0 12px 0; font-size: 16px; font-weight: 700; color: #135266;">
    Hi {{recipient_name}},
</p>
<p style="margin: 0 0 24px 0; font-size: 14.5px; line-height: 1.65; color: #475569;">
    Your <strong style="color: #0f172a;">AspireHub Client Portal</strong> login credentials are ready for {{company_name}}. Sign in using the details below.
</p>

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: rgba(248, 250, 252, 0.58); border: 1px solid #cbd5e1; border-radius: 14px;">
    <tr>
        <td style="padding: 20px 22px;">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.9px; color: #135266; margin-bottom: 12px;">
                Client Portal Login Details
            </div>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size: 13px; color: #334155;">
                <tr>
                    <td style="padding: 5px 0; width: 110px; font-weight: 700; color: #64748b;">Portal URL:</td>
                    <td style="padding: 5px 0;">
                        <a href="{{login_url}}" style="color: #0c4a60; font-weight: 700; text-decoration: none;">{{login_url}}</a>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 5px 0; font-weight: 700; color: #64748b;">Email:</td>
                    <td style="padding: 5px 0; font-weight: 700; color: #0f172a;">{{recipient_email}}</td>
                </tr>
                <tr>
                    <td style="padding: 9px 0 4px 0; font-weight: 700; color: #64748b;">Password:</td>
                    <td style="padding: 9px 0 4px 0;">
                        <span style="display: inline-block; background-color: #e0f2fe; border: 1px solid #7dd3fc; color: #0c4a60; font-family: 'Courier New', Courier, monospace; font-size: 15px; font-weight: 800; padding: 7px 14px; border-radius: 8px; letter-spacing: 0.6px;">
                            {{shared_password}}
                        </span>
                    </td>
                </tr>
            </table>
            <div style="margin-top: 18px;">
                <a href="{{login_url}}" style="display: inline-block; background-color: #135266; color: #ffffff; font-size: 13px; font-weight: 700; text-decoration: none; padding: 11px 22px; border-radius: 9px;">
                    {{button_text}}
                </a>
            </div>
        </td>
    </tr>
</table>
HTML,
            ],
            'forgot_password' => [
                'key' => 'forgot_password',
                'name' => 'Forgot Password Reset',
                'description' => 'Sent when a Client, Staff, or Admin requests a password reset from the login page.',
                'subject' => 'Reset AspireHub Client Portal Password',
                'heading' => 'Reset Your Password',
                'subheading' => 'Use the secure link below to set a new password for your account.',
                'button_text' => 'Reset My Password →',
                'placeholders' => ['user_name', 'user_email', 'reset_url', 'expiry_text', 'button_text'],
                'is_active' => true,
                'body' => <<<'HTML'
<p style="margin: 0 0 14px; font-size: 16px; font-weight: 700; color: #135266;">
    Hello {{user_name}},
</p>
<p style="margin: 0 0 22px; font-size: 14.5px; line-height: 1.7; color: #475569;">
    We received a request to reset the password for your <strong style="color: #0f172a;">Aspire Digital Solutions</strong> portal account (<span style="color: #135266; font-weight: 600;">{{user_email}}</span>). Click the button below to choose a new password and regain access to your dashboard.
</p>

<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="margin: 8px 0 28px;">
    <tr>
        <td align="center">
            <a href="{{reset_url}}" target="_blank" style="display: inline-block; background-color: #135266; background-image: linear-gradient(135deg, #135266 0%, #196880 100%); color: #ffffff !important; text-decoration: none; font-size: 15px; font-weight: 700; line-height: 1; padding: 16px 38px; border-radius: 10px; letter-spacing: 0.1px;">
                {{button_text}}
            </a>
        </td>
    </tr>
</table>

<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color: rgba(240, 247, 249, 0.92); border: 1px solid #cce5ec; border-left: 4px solid #135266; border-radius: 10px;">
    <tr>
        <td style="padding: 16px 18px;">
            <div style="font-size: 12.5px; font-weight: 800; color: #135266; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 4px;">
                Security &amp; Expiry Notice
            </div>
            <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #475569;">
                This password reset link will expire in <strong style="color: #0f172a;">{{expiry_text}}</strong>. If you did not request a password reset, you can safely ignore this email &mdash; your password will remain unchanged.
            </p>
        </td>
    </tr>
</table>
HTML,
            ],
            'marketing_report' => [
                'key' => 'marketing_report',
                'name' => 'Marketing & Local Grid Report',
                'description' => 'Sent when Admin/Staff emails a Marketing or Local Map Grid PDF report to a client.',
                'subject' => 'Monthly Marketing & SEO Report — {{website_name}} ({{date_range}})',
                'heading' => '{{website_name}}',
                'subheading' => '{{date_range}}',
                'button_text' => null,
                'placeholders' => ['client_name', 'website_name', 'date_range', 'personal_note_html', 'stats_grid_html'],
                'is_active' => true,
                'body' => <<<'HTML'
<p style="font-size: 15px; font-weight: 600; color: #1e293b; margin: 0 0 14px;">Hi {{client_name}},</p>
<p style="font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 24px;">
    Your monthly performance and SEO analysis is ready. Below is a quick overview of key highlights for
    <strong>{{website_name}}</strong> during <strong>{{date_range}}</strong>.
</p>
{{personal_note_html}}
{{stats_grid_html}}
<div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 16px 20px; margin-bottom: 12px;">
    <div style="font-size: 13px; font-weight: 700; color: #166534;">Full PDF Report Attached</div>
    <div style="font-size: 11px; color: #15803d; margin-top: 2px;">Please review the attached PDF document for complete charts, detailed tables, and keyword breakdowns.</div>
</div>
HTML,
            ],
            'maintenance_report' => [
                'key' => 'maintenance_report',
                'name' => 'Monthly Maintenance Report',
                'description' => 'Sent when Admin/Staff emails a Website Maintenance Report PDF to a client.',
                'subject' => 'Website Maintenance Report - {{maintenance_month}} - {{website_name}}',
                'heading' => '{{maintenance_month}}',
                'subheading' => '{{website_name}}',
                'button_text' => 'Visit Your Website →',
                'placeholders' => ['client_name', 'website_name', 'website_url', 'maintenance_month', 'scores_grid_html', 'summary_box_html', 'button_text'],
                'is_active' => true,
                'body' => <<<'HTML'
<p style="font-size: 16px; font-weight: 700; color: #135266; margin: 0 0 10px;">Hello {{client_name}},</p>
<p style="font-size: 14.5px; line-height: 1.65; color: #475569; margin: 0 0 24px;">
    We have successfully completed the website maintenance cycle for <strong>{{website_name}}</strong> for <strong>{{maintenance_month}}</strong>. All core modules, PHP environments, database configurations, and active plugins have been audited and updated. Here is your performance summary:
</p>
{{scores_grid_html}}
{{summary_box_html}}
<p style="font-size: 14px; line-height: 1.65; color: #475569; margin: 0 0 24px;">
    A fully detailed PDF report is attached to this email. It contains a complete log of all updated plugins, backup targets, and security scanning profiles.
</p>
<div style="text-align: center; margin-top: 8px;">
    <a href="{{website_url}}" style="display: inline-block; background: linear-gradient(135deg, #135266 0%, #196880 100%); color: #ffffff !important; text-decoration: none; font-size: 14.5px; font-weight: 700; padding: 13px 30px; border-radius: 10px;">
        {{button_text}}
    </a>
</div>
HTML,
            ],
            'critical_maintenance_alert' => [
                'key' => 'critical_maintenance_alert',
                'name' => 'Critical Maintenance Alert',
                'description' => 'Sent automatically when a Maintenance Report is created or updated with the Critical tag.',
                'subject' => 'CRITICAL ALERT: Maintenance Report for {{website_url}}',
                'heading' => 'Maintenance Action Required',
                'subheading' => 'Critical Alert',
                'button_text' => 'View Full Report',
                'placeholders' => ['website_name', 'website_url', 'client_name', 'developer_name', 'maintenance_month', 'critical_reason', 'report_url', 'button_text'],
                'is_active' => true,
                'body' => <<<'HTML'
<p style="font-size: 15px; color: #475569; line-height: 1.6; margin: 0 0 30px 0; text-align: center;">
    A new maintenance report has been marked as <strong>Critical</strong>. Please review the details below immediately.
</p>

<table style="width: 100%; margin-bottom: 30px; border-top: 1px solid #e2e8f0; border-collapse: collapse;">
    <tr style="border-bottom: 1px solid #e2e8f0;">
        <td style="width: 35%; padding: 15px 10px 15px 0; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase;">Website</td>
        <td style="padding: 15px 0; font-size: 15px; font-weight: 600; color: #0f172a;">
            <a href="{{website_url}}" style="color: #135266; text-decoration: none;">{{website_url}}</a>
            <br><span style="font-size: 13px; color: #64748b; font-weight: 500;">({{website_name}})</span>
        </td>
    </tr>
    <tr style="border-bottom: 1px solid #e2e8f0;">
        <td style="padding: 15px 10px 15px 0; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase;">Client</td>
        <td style="padding: 15px 0; font-size: 15px; font-weight: 600; color: #0f172a;">{{client_name}}</td>
    </tr>
    <tr style="border-bottom: 1px solid #e2e8f0;">
        <td style="padding: 15px 10px 15px 0; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase;">Developer</td>
        <td style="padding: 15px 0; font-size: 15px; font-weight: 600; color: #0f172a;">{{developer_name}}</td>
    </tr>
    <tr style="border-bottom: 1px solid #e2e8f0;">
        <td style="padding: 15px 10px 15px 0; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase;">Month</td>
        <td style="padding: 15px 0; font-size: 15px; font-weight: 600; color: #0f172a;">{{maintenance_month}}</td>
    </tr>
</table>

<div style="background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 20px 24px; margin-bottom: 30px; border-radius: 0 8px 8px 0;">
    <h4 style="font-size: 12px; font-weight: 800; color: #b91c1c; text-transform: uppercase; letter-spacing: 1px; margin: 0 0 8px 0;">Reason for Critical Status</h4>
    <p style="font-size: 15px; color: #7f1d1d; line-height: 1.6; margin: 0;">{{critical_reason}}</p>
</div>

<div style="text-align: center; margin-bottom: 10px;">
    <a href="{{report_url}}" style="display: inline-block; background-color: #135266; color: #ffffff !important; font-weight: 600; font-size: 15px; text-decoration: none; padding: 14px 32px; border-radius: 8px;">
        {{button_text}}
    </a>
</div>
HTML,
            ],
            'service_disconnect_alert' => [
                'key' => 'service_disconnect_alert',
                'name' => 'Service Disconnect Alert',
                'description' => 'Sent to Admin Email when a connected client integration disconnects or loses OAuth access.',
                'subject' => 'Alert: {{service_name}} Disconnected — {{client_name}}',
                'heading' => '{{service_name}} Disconnected',
                'subheading' => 'A connected client service lost access or was disconnected in AspireHub.',
                'button_text' => 'Review Client Integrations →',
                'placeholders' => ['client_name', 'website_name', 'service_name', 'detected_at', 'reason', 'client_url', 'button_text'],
                'is_active' => true,
                'body' => <<<'HTML'
<p style="margin: 0 0 18px; font-size: 14.5px; line-height: 1.6; color: #334155;">
    Hello Admin,
</p>
<p style="margin: 0 0 22px; font-size: 14.5px; line-height: 1.6; color: #334155;">
    The following integration is no longer connected and may cause reporting gaps until it is reconnected:
</p>

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 24px;">
    <tr>
        <td style="padding: 18px 20px;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size: 13.5px; line-height: 1.6;">
                <tr>
                    <td style="padding: 5px 0; color: #64748b; font-weight: 700; width: 140px;">Client:</td>
                    <td style="padding: 5px 0; color: #0f172a; font-weight: 800;">{{client_name}}</td>
                </tr>
                <tr>
                    <td style="padding: 5px 0; color: #64748b; font-weight: 700;">Website:</td>
                    <td style="padding: 5px 0; color: #0f172a; font-weight: 600;">{{website_name}}</td>
                </tr>
                <tr>
                    <td style="padding: 5px 0; color: #64748b; font-weight: 700;">Service:</td>
                    <td style="padding: 5px 0;">
                        <span style="display: inline-block; padding: 2px 10px; border-radius: 9999px; background-color: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-weight: 800; font-size: 12px;">
                            {{service_name}}
                        </span>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 5px 0; color: #64748b; font-weight: 700;">Detected At:</td>
                    <td style="padding: 5px 0; color: #334155; font-weight: 600;">{{detected_at}}</td>
                </tr>
                <tr>
                    <td style="padding: 5px 0; color: #64748b; font-weight: 700; vertical-align: top;">Reason:</td>
                    <td style="padding: 5px 0; color: #b91c1c; font-weight: 600;">{{reason}}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<div style="text-align: center; margin: 26px 0 8px;">
    <a href="{{client_url}}" style="display: inline-block; background-color: #135266; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; padding: 12px 26px; border-radius: 10px;">
        {{button_text}}
    </a>
</div>
HTML,
            ],
        ];
    }

    /**
     * Resolve a template by key (DB cached, with fallback to defaultTemplates()).
     */
    public static function resolve(string $key): array
    {
        $defaults = static::defaultTemplates();
        $fallback = $defaults[$key] ?? [
            'key' => $key,
            'name' => $key,
            'description' => '',
            'subject' => '',
            'heading' => '',
            'subheading' => '',
            'body' => '',
            'button_text' => null,
            'placeholders' => [],
            'is_active' => true,
        ];

        try {
            if (!Schema::hasTable('adspv_email_templates')) {
                return $fallback;
            }

            $cached = Cache::remember("email_template:{$key}", 120, function () use ($key) {
                $row = static::query()->where('key', $key)->first();
                return $row ? $row->toArray() : null;
            });

            return $cached ? array_merge($fallback, $cached) : $fallback;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    /**
     * Replace {{placeholder}} tokens in text.
     */
    public static function interpolate(?string $text, array $variables, bool $escapeValues = false): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $search = [];
        $replace = [];

        foreach ($variables as $k => $v) {
            $search[] = '{{' . $k . '}}';
            $strVal = (string) ($v ?? '');
            $replace[] = $escapeValues ? e($strVal) : $strVal;
        }

        return str_replace($search, $replace, $text);
    }

    /**
     * Convert plain/newline body text or full Jodit HTML into final rendered body HTML.
     */
    public static function formatBodyHtml(?string $body, array $variables, array $rawHtmlVariables = []): string
    {
        if ($body === null || trim($body) === '') {
            return '';
        }

        $interpolated = static::interpolate($body, $variables, true);
        if (!empty($rawHtmlVariables)) {
            $interpolated = static::interpolate($interpolated, $rawHtmlVariables, false);
        }

        if (preg_match('/<(p|div|br|ul|ol|li|strong|b|em|i|u|h[1-6]|a|span|table|blockquote|tr|td)\b/i', $interpolated)) {
            return $interpolated;
        }

        $paragraphs = preg_split("/\r\n\r\n|\n\n|\r\r/", trim($interpolated));
        $htmlParts = [];
        foreach ($paragraphs as $paragraph) {
            $htmlParts[] = '<p style="margin: 0 0 14px; line-height: 1.65;">' . nl2br(trim($paragraph), false) . '</p>';
        }

        return implode("\n", $htmlParts);
    }

    public static function clearCache(string $key): void
    {
        Cache::forget("email_template:{$key}");
    }
}
