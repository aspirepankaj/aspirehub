@php
    $logoPath = public_path('Aspire_Logo-01-White-2.png');
    $logoSrc = (isset($message) && is_file($logoPath))
        ? $message->embed($logoPath)
        : asset('Aspire_Logo-01-White-2.png');

    $watermarkPath = public_path('aspire-triangle-watermark.png');
    $watermarkSrc = (isset($message) && is_file($watermarkPath))
        ? $message->embed($watermarkPath)
        : asset('aspire-triangle-watermark.png');

    $isSharePassword = ($mode ?? 'reset_link') === 'share_password';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isSharePassword ? 'AspireHub Client Portal Login Credentials' : 'Reset AspireHub Client Portal Password' }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #eef3f7; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #eef3f7; padding: 36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width: 600px; width: 100%; background-color: #ffffff; border-radius: 18px; overflow: hidden; border: 1px solid #dce6ec; box-shadow: 0 12px 32px rgba(19, 82, 102, 0.08);">
                    {{-- Portal Teal Header with Centered Logo --}}
                    <tr>
                        <td align="center" style="background-color: #135266; background-image: linear-gradient(135deg, #135266 0%, #17475a 55%, #196880 100%); padding: 36px 36px 30px; text-align: center;">
                            <table role="presentation" border="0" cellpadding="0" cellspacing="0" align="center" style="margin: 0 auto 18px;">
                                <tr>
                                    <td align="center">
                                        <img src="{{ $logoSrc }}" alt="Aspire Digital Solutions" width="210" style="width: 210px; max-width: 100%; height: auto; display: block; margin: 0 auto; border: 0;" />
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" border="0" cellpadding="0" cellspacing="0" align="center" style="margin: 0 auto 14px;">
                                <tr>
                                    <td align="center">
                                        <span style="display: inline-block; background-color: #216378; border: 1px solid #4d889a; border-radius: 999px; padding: 6px 16px; font-size: 10.5px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: #e2f1f5; line-height: 1.2;">
                                            {{ $isSharePassword ? 'CLIENT PORTAL • LOGIN CREDENTIALS' : 'CLIENT PORTAL • PASSWORD RESET' }}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <h1 style="margin: 0 0 8px; font-size: 24px; font-weight: 800; line-height: 1.25; letter-spacing: -0.4px; color: #ffffff;">
                                {{ !empty($tplHeading) ? $tplHeading : ($isSharePassword ? 'Your Dashboard Access Is Ready' : 'Reset AspireHub Client Portal Password') }}
                            </h1>
                            <p style="margin: 0; font-size: 14px; font-weight: 500; line-height: 1.5; color: #cce5ec;">
                                {{ !empty($tplSubheading) ? $tplSubheading : ($isSharePassword ? 'Use the login credentials below to sign in to your client dashboard.' : 'Use the secure link below to set a new password for your account.') }}
                            </p>
                        </td>
                    </tr>

                    {{-- Subtle Accent Strip --}}
                    <tr>
                        <td style="height: 4px; background-color: #5a9ca7; background-image: linear-gradient(90deg, #196880 0%, #5a9ca7 50%, #135266 100%); font-size: 0; line-height: 0;">&nbsp;</td>
                    </tr>

                    {{-- Card Body with Giant Background Watermark Aspire Triangle Logo --}}
                    <tr>
                        <td background="{{ $watermarkSrc }}" style="padding: 34px 36px 32px; background-color: #ffffff; background-image: url('{{ $watermarkSrc }}'); background-repeat: no-repeat; background-position: center center; background-size: 480px auto;">
                            @if(!empty($tplBodyHtml))
                                {!! $tplBodyHtml !!}
                            @else
                                <p style="margin: 0 0 12px 0; font-size: 16px; font-weight: 700; color: #135266;">
                                    Hi {{ $recipientName }},
                                </p>

                                @if($isSharePassword && !empty($sharedPassword))
                                    <p style="margin: 0 0 24px 0; font-size: 14.5px; line-height: 1.65; color: #475569;">
                                        Your <strong style="color: #0f172a;">AspireHub Client Portal</strong> login credentials are ready{{ !empty($client->company_name) ? ' for ' . e($client->company_name) : '' }}. Sign in using the details below.
                                    </p>

                                    {{-- Shared Password Card --}}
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
                                                            <a href="{{ $loginUrl }}" style="color: #0c4a60; font-weight: 700; text-decoration: none;">{{ $loginUrl }}</a>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td style="padding: 5px 0; font-weight: 700; color: #64748b;">Email:</td>
                                                        <td style="padding: 5px 0; font-weight: 700; color: #0f172a;">{{ $recipientEmail }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="padding: 9px 0 4px 0; font-weight: 700; color: #64748b;">Password:</td>
                                                        <td style="padding: 9px 0 4px 0;">
                                                            <span style="display: inline-block; background-color: #e0f2fe; border: 1px solid #7dd3fc; color: #0c4a60; font-family: 'Courier New', Courier, monospace; font-size: 15px; font-weight: 800; padding: 7px 14px; border-radius: 8px; letter-spacing: 0.6px;">
                                                                {{ $sharedPassword }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                </table>
                                                <div style="margin-top: 18px;">
                                                    <a href="{{ $loginUrl }}" style="display: inline-block; background-color: #135266; color: #ffffff; font-size: 13px; font-weight: 700; text-decoration: none; padding: 11px 22px; border-radius: 9px;">
                                                        {{ !empty($tplButtonText) ? $tplButtonText : 'Sign In to Portal →' }}
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                @else
                                    <p style="margin: 0 0 24px 0; font-size: 14.5px; line-height: 1.65; color: #475569;">
                                        Please use the button below to set or reset your password for your <strong style="color: #0f172a;">AspireHub Client Portal</strong> account{{ !empty($client->company_name) ? ' (' . e($client->company_name) . ')' : '' }}.
                                    </p>

                                    {{-- Reset / Set Password Card --}}
                                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: rgba(240, 253, 250, 0.58); border: 1px solid #99f6e4; border-radius: 14px;">
                                        <tr>
                                            <td style="padding: 22px;">
                                                <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.9px; color: #0f766e; margin-bottom: 8px;">
                                                    Set Your Portal Password
                                                </div>
                                                <p style="margin: 0 0 18px 0; font-size: 13.5px; line-height: 1.6; color: #334155;">
                                                    Click the button below to choose your new password and access your dashboard.
                                                </p>
                                                <a href="{{ $resetUrl }}" style="display: inline-block; background-color: #135266; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none; padding: 12px 26px; border-radius: 9px;">
                                                    {{ !empty($tplButtonText) ? $tplButtonText : 'Reset My Password →' }}
                                                </a>
                                                <div style="margin-top: 14px; font-size: 12px; font-weight: 700; color: #0f766e;">
                                                    This password reset link is valid for {{ $validDays }} days (72 hours).
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                @endif
                            @endif
                        </td>
                    </tr>

                    {{-- Footer --}}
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
