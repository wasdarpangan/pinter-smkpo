{{ config('app.name') }}
{{ $intro }}
@if($code)

Kode verifikasi{{ $purposeLabel ? ' untuk '.$purposeLabel : '' }}: {{ $code }}
Berlaku {{ max(1, (int) round(((int) config('otp.ttl')) / 60)) }} menit. Jangan berikan kode ini kepada siapa pun, termasuk petugas.
@endif
@if($closing)

{{ $closing }}
@endif
@if($showIgnoreHint ?? true)

Abaikan email ini jika kamu tidak memintanya.
@endif
--
{{ config('app.name') }} - email otomatis, tidak perlu dibalas.
