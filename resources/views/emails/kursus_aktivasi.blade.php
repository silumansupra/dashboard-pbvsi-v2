<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivasi Akun &amp; Sertifikat PBVSI</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f9; font-family:'Segoe UI', Arial, sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6f9; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px; width:100%; background-color:#ffffff; border-radius:10px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.06);">
                    <tr>
                        <td style="background-color:#0f2942; padding:24px 28px; color:#ffffff;">
                            <div style="font-size:12px; letter-spacing:1px; text-transform:uppercase; color:#93c5fd; font-weight:600;">
                                Pengurus Pusat Persatuan Bolavoli Seluruh Indonesia
                            </div>
                            <h1 style="margin:6px 0 0; font-size:20px; font-weight:700; color:#ffffff;">
                                Aktivasi Akun &amp; Sertifikat Resmi
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px; font-size:15px; line-height:1.6;">
                                Salam Olahraga, <strong>{{ $peserta->user?->name ?: 'Peserta' }}</strong>,
                            </p>
                            <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#374151;">
                                Anda terdaftar sebagai peserta pada kegiatan:
                            </p>
                            <div style="background-color:#f8fafc; border-left:4px solid #0d6efd; padding:14px 16px; border-radius:6px; margin-bottom:20px;">
                                <div style="font-size:15px; font-weight:700; color:#0f2942;">{{ $kegiatan->nama_kegiatan }}</div>
                                <div style="font-size:13px; color:#4b5563; margin-top:4px;">
                                    {{ $kegiatan->kategori_label }} &bull; Tingkat {{ $kegiatan->level_tingkat }}
                                    @if($kegiatan->tanggal_label)
                                        &bull; {{ $kegiatan->tanggal_label }}
                                    @endif
                                </div>
                            </div>
                            <p style="margin:0 0 22px; font-size:14px; line-height:1.6; color:#374151;">
                                Silakan klik tombol di bawah ini untuk mengaktifkan akun Anda, melengkapi data KTP serta pas foto 3x4, dan mengunduh sertifikat resmi Anda di Platform PP. PBVSI:
                            </p>
                            <div style="text-align:center; margin:24px 0;">
                                <a href="{{ $activationUrl }}"
                                   style="display:inline-block; background-color:#0d6efd; color:#ffffff; text-decoration:none; font-weight:600; font-size:15px; padding:12px 26px; border-radius:6px;">
                                    Aktivasi Akun &amp; Unduh Sertifikat
                                </a>
                            </div>
                            <p style="margin:20px 0 8px; font-size:12px; color:#6b7280;">
                                Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:
                            </p>
                            <p style="margin:0; font-size:12px; word-break:break-all; color:#0d6efd;">
                                <a href="{{ $activationUrl }}" style="color:#0d6efd;">{{ $activationUrl }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc; padding:16px 28px; border-top:1px solid #e5e7eb; font-size:12px; color:#6b7280;">
                            Email ini dikirim otomatis oleh sistem Platform PP. PBVSI. Jika membutuhkan bantuan, hubungi <a href="mailto:support@pbvsi.or.id" style="color:#0d6efd;">support@pbvsi.or.id</a>.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
