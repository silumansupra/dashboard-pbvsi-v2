@php
    $ttdPath = public_path('assets/sertifikat/images/' . ($template->asset_ttd_kanan ?: 'ttd_imam_stempel_new-2.png'));
    $predikatText = strtoupper($sertifikat->predikat ?: 'PESERTA');
    $timLine = trim(($sertifikat->asal_instansi_tim ?? '') . ($sertifikat->equipe ? " ({$sertifikat->equipe})" : '') . ($sertifikat->provinsi_nama ? " - {$sertifikat->provinsi_nama}" : ''));
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0mm; }
    html, body {
        font-family: sans-serif;
        margin: 0;
        padding: 0;
    }
    .field {
        position: fixed;
        left: 0;
        right: 0;
        text-align: center;
        color: #111827;
    }
</style>
</head>
<body>
    {{-- Nomor Sertifikat (di atas garis titik-titik "No. : ...") --}}
    <div class="field" style="top: 97mm; padding-left: 16mm; font-size: 11pt; font-weight: bold; color: #1f2937;">
        {{ $sertifikat->nomor_sertifikat }}
    </div>

    {{-- Nama Atlet (di atas garis 1) --}}
    <div class="field" style="top: 136mm; padding: 0 18mm; font-size: 20pt; font-weight: bold; color: #1e3a8a;">
        {{ $sertifikat->nama_penerima }}
    </div>

    {{-- Predikat (di atas garis 2, setelah "sebagai") --}}
    <div class="field" style="top: 173mm; padding: 0 18mm; font-size: 17pt; font-weight: bold; color: #1e3a8a;">
        {{ $predikatText }}
    </div>

    {{-- Nama Klub / Tim (di atas garis 3, setelah "Anggota Klub") --}}
    <div class="field" style="top: 197mm; padding: 0 18mm; font-size: 15pt; font-weight: bold; color: #111827;">
        {{ $timLine }}
    </div>

    {{-- Tanda Tangan & Stempel Ketua Umum --}}
    @if(file_exists($ttdPath))
        <div style="position: fixed; top: 230mm; left: 55mm; width: 95mm; text-align: center;">
            <img src="{{ $ttdPath }}" style="width: 78mm;">
        </div>
    @endif

    {{-- QR Code Validasi di kanan bawah --}}
    <div style="position: fixed; top: 232mm; right: 14mm; width: 32mm; text-align: center;">
        <img src="{{ $qrDataUri }}" style="width: 26mm; height: 26mm;">
    </div>
</body>
</html>
