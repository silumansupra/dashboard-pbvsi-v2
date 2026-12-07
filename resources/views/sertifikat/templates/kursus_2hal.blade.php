@php
    $kegiatan = $sertifikat->kegiatanKursus;
    $user = $sertifikat->user;
    $template = $sertifikat->template;

    $bgPath = public_path('assets/sertifikat/images/bg-sertifikat-kursus-pbvsi.jpg');
    $logoPath = public_path('assets/sertifikat/images/logo-pbvsi-big.png');
    if (!file_exists($logoPath)) {
        $logoPath = public_path('assets/images/logo_pbvsi.png');
    }
    $titleImgPath = public_path('assets/sertifikat/images/title-sertifikat.png');

    $resolveAsset = function (?string $rel, string $defaultRel): ?string {
        $cand = $rel ? ltrim($rel, '/') : $defaultRel;
        if (file_exists(public_path($cand))) {
            return public_path($cand);
        }
        if (file_exists(public_path('assets/sertifikat/images/' . $cand))) {
            return public_path('assets/sertifikat/images/' . $cand);
        }
        return file_exists(public_path($defaultRel)) ? public_path($defaultRel) : null;
    };

    $ttdKiriPath = $resolveAsset($template?->asset_ttd_kiri, 'assets/sertifikat/images/ttd_imam_stempel_new-2.png');
    $ttdKananPath = $resolveAsset($template?->asset_ttd_kanan, 'assets/sertifikat/images/ttd/ttd-adang-ginanjar.png');

    // Pas foto 3x4 peserta
    $fotoSrc = null;
    if ($user && !empty($user->avatar_path)) {
        $cleanAvatar = ltrim($user->avatar_path, '/');
        if (file_exists(public_path($cleanAvatar))) {
            $fotoSrc = public_path($cleanAvatar);
        } else {
            $fotoSrc = $user->avatar_url;
        }
    }

    $bidangLabel = $sertifikat->penerima_tipe === 'WASIT' ? 'WASIT' : 'PELATIH';
    $kategoriText = $kegiatan && $kegiatan->kategori_bidang === 'VOLI_PANTAI' ? 'BOLAVOLI PANTAI' : 'BOLAVOLI';
    $levelText = strtoupper((string) ($kegiatan?->level_tingkat ?: 'NASIONAL'));
    $lokasiText = $kegiatan?->lokasi_kursus ?: '-';
    $tanggalKegiatanText = $kegiatan?->tanggal_label ?: ($sertifikat->tanggal_terbit ? $sertifikat->tanggal_terbit->translatedFormat('d F Y') : '-');
    $ketuaUmumNama = $kegiatan?->ketua_umum_nama ?: 'Drs. IMAM SUDJARWO, M.Si';
    $ketuaUmumJabatan = $kegiatan?->ketua_umum_jabatan ?: 'Komisaris Jenderal Polisi (P)';
    $ketuaBinpresNama = $kegiatan?->ketua_binpres_nama ?: 'Drs. ADANG GINANJAR';
    $ketuaBinpresJabatan = $kegiatan?->ketua_binpres_jabatan ?: 'Irjen Polisi (P)';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0mm; }
        body {
            font-family: sans-serif;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .page-bg {
            width: 210mm;
            height: 296mm;
            @if(file_exists($bgPath))
            background-image: url('{{ $bgPath }}');
            background-size: 100% 100%;
            background-repeat: no-repeat;
            @endif
            padding: 23mm 25mm 20mm 25mm;
            box-sizing: border-box;
        }
        .header {
            text-align: center;
            color: #1e3a8a;
            font-weight: bold;
            font-size: 13pt;
            line-height: 1.35;
            letter-spacing: 0.4px;
        }
        .logo-wrap {
            text-align: center;
            margin: 4mm 0 2mm 0;
        }
        .title-sertifikat {
            text-align: center;
            margin: 2mm 0 1mm 0;
        }
        .nomor {
            text-align: center;
            font-family: sans-serif;
            font-size: 10.5pt;
            margin-bottom: 6mm;
        }
        .identitas-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3.5mm;
            font-size: 11.5pt;
        }
        .identitas-table td {
            padding: 1.6mm 1mm;
            vertical-align: top;
        }
        .body-text {
            font-size: 11.5pt;
            line-height: 1.55;
            text-align: justify;
            margin-bottom: 3.5mm;
        }
        .predikat-box {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            color: #111827;
            margin: 2.5mm 0 5mm 0;
            line-height: 1.45;
        }
        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4mm;
            font-size: 10pt;
        }
        .ttd-table td {
            vertical-align: top;
            text-align: center;
        }
        .ttd-img-wrap {
            height: 21mm;
            vertical-align: middle;
        }
        .foto-box {
            width: 28mm;
            height: 38mm;
            border: 1px solid #374151;
            margin: 0 auto;
            text-align: center;
            vertical-align: middle;
        }
        .qr-footer {
            margin-top: 6mm;
            border-top: 1px dashed #cbd5e1;
            padding-top: 3mm;
            font-family: sans-serif;
            font-size: 7.8pt;
            color: #475569;
        }
    </style>
