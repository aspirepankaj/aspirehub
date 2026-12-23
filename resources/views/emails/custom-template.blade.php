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
    <title>{{ $tplHeading ?? 'AspireHub Notification' }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #eef3f7; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #eef3f7; padding: 36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="max-width: 600px; width: 100%; background-color: #ffffff; border-radius: 18px; overflow: hidden; border: 1px solid #dce6ec; box-shadow: 0 12px 32px rgba(19, 82, 102, 0.08);">
                    @include('emails.partials.header-banner', [
                        'badgeText' => 'ASPIREHUB • NOTIFICATION',
                        'title' => !empty($tplHeading) ? $tplHeading : 'AspireHub Notification',
                        'subtitle' => $tplSubheading ?? '',
                    ])

                    <tr>
                        <td background="{{ $watermarkSrc }}" style="padding: 34px 36px 32px; background-color: #ffffff; background-image: url('{{ $watermarkSrc }}'); background-repeat: no-repeat; background-position: center center; background-size: 480px auto;">
                            {!! $tplBodyHtml ?? '' !!}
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
