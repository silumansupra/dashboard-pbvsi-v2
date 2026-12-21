@php
    $kegiatan = $sertifikat->kegiatanKursus;
    $isWasit = strtoupper((string) ($kegiatan?->bidang_kursus ?: $sertifikat->penerima_tipe)) === 'WASIT';
    $materis = $kegiatan ? $kegiatan->materis : collect();
    $totalJamMateri = $materis->sum('jam_pelajaran');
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

    $kurikulum = [
        ['materi' => 'Psikologi Kepelatihan Olahraga', 'teori' => 4, 'praktek' => null],
        ['materi' => 'Teknik lanjutan & Keterampilan Bermain Bolavoli (teori)', 'teori' => 4, 'praktek' => null],
        ['materi' => 'Teknik lanjutan Permainan Bolavoli (praktek)', 'teori' => null, 'praktek' => 18],
        ['materi' => 'Keterampilan Bermain Bolavoli (praktek)', 'teori' => null, 'praktek' => 16],
        ['materi' => 'Belajar Motorik', 'teori' => 4, 'praktek' => null],
        ['materi' => 'Etika Profesi', 'teori' => 2, 'praktek' => null],
        ['materi' => 'Metodologi Kepelatihan Lanjutan', 'teori' => 4, 'praktek' => null],
        ['materi' => 'Taktik dan Strategi Lanjutan (teori)', 'teori' => 4, 'praktek' => null],
        ['materi' => 'Taktik dan strategi lanjutan (Praktek)', 'teori' => null, 'praktek' => 8],
        ['materi' => 'Perencanaan Program Latihan Lanjutan', 'teori' => 8, 'praktek' => null],
        ['materi' => 'Ilmu Gizi', 'teori' => 4, 'praktek' => null],
        ['materi' => 'Peraturan Permainan Bolavoli II', 'teori' => 6, 'praktek' => null],
        ['materi' => 'Tes dan Pengukuran Olahraga', 'teori' => 4, 'praktek' => null],
        ['materi' => 'Pembinaan Kondisi Fisik Lanjutan (Teori)', 'teori' => 4, 'praktek' => null],
        ['materi' => 'Pembinaan Kondisi Fisik Lanjutan (Praktek)', 'teori' => null, 'praktek' => 8],
        ['materi' => 'Statistik dan Evaluasi Pertandingan', 'teori' => 4, 'praktek' => null],
        ['materi' => 'Pre test', 'teori' => 2, 'praktek' => null],
        ['materi' => 'Post test', 'teori' => 2, 'praktek' => null],
        ['materi' => 'Tes Praktek', 'teori' => null, 'praktek' => 6],
    ];
    $totalTeori = collect($kurikulum)->sum('teori');
    $totalPraktek = collect($kurikulum)->sum('praktek');
    $totalJamKurikulum = $totalTeori + $totalPraktek;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: {{ $isWasit ? 'sans-serif' : 'serif' }};
            color: {{ $isWasit ? '#111827' : '#000000' }};
            font-size: {{ $isWasit ? '9pt' : '10pt' }};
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
        .heading {
            font-size: 13pt;
            font-weight: bold;
            margin-bottom: 6mm;
        }
        table.kurikulum {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #000000;
            margin-bottom: 6mm;
        }
        table.kurikulum th,
        table.kurikulum td {
            border: 0.75px solid #000000;
            padding: 1.4mm 2.5mm;
            vertical-align: middle;
        }
        table.kurikulum th {
            text-align: center;
            font-weight: bold;
            font-size: 9.5pt;
            line-height: 1.3;
            padding: 2mm 2.5mm;
            border-bottom: 1.25px solid #000000;
        }
        table.kurikulum td.materi {
            text-align: left;
        }
        table.kurikulum td.jam {
            text-align: center;
        }
        table.kurikulum tr.summary td {
            font-weight: bold;
            padding-top: 1.8mm;
            padding-bottom: 1.8mm;
        }
        table.kurikulum tr.spacer td {
            height: 6mm;
        }
        .pengajar-wrap {
            margin-top: 8mm;
            text-align: center;
            font-family: sans-serif;
            font-size: 9pt;
            color: #111827;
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
    @if($isWasit)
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
                    <td style="text-align: center; font-weight: bold;">{{ $totalJamMateri }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <div class="heading">A.&nbsp;&nbsp;&nbsp;&nbsp;Struktur kurikulum</div>

        <table class="kurikulum">
            <thead>
                <tr>
                    <th style="width: 68%;">MATERI</th>
                    <th style="width: 16%;">TEORI<br>(JAM)</th>
                    <th style="width: 16%;">PRAKTEK<br>(JAM)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($kurikulum as $item)
                    <tr>
                        <td class="materi">{{ $item['materi'] }}</td>
                        <td class="jam">{{ $item['teori'] ?? '' }}</td>
                        <td class="jam">{{ $item['praktek'] ?? '' }}</td>
                    </tr>
                @endforeach
                <tr class="summary">
                    <td class="materi">JUMLAH JAM PELATIHAN</td>
                    <td class="jam">{{ $totalTeori }}</td>
                    <td class="jam">{{ $totalPraktek }}</td>
                </tr>
                <tr class="spacer">
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>
                <tr class="summary">
                    <td class="materi">TOTAL JAM PELATIHAN</td>
                    <td class="jam" colspan="2">{{ $totalJamKurikulum }} jam</td>
                </tr>
            </tbody>
        </table>
    @endif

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
