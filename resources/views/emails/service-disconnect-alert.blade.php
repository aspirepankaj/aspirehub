@php
    $logoPath = public_path('Aspire_Logo-01-White-2.png');
    $logoSrc = (isset($message) && is_file($logoPath))
        ? $message->embed($logoPath)
        : asset('Aspire_Logo-01-White-2.png');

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
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f1f5f9; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 600px; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); border: 1px solid #e2e8f0;">
                    {{-- Header --}}
                    <tr>
                        <td style="background: linear-gradient(135deg, #0c4a60 0%, #135266 100%); padding: 28px 32px; text-align: center;">
                            <div style="margin-bottom: 16px;">
                                <img src="{{ $logoSrc }}" alt="Aspire Digital Solutions" width="200" style="width: 200px; max-width: 100%; height: auto; display: inline-block; border: 0;">
                            </div>
                            <div style="display: inline-block; padding: 4px 12px; border-radius: 9999px; background-color: rgba(254, 226, 226, 0.18); border: 1px solid rgba(254, 202, 202, 0.35); color: #fecaca; font-size: 11px; font-weight: 700; letter-spacing: 0.8px; text-transform: uppercase; margin-bottom: 10px;">
                                Integration Alert &bull; Action Needed
                            </div>
                            <h1 style="margin: 0; font-size: 22px; font-weight: 800; color: #ffffff; line-height: 1.3;">
                                {{ $serviceName }} Disconnected
                            </h1>
                            <p style="margin: 8px 0 0; font-size: 13.5px; color: #bae6fd; line-height: 1.5;">
                                A connected client service lost access or was disconnected in AspireHub.
                            </p>
                        </td>
                    </tr>

                    {{-- Body with Aspire Triangle Watermark --}}
                    <tr>
                        <td style="padding: 32px; background-color: #ffffff; background-image: url('{{ $watermarkSrc }}'); background-repeat: no-repeat; background-position: center center; background-size: 300px auto;">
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
                                                <td style="padding: 5px 0; color: #0f172a; font-weight: 800;">{{ $clientName }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; color: #64748b; font-weight: 700;">Website:</td>
                                                <td style="padding: 5px 0; color: #0f172a; font-weight: 600;">{{ $websiteName }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; color: #64748b; font-weight: 700;">Service:</td>
                                                <td style="padding: 5px 0;">
                                                    <span style="display: inline-block; padding: 2px 10px; border-radius: 9999px; background-color: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-weight: 800; font-size: 12px;">
                                                        {{ $serviceName }}
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; color: #64748b; font-weight: 700;">Detected At:</td>
                                                <td style="padding: 5px 0; color: #334155; font-weight: 600;">{{ $detectedAt }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; color: #64748b; font-weight: 700; vertical-align: top;">Reason:</td>
                                                <td style="padding: 5px 0; color: #b91c1c; font-weight: 600;">{{ $reason }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <div style="text-align: center; margin: 26px 0 8px;">
                                <a href="{{ $clientUrl }}"
                                   style="display: inline-block; background-color: #135266; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; padding: 12px 26px; border-radius: 10px;">
                                    Review Client Integrations &rarr;
                                </a>
                            </div>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 18px 32px; text-align: center; font-size: 12px; color: #64748b;">
                            Sent by <strong>AspireHub</strong> &bull; You can manage this alert under Admin &rarr; Settings &rarr; Misc.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
