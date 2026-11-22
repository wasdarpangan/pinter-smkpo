<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $mailSubject }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f8; font-family:Arial, Helvetica, sans-serif; color:#222222;">
{{-- Preheader tersembunyi: terbaca di preview notifikasi tanpa memuat kode. --}}
<div style="display:none; max-height:0; overflow:hidden; mso-hide:all;">
    @if($code)Kode berlaku {{ max(1, (int) round(((int) config('otp.ttl')) / 60)) }} menit. Jangan bagikan kepada siapa pun.@endif
</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f8;">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%; max-width:600px; background-color:#ffffff; border-radius:6px;">
                <tr>
                    <td style="padding:24px 32px 8px 32px;">
                        <h1 style="margin:0; font-size:20px; line-height:28px; color:#004282;">{{ config('app.name') }}</h1>
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 32px;">
                        <p style="margin:0 0 16px 0; font-size:15px; line-height:22px;">{{ $intro }}</p>
                        @if($code)
                            <p style="margin:0 0 8px 0; font-size:13px; line-height:18px; color:#666666;">Kode verifikasi{{ $purposeLabel ? ' untuk '.$purposeLabel : '' }}</p>
                            <p style="margin:0 0 16px 0; padding:16px 24px; background-color:#f0f4f8; border-radius:6px; font-size:32px; line-height:40px; letter-spacing:6px; font-weight:bold; text-align:center;">{{ $code }}</p>
                            <p style="margin:0 0 16px 0; font-size:13px; line-height:20px; color:#666666;">
                                Berlaku {{ max(1, (int) round(((int) config('otp.ttl')) / 60)) }} menit. Jangan berikan kode ini kepada siapa pun, termasuk petugas.
                            </p>
                        @endif
                        @if($closing)
                            <p style="margin:0 0 16px 0; font-size:15px; line-height:22px;">{{ $closing }}</p>
                        @endif
                        @if($showIgnoreHint ?? true)
                        <p style="margin:0; font-size:13px; line-height:20px; color:#666666;">Abaikan email ini jika kamu tidak memintanya.</p>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 32px 24px 32px; border-top:1px solid #e5e8eb;">
                        <p style="margin:0; font-size:12px; line-height:18px; color:#888888;">
                            {{ config('app.name') }} &mdash; email otomatis, tidak perlu dibalas.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
