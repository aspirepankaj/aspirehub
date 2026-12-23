@php
    $logoPath = public_path('Aspire_Logo-01-White-2.png');
    $logoSrc = (isset($message) && is_file($logoPath))
        ? $message->embed($logoPath)
        : asset('Aspire_Logo-01-White-2.png');
@endphp
<tr>
    <td align="center" style="background-color: #135266; background-image: linear-gradient(135deg, #135266 0%, #17475a 55%, #196880 100%); padding: 36px 36px 30px; text-align: center;">
        <table role="presentation" border="0" cellpadding="0" cellspacing="0" align="center" style="margin: 0 auto 18px;">
            <tr>
                <td align="center">
                    <img src="{{ $logoSrc }}" alt="Aspire Digital Solutions" width="210" style="width: 210px; max-width: 100%; height: auto; display: block; margin: 0 auto; border: 0;" />
                </td>
            </tr>
        </table>

        @if(!empty($badgeText))
        <table role="presentation" border="0" cellpadding="0" cellspacing="0" align="center" style="margin: 0 auto 14px;">
            <tr>
                <td align="center">
                    <span style="display: inline-block; background-color: #216378; border: 1px solid #4d889a; border-radius: 999px; padding: 6px 16px; font-size: 10.5px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: #e2f1f5; line-height: 1.2;">
                        {{ $badgeText }}
                    </span>
                </td>
            </tr>
        </table>
        @endif

        <h1 style="margin: 0 0 8px; font-size: 24px; font-weight: 800; line-height: 1.25; letter-spacing: -0.4px; color: #ffffff;">
            {{ $title }}
        </h1>
        @if(!empty($subtitle))
        <p style="margin: 0; font-size: 14px; font-weight: 500; line-height: 1.5; color: #cce5ec;">
            {{ $subtitle }}
        </p>
        @endif
    </td>
</tr>
<tr>
    <td style="height: 4px; background-color: #5a9ca7; background-image: linear-gradient(90deg, #196880 0%, #5a9ca7 50%, #135266 100%); font-size: 0; line-height: 0;">&nbsp;</td>
</tr>
