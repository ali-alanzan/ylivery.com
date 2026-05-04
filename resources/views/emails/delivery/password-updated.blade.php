<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ __('Your delivery account password has been updated') }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f5f7;font-family:system-ui,-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;">
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;background-color:#f4f5f7;">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:600px;border-collapse:collapse;background-color:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 18px rgba(15,23,42,0.08);">
                {{-- Header --}}
                <tr>
                    <td align="center" style="padding:20px 24px;background:linear-gradient(135deg,#2563eb,#1d4ed8);">
                        <h1 style="margin:0;font-size:20px;line-height:1.4;color:#ffffff;font-weight:600;">
                            {{ config('app.name') }}
                        </h1>
                        <p style="margin:4px 0 0;font-size:13px;color:#e5e7eb;">
                            {{ __('Delivery Account Security Update') }}
                        </p>
                    </td>
                </tr>

                {{-- Body --}}
                <tr>
                    <td style="padding:24px 24px 8px;">
                        <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#111827;">
                            {{ __('Hello') }} <strong>{{ $user->name }}</strong>,
                        </p>

                        <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#4b5563;">
                            {{ __('Your password for your delivery driver account has been changed by the administrator.') }}
                        </p>

                        <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#4b5563;">
                            {{ __('Your new temporary password is:') }}
                        </p>

                        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 16px;border-collapse:collapse;">
                            <tr>
                                <td style="padding:10px 16px;border-radius:999px;background-color:#eff6ff;color:#1d4ed8;font-weight:600;font-size:16px;letter-spacing:0.08em;text-align:center;">
                                    {{ $plainPassword }}
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#6b7280;">
                            {{ __('For your security, please log in using this password as soon as possible and change it from your profile settings after your first login.') }}
                        </p>

                        <p style="margin:0 0 4px;font-size:13px;line-height:1.6;color:#6b7280;">
                            {{ __('If you did not expect this email, please contact your system administrator immediately.') }}
                        </p>
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="padding:16px 24px 20px;border-top:1px solid #e5e7eb;">
                        <p style="margin:0;font-size:12px;line-height:1.5;color:#9ca3af;">
                            {{ __('Thank you,') }}<br>
                            <strong>{{ config('app.name') }}</strong>
                        </p>
                    </td>
                </tr>
            </table>

            <p style="margin:16px 0 0;font-size:11px;color:#9ca3af;text-align:center;max-width:480px;">
                {{ __('This is an automated message, please do not reply to this email.') }}
            </p>
        </td>
    </tr>
</table>
</body>
</html>

