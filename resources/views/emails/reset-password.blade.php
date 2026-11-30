<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <title>Reset Your Password — Aspire Digital Solutions</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        * {
            box-sizing: border-box;
        }
        body, table, td, a {
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }
        table, td {
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }
        img {
            border: 0;
            height: auto;
            line-height: 100%;
            outline: none;
            text-decoration: none;
            -ms-interpolation-mode: bicubic;
        }
        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            background-color: #f4f7f9;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }
        .cta-btn:hover {
            background-color: #0e3f4e !important;
        }
        @media only screen and (max-width: 620px) {
            .email-container {
                width: 100% !important;
            }
            .mobile-pad {
                padding-left: 22px !important;
                padding-right: 22px !important;
            }
            .header-pad {
                padding: 32px 22px 28px !important;
            }
            .header-title {
                font-size: 21px !important;
            }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f7f9;">
    @php
        $logoSrc = asset('Aspire_Logo-01-White-2.png');
        $logoPath = public_path('Aspire_Logo-01-White-2.png');
        if (isset($message) && file_exists($logoPath)) {
            $logoSrc = $message->embed($logoPath);
        }
        $portalLabel = (isset($notifiable) && isset($notifiable->client)) ? 'CLIENT PORTAL' : 'ASPIRE PORTAL';
    @endphp

    <!-- Preheader text (hidden preview in inbox) -->
    <div style="display: none; max-height: 0; overflow: hidden; mso-hide: all;">
        Reset your Aspire Digital Solutions password. This secure link expires in {{ $count ?? 60 }} minutes.
    </div>

    <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color: #f4f7f9;">
        <tr>
            <td align="center" style="padding: 36px 14px 44px;">
                <!-- Main Container -->
                <table role="presentation" class="email-container" width="600" border="0" cellpadding="0" cellspacing="0" style="max-width: 600px; width: 100%; background-color: #ffffff; border-radius: 18px; overflow: hidden; border: 1px solid #dce6ec; box-shadow: 0 10px 30px rgba(19, 82, 102, 0.08);">

                    <!-- Portal Teal Header with Logo -->
                    <tr>
                        <td class="header-pad" align="center" style="background-color: #135266; background-image: linear-gradient(135deg, #135266 0%, #17475a 55%, #196880 100%); padding: 38px 36px 32px; text-align: center;">
                            <!-- Aspire Logo -->
                            <table role="presentation" border="0" cellpadding="0" cellspacing="0" align="center" style="margin: 0 auto 20px;">
                                <tr>
                                    <td align="center">
                                        <img src="{{ $logoSrc }}" alt="Aspire Digital Solutions" width="210" style="width: 210px; max-width: 100%; height: auto; display: block; margin: 0 auto;" />
                                    </td>
                                </tr>
                            </table>

                            <!-- Portal Pill Badge -->
                            <table role="presentation" border="0" cellpadding="0" cellspacing="0" align="center" style="margin: 0 auto 16px;">
                                <tr>
                                    <td align="center" style="padding: 0; border: 0;">
                                        <span style="display: inline-block; background-color: #216378; border: 1px solid #4d889a; border-radius: 999px; padding: 6px 16px; font-size: 10.5px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: #e2f1f5; line-height: 1.2;">
                                            {{ $portalLabel }} &bull; PASSWORD RESET
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <!-- Title -->
                            <h1 class="header-title" style="margin: 0 0 8px; font-size: 24px; font-weight: 800; line-height: 1.25; letter-spacing: -0.4px; color: #ffffff;">
                                Reset Your Password
                            </h1>
                            <p style="margin: 0; font-size: 14px; font-weight: 500; line-height: 1.5; color: #cce5ec;">
                                Use the secure link below to set a new password for your account.
                            </p>
                        </td>
                    </tr>

                    <!-- Subtle Accent Strip -->
                    <tr>
                        <td style="height: 4px; background-color: #5a9ca7; background-image: linear-gradient(90deg, #196880 0%, #5a9ca7 50%, #135266 100%); font-size: 0; line-height: 0;">&nbsp;</td>
                    </tr>

                    <!-- Card Body -->
                    <tr>
                        <td class="mobile-pad" style="padding: 36px 40px 32px; background-color: #ffffff;">
                            <p style="margin: 0 0 14px; font-size: 16px; font-weight: 700; color: #135266;">
                                Hello {{ $notifiable->name ?? 'there' }},
                            </p>

                            <p style="margin: 0 0 22px; font-size: 14.5px; line-height: 1.7; color: #475569;">
                                We received a request to reset the password for your <strong style="color: #0f172a;">Aspire Digital Solutions</strong> portal account
                                @if(!empty($notifiable->email))
                                    (<span style="color: #135266; font-weight: 600;">{{ $notifiable->email }}</span>)
                                @endif.
                                Click the button below to choose a new password and regain access to your dashboard.
                            </p>

                            <!-- Primary CTA Button -->
                            <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="margin: 8px 0 28px;">
                                <tr>
                                    <td align="center">
                                        <!--[if mso]>
                                        <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $url }}" style="height:48px;v-text-anchor:middle;width:240px;" arcsize="21%" stroke="f" fillcolor="#135266">
                                            <w:anchorlock/>
                                            <center style="color:#ffffff;font-family:sans-serif;font-size:15px;font-weight:bold;">Reset My Password &rarr;</center>
                                        </v:roundrect>
                                        <![endif]-->
                                        <!--[if !mso]><!-- -->
                                        <a href="{{ $url }}" target="_blank" class="cta-btn" style="display: inline-block; background-color: #135266; background-image: linear-gradient(135deg, #135266 0%, #196880 100%); color: #ffffff !important; text-decoration: none; font-size: 15px; font-weight: 700; line-height: 1; padding: 16px 38px; border-radius: 10px; letter-spacing: 0.1px; box-shadow: 0 6px 16px rgba(19, 82, 102, 0.25);">
                                            Reset My Password &rarr;
                                        </a>
                                        <!--<![endif]-->
                                    </td>
                                </tr>
                            </table>

                            <!-- Expiry & Security Notice Box -->
                            <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color: #f0f7f9; border: 1px solid #cce5ec; border-left: 4px solid #135266; border-radius: 10px; margin-bottom: 24px;">
                                <tr>
                                    <td width="38" valign="top" style="padding: 16px 0 16px 16px;">
                                        <table role="presentation" border="0" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td width="24" height="24" align="center" valign="middle" style="width: 24px; height: 24px; border-radius: 999px; background-color: #135266; color: #ffffff; font-size: 13px; font-weight: 800; line-height: 24px; text-align: center;">
                                                    !
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td valign="top" style="padding: 15px 18px 15px 10px;">
                                        <p style="margin: 0 0 3px; font-size: 12.5px; font-weight: 700; color: #135266; text-transform: uppercase; letter-spacing: 0.5px;">
                                            Security &amp; Expiry Notice
                                        </p>
                                        <p style="margin: 0; font-size: 13px; line-height: 1.55; color: #334155;">
                                            This password reset link will expire in <strong style="color: #0f172a;">{{ $count ?? 60 }} minutes</strong>. If you did not request a password reset, you can safely ignore this email — your password will remain unchanged.
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <!-- Fallback URL Box -->
                            <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                                <tr>
                                    <td style="padding: 14px 18px;">
                                        <p style="margin: 0 0 6px; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.6px;">
                                            Trouble clicking the button? Copy &amp; paste this link:
                                        </p>
                                        <p style="margin: 0; font-size: 12px; line-height: 1.5; word-break: break-all;">
                                            <a href="{{ $url }}" target="_blank" style="color: #196880; text-decoration: underline;">{{ $url }}</a>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Card Footer -->
                    <tr>
                        <td class="mobile-pad" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 24px 40px; text-align: center;">
                            <p style="margin: 0 0 4px; font-size: 13px; font-weight: 700; color: #135266;">
                                Aspire Digital Solutions
                            </p>
                            <p style="margin: 0 0 6px; font-size: 12px; color: #64748b; line-height: 1.5;">
                                Client Portal &bull; Digital Marketing &amp; Web Management
                            </p>
                            <p style="margin: 0; font-size: 11.5px; color: #94a3b8; line-height: 1.5;">
                                &copy; {{ date('Y') }} Aspire Digital Solutions. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>

                <!-- Bottom Disclaimer -->
                <table role="presentation" class="email-container" width="600" border="0" cellpadding="0" cellspacing="0" style="max-width: 600px; width: 100%;">
                    <tr>
                        <td align="center" style="padding: 18px 16px 0; font-size: 11.5px; color: #94a3b8; line-height: 1.5;">
                            You are receiving this automated security notification because a password reset was requested for your account.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
