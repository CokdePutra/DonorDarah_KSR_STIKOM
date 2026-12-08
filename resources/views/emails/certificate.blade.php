<!DOCTYPE html>
<html>
<body style="margin:0;padding:24px;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827">
<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:14px;overflow:hidden">
    <tr><td style="background:#b91c1c;padding:24px;color:#ffffff">
        <div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;opacity:.8">Sertifikat Donor Darah</div>
        <div style="font-size:20px;font-weight:bold;margin-top:6px">{{ $registration->event->name }}</div>
    </td></tr>
    <tr><td style="padding:24px;font-size:14px;line-height:1.6">
        <p>Halo <b>{{ $registration->participant_name }}</b>,</p>
        <p>Terima kasih telah berpartisipasi dalam kegiatan donor darah pada {{ $registration->event->date->translatedFormat('d F Y') }} di {{ $registration->event->location }}. Setetes darah Anda sangat berarti bagi sesama. ❤️</p>
        <p>Nomor Sertifikat: <b>{{ $certificate->number }}</b><br>Nomor Peserta: {{ $registration->code }}</p>
        <p>Sertifikat terlampir pada email ini. Anda juga dapat mengunduhnya kapan saja melalui tombol berikut:</p>
        <p style="text-align:center;margin:24px 0"><a href="{{ $link }}" style="background:#dc2626;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:bold">Download Sertifikat</a></p>
        <p style="color:#6b7280;font-size:12px">Jika tombol tidak berfungsi, salin link ini: {{ $link }}</p>
        <p>Salam,<br>Panitia {{ config('app.name') }}</p>
    </td></tr>
</table>
</td></tr></table>
</body>
</html>
