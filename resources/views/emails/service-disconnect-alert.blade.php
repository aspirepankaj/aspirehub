@php
    $watermarkPath = public_path('aspire-triangle-watermark.png');
    $watermarkSrc = (isset($message) && is_file($watermarkPath))
        ? $message->embed($watermarkPath)
        : asset('aspire-triangle-watermark.png');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Disconnected Alert</title>
</head>
<body style="margin: 0; padding: 0; background-color: #eef3f7; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #eef3f7; padding: 36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="max-width: 600px; width: 100%; background-color: #ffffff; border-radius: 18px; overflow: hidden; border: 1px solid #dce6ec; box-shadow: 0 12px 32px rgba(19, 82, 102, 0.08);">
                    @include('emails.partials.header-banner', [
                        'badgeText' => 'INTEGRATION ALERT • ACTION NEEDED',
                        'title' => !empty($tplHeading) ? $tplHeading : "{$serviceName} Disconnected",
                        'subtitle' => !empty($tplSubheading) ? $tplSubheading : 'A connected client service lost access or was disconnected in AspireHub.',
                    ])

                    {{-- Body with Aspire Triangle Watermark --}}
                    <tr>
                        <td background="{{ $watermarkSrc }}" style="padding: 34px 36px 32px; background-color: #ffffff; background-image: url('{{ $watermarkSrc }}'); background-repeat: no-repeat; background-position: center center; background-size: 480px auto;">
                            @if(!empty($tplBodyHtml))
                                {!! $tplBodyHtml !!}
                            @else
                                <p style="margin: 0 0 18px; font-size: 14.5px; line-height: 1.6; color: #334155;">Hello Admin,</p>
                                <p style="margin: 0 0 22px; font-size: 14.5px; line-height: 1.6; color: #334155;">
                                    The following integration is no longer connected and may cause reporting gaps until it is reconnected:
                                </p>
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 24px;">
                                    <tr>
                                        <td style="padding: 18px 20px;">
                                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size: 13.5px; line-height: 1.6;">
                                                <tr><td style="padding: 5px 0; color: #64748b; font-weight: 700; width: 140px;">Client:</td><td style="padding: 5px 0; color: #0f172a; font-weight: 800;">{{ $clientName }}</td></tr>
                                                <tr><td style="padding: 5px 0; color: #64748b; font-weight: 700;">Website:</td><td style="padding: 5px 0; color: #0f172a; font-weight: 600;">{{ $websiteName }}</td></tr>
                                                <tr><td style="padding: 5px 0; color: #64748b; font-weight: 700;">Service:</td><td style="padding: 5px 0;"><span style="display: inline-block; padding: 2px 10px; border-radius: 9999px; background-color: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-weight: 800; font-size: 12px;">{{ $serviceName }}</span></td></tr>
                                                <tr><td style="padding: 5px 0; color: #64748b; font-weight: 700;">Detected At:</td><td style="padding: 5px 0; color: #334155; font-weight: 600;">{{ $detectedAt }}</td></tr>
                                                <tr><td style="padding: 5px 0; color: #64748b; font-weight: 700; vertical-align: top;">Reason:</td><td style="padding: 5px 0; color: #b91c1c; font-weight: 600;">{{ $reason }}</td></tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                                <div style="text-align: center; margin: 26px 0 8px;">
                                    <a href="{{ $clientUrl }}" style="display: inline-block; background-color: #135266; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; padding: 12px 26px; border-radius: 10px;">
                                        {{ !empty($tplButtonText) ? $tplButtonText : 'Review Client Integrations →' }}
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