</head>
<body>
<div class="page-bg">
    <div class="header">
        PENGURUS PUSAT<br>
        PERSATUAN BOLAVOLI SELURUH INDONESIA
    </div>

    <div class="logo-wrap">
        @if(file_exists($logoPath))
            <img src="{{ $logoPath }}" style="height: 23mm;">
        @endif
    </div>

    <div class="title-sertifikat">
        @if(file_exists($titleImgPath))
            <img src="{{ $titleImgPath }}" style="height: 12mm;">
        @else
            <span style="font-size: 28pt; font-weight: bold; color: #1e3a8a;">Sertifikat</span>
        @endif
    </div>
    <div class="nomor">Nomor : <strong>{{ $sertifikat->nomor_sertifikat }}</strong></div>

    <table class="identitas-table">
        <tr>
            <td style="width: 35mm;">Diberikan Kepada</td>
            <td style="width: 5mm;">:</td>
            <td><strong>{{ $sertifikat->nama_penerima }}</strong></td>
        </tr>
        <tr>
            <td>Dari / Pengprov</td>
            <td>:</td>
            <td>{{ $sertifikat->asal_instansi_tim ?: 'PP. PBVSI' }}</td>
        </tr>
    </table>

    <div class="body-text">
        Telah mengikuti Kursus / Upgrading {{ ucfirst(strtolower($bidangLabel)) }}
        {{ $kegiatan?->kategori_bidang === 'VOLI_PANTAI' ? 'Bolavoli Pantai' : 'Bolavoli' }}
        Tingkat <strong>{{ $kegiatan?->level_tingkat ?: 'Nasional' }}</strong>
        di <strong>{{ $lokasiText }}</strong>
        pada tanggal <strong>{{ $tanggalKegiatanText }}</strong>
        dan dinyatakan <strong>LULUS</strong>.
        <br>
        Pemegang Sertifikat ini berhak menyandang predikat sebagai:
    </div>

    <div class="predikat-box">
        {{ $bidangLabel }} {{ $kategoriText }}<br>
        TINGKAT {{ $levelText }}
    </div>

    <table class="ttd-table">
        <tr>
            <td style="width: 38%;">
                Pengurus Pusat PBVSI<br>
                Ketua Umum
                <div class="ttd-img-wrap">
                    @if($ttdKiriPath)
                        <img src="{{ $ttdKiriPath }}" style="height: 19mm;">
                    @endif
                </div>
                <strong style="text-decoration: underline;">{{ $ketuaUmumNama }}</strong><br>
                <span>{{ $ketuaUmumJabatan }}</span>
            </td>
            <td style="width: 24%; vertical-align: middle;">
                <div class="foto-box">
                    @if($fotoSrc)
                        <img src="{{ $fotoSrc }}" style="width: 28mm; height: 38mm; object-fit: cover;">
                    @else
                        <div style="padding-top: 15mm; font-family: sans-serif; font-size: 9pt; color: #6b7280;">3 X 4</div>
                    @endif
                </div>
            </td>
            <td style="width: 38%;">
                Jakarta, {{ $sertifikat->tanggal_terbit ? $sertifikat->tanggal_terbit->translatedFormat('d F Y') : now()->translatedFormat('d F Y') }}<br>
                Ketua V / Binpres PP. PBVSI
                <div class="ttd-img-wrap">
                    @if($ttdKananPath)
                        <img src="{{ $ttdKananPath }}" style="height: 19mm;">
                    @endif
                </div>
                <strong style="text-decoration: underline;">{{ $ketuaBinpresNama }}</strong><br>
                <span>{{ $ketuaBinpresJabatan }}</span>
            </td>
        </tr>
    </table>

    <div class="qr-footer">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 25mm; vertical-align: middle;">
                    @if(!empty($qrDataUri))
                        <img src="{{ $qrDataUri }}" style="width: 22mm; height: 22mm;">
                    @endif
                </td>
                <td style="vertical-align: middle; line-height: 1.45;">
                    @if($sertifikat->uuid_verifikasi === '00000000-0000-0000-0000-000000000000')
                        <strong style="color: #b45309;">DRAFT PREVIEW (Sertifikat Belum Diterbitkan)</strong><br>
                        Nomor resmi, UUID unik, dan QR Validasi aktif akan dibuat otomatis setelah peserta berstatus <strong>LULUS</strong> dan admin menekan tombol <strong>Terbitkan Sertifikat</strong>.
                    @else
                        <strong>Verifikasi Keaslian Sertifikat</strong><br>
                        Pindai QR Code atau kunjungi: {{ $validationUrl ?? route('sertifikat.validasi.uuid', $sertifikat->uuid_verifikasi) }}<br>
                        UUID: {{ $sertifikat->uuid_verifikasi }}
                    @endif
                </td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
