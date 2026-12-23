@php
    $watermarkPath = public_path('aspire-triangle-watermark.png');
    $watermarkSrc = (isset($message) && is_file($watermarkPath))
        ? $message->embed($watermarkPath)
        : asset('aspire-triangle-watermark.png');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Critical Maintenance Report Alert</title>
</head>
<body style="margin: 0; padding: 0; background-color: #eef3f7; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #eef3f7; padding: 36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="max-width: 600px; width: 100%; background-color: #ffffff; border-radius: 18px; overflow: hidden; border: 1px solid #dce6ec; box-shadow: 0 12px 32px rgba(19, 82, 102, 0.08);">
                    @include('emails.partials.header-banner', [
                        'badgeText' => 'CRITICAL ALERT • MAINTENANCE',
                        'title' => !empty($tplHeading) ? $tplHeading : 'Maintenance Action Required',
                        'subtitle' => !empty($tplSubheading) ? $tplSubheading : 'Critical Alert',
                    ])

                    <tr>
                        <td background="{{ $watermarkSrc }}" style="padding: 34px 36px 32px; background-color: #ffffff; background-image: url('{{ $watermarkSrc }}'); background-repeat: no-repeat; background-position: center center; background-size: 480px auto;">
                            @if(!empty($tplBodyHtml))
                                {!! $tplBodyHtml !!}
                            @else
                                <p style="font-size: 15px; color: #475569; line-height: 1.6; margin: 0 0 24px 0; text-align: center;">
                                    A new maintenance report has been marked as <strong>Critical</strong>. Please review the details below immediately.
                                </p>
                                <table style="width: 100%; margin-bottom: 24px; border-top: 1px solid #e2e8f0; border-collapse: collapse;">
                                    <tr style="border-bottom: 1px solid #e2e8f0;">
                                        <td style="width: 35%; padding: 12px 10px 12px 0; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase;">Website</td>
                                        <td style="padding: 12px 0; font-size: 14px; font-weight: 600; color: #0f172a;">
                                            <a href="{{ $report->website->url ?? '#' }}" style="color: #135266; text-decoration: none;">{{ $report->website->url ?? 'N/A' }}</a>
                                            @if(!empty($report->website->site_name))
                                                <br><span style="font-size: 12.5px; color: #64748b; font-weight: 500;">({{ $report->website->site_name }})</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr style="border-bottom: 1px solid #e2e8f0;">
                                        <td style="padding: 12px 10px 12px 0; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase;">Client</td>
                                        <td style="padding: 12px 0; font-size: 14px; font-weight: 600; color: #0f172a;">{{ $report->client->user->name ?? 'N/A' }}</td>
                                    </tr>
                                    <tr style="border-bottom: 1px solid #e2e8f0;">
                                        <td style="padding: 12px 10px 12px 0; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase;">Developer</td>
                                        <td style="padding: 12px 0; font-size: 14px; font-weight: 600; color: #0f172a;">{{ $report->developer->name ?? 'N/A' }}</td>
                                    </tr>
                                    <tr style="border-bottom: 1px solid #e2e8f0;">
                                        <td style="padding: 12px 10px 12px 0; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase;">Month</td>
                                        <td style="padding: 12px 0; font-size: 14px; font-weight: 600; color: #0f172a;">{{ $report->maintenance_month }}</td>
                                    </tr>
                                </table>
                                <div style="background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 18px 20px; margin-bottom: 24px; border-radius: 0 8px 8px 0;">
                                    <h4 style="font-size: 12px; font-weight: 800; color: #b91c1c; text-transform: uppercase; letter-spacing: 1px; margin: 0 0 8px 0;">Reason for Critical Status</h4>
                                    <p style="font-size: 14px; color: #7f1d1d; line-height: 1.6; margin: 0;">{{ $report->critical_reason }}</p>
                                </div>
                                <div style="text-align: center; margin-bottom: 8px;">
                                    <a href="{{ route('admin.maintenance.edit', $report->id) }}" style="display: inline-block; background-color: #135266; color: #ffffff !important; font-weight: 700; font-size: 14px; text-decoration: none; padding: 12px 26px; border-radius: 9px;">
                                        {{ !empty($tplButtonText) ? $tplButtonText : 'View Full Report' }}
                                    </a>
                                </div>
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <td style="background-color: #f8fafc; padding: 18px 34px; border-top: 1px solid #e2e8f0; text-align: center; font-size: 11.5px; color: #94a3b8;">
                            &copy; {{ date('Y') }} Aspire Digital Solutions &bull; AspireHub Client Portal
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
