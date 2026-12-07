@php
    $kegiatan = $sertifikat->kegiatanKursus;
    $materis = $kegiatan ? $kegiatan->materis : collect();
    $totalJam = $materis->sum('jam_pelajaran');
    $narasumber = $kegiatan?->narasumber ?? [];

    $findPengajarTtd = function (?array $pengajar): ?string {
        if (!$pengajar) {
            return null;
        }
        if (!empty($pengajar['ttd_path'])) {
            $raw = ltrim((string) $pengajar['ttd_path'], '/');
            if (file_exists(public_path($raw))) {
                return public_path($raw);
            }
            return app(\App\Services\BunnyCDNService::class)->getUrl($pengajar['ttd_path']);
        }

        $nama = $pengajar['nama'] ?? null;
        if (!$nama) {
            return null;
        }
        $n = strtolower($nama);
        $map = [
            'adnyana' => 'ttd-made-adnyana.png',
            'indra muflih' => 'ttd-indra-muflih.png',
            'loudry' => 'ttd-loudryand.png',
            'matsuri' => 'ttd-matsuri.png',
            'putut' => 'ttd-putut-marhaento.png',
            'gugi' => 'ttd-gugi-gustaman.png',
            'machfud' => 'ttd-machfud-irsyada.png',
        ];
        foreach ($map as $key => $file) {
            if (str_contains($n, $key)) {
                $full = public_path('assets/sertifikat/images/ttd/' . $file);
                if (file_exists($full)) {
                    return $full;
                }
            }
        }
        return null;
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: sans-serif;
            color: #111827;
            font-size: 9pt;
            margin: 0;
            padding: 0;
        }
        .page2-wrap {
            padding: 23mm 25mm 20mm 25mm;
        }
        .title {
            text-align: center;
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 2mm;
        }
        .subtitle {
            text-align: center;
            font-size: 9pt;
            color: #475569;
            margin-bottom: 4mm;
        }
        table.materi {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6mm;
        }
        table.materi th,
        table.materi td {
            border: 1px solid #1f2937;
            padding: 1.5mm 2.2mm;
        }
        table.materi th {
            background: #f1f5f9;
            text-align: center;
            font-weight: bold;
        }
        .pengajar-wrap {
            margin-top: 8mm;
            text-align: center;
        }
        table.pengajar {
            width: 100%;
            border-collapse: collapse;
            margin-top: 3mm;
        }
        table.pengajar td {
            width: 50%;
            text-align: center;
            font-weight: bold;
            vertical-align: bottom;
        }
    </style>
</head>
<body>
<div class="page2-wrap">
    <div class="title">MATERI KURSUS</div>
    <div class="subtitle">
        {{ $kegiatan?->nama_kegiatan ?: 'Kursus Sertifikasi PP. PBVSI' }}<br>
        Nomor Sertifikat: <strong>{{ $sertifikat->nomor_sertifikat }}</strong> &bull; {{ $sertifikat->nama_penerima }}
    </div>

    <table class="materi">
        <thead>
            <tr>
                <th style="width: 10%;">NO</th>
                <th style="width: 75%;">MATERI PELAJARAN</th>
                <th style="width: 15%;">JAM</th>
            </tr>
        </thead>
        <tbody>
            @forelse($materis as $idx => $m)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>{{ $m->judul_materi }}</td>
                    <td style="text-align: center;">{{ $m->jam_pelajaran }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: #64748b;">Daftar materi kursus belum diisi.</td>
                </tr>
            @endforelse
            <tr>
                <td></td>
                <td style="text-align: center; font-weight: bold; letter-spacing: 2px;">Jumlah</td>
                <td style="text-align: center; font-weight: bold;">{{ $totalJam }}</td>
            </tr>
        </tbody>
    </table>

    <div class="pengajar-wrap">
        <div>Staf Pengajar,</div>
        <table class="pengajar">
            <tr>
                @for($i = 0; $i < 2; $i++)
                    @php
                        $pengajarItem = $narasumber[$i] ?? null;
                        $pNama = $pengajarItem['nama'] ?? null;
                        $pTtd = $findPengajarTtd($pengajarItem);
                    @endphp
                    <td>
                        <div style="height: 18mm;">
                            @if($pTtd)
                                <img src="{{ $pTtd }}" style="height: 16mm;">
                            @endif
                        </div>
                        @if($pNama)
                            {{ strtoupper($pNama) }}
                        @else
                            ( ......................................... )
                        @endif
                    </td>
                @endfor
            </tr>
        </table>
    </div>
</div>
</body>
</html>
