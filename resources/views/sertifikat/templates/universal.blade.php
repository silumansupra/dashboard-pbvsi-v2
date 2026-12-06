@php
    $bgFile = $template->background_image_path ?? null;
    $bgPath = $bgFile ? (str_contains($bgFile, '/') ? public_path($bgFile) : public_path('assets/sertifikat/images/' . $bgFile)) : null;
    $logoKiri = public_path('assets/sertifikat/logo/logo-pbvsi-300.png');
    $logoKananFile = $template->asset_logo_kanan ?? null;
    $logoKanan = $logoKananFile ? (str_contains($logoKananFile, '/') ? public_path($logoKananFile) : public_path('assets/sertifikat/logo/' . $logoKananFile)) : null;
    $ttdKiriFile = $template->asset_ttd_kiri ?? null;
    $ttdKiri = $ttdKiriFile ? (str_contains($ttdKiriFile, '/') ? public_path($ttdKiriFile) : public_path('assets/sertifikat/images/' . $ttdKiriFile)) : null;
    $ttdKananFile = $template->asset_ttd_kanan ?: 'ttd_imam_stempel_new-2.png';
    $ttdKanan = str_contains($ttdKananFile, '/') ? public_path($ttdKananFile) : public_path('assets/sertifikat/images/' . $ttdKananFile);

    $roleLabel = strtoupper($sertifikat->jabatan_peran ?: $sertifikat->penerima_tipe ?: 'PESERTA');
    $predikatLabel = strtoupper($sertifikat->predikat ?: 'PESERTA');
    $timLine = trim(($sertifikat->asal_instansi_tim ?? '') . ($sertifikat->provinsi_nama ? ' - ' . $sertifikat->provinsi_nama : ''));
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    html, body { font-family: sans-serif; margin: 0; padding: 0; color: #111827; }
    .canvas {
        width: 100%;
        height: 100%;
        padding: 36px 48px;
        box-sizing: border-box;
        @if($bgPath && file_exists($bgPath))
            background: url('{{ $bgPath }}') center no-repeat;
            background-size: 100% 100%;
        @else
            border: 14px solid #094690;
            background: #ffffff;
        @endif
    }
    .inner-frame {
        @if(!$bgPath || !file_exists($bgPath))
            border: 2px solid #d4af37;
            padding: 24px 32px;
            height: 92%;
        @endif
    }
    table { width: 100%; border: 0; border-collapse: collapse; }
</style>
</head>
<body>
<div class="canvas">
    <div class="inner-frame">
        <table>
            <tr>
                <td style="width: 18%; text-align: left; vertical-align: middle;">
                    @if(file_exists($logoKiri))
                        <img src="{{ $logoKiri }}" style="width: 95px;">
                    @endif
                </td>
                <td style="width: 64%; text-align: center; vertical-align: middle;">
                    <div style="font-size: 13px; font-weight: bold; letter-spacing: 2px; color: #cc1f2d;">
                        PERSATUAN BOLAVOLI SELURUH INDONESIA (PP. PBVSI)
                    </div>
                    <div style="font-size: 28px; font-weight: bold; font-family: serif; color: #094690; margin-top: 4px;">
                        {!! html_entity_decode($template->text_header ?: ($template->nama_template ?? 'SERTIFIKAT PENGHARGAAN')) !!}
                    </div>
                    <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                        Nomor: {{ $sertifikat->nomor_sertifikat }}
                    </div>
                </td>
                <td style="width: 18%; text-align: right; vertical-align: middle;">
                    @if($logoKanan && file_exists($logoKanan))
                        <img src="{{ $logoKanan }}" style="width: 95px;">
                    @endif
                </td>
            </tr>
        </table>

        <div style="text-align: center; margin-top: 22px;">
            <div style="font-size: 18px; font-weight: bold; letter-spacing: 3px; color: #374151;">
                {!! html_entity_decode($template->text_subheader ?: 'DIBERIKAN KEPADA') !!}
            </div>
            <div style="font-size: 38px; font-weight: bold; font-family: serif; color: #111827; margin-top: 14px; border-bottom: 2px solid #d4af37; display: inline-block; padding: 0 30px 6px 30px;">
                {{ $sertifikat->nama_penerima }}
            </div>
            @if($timLine)
                <div style="font-size: 18px; font-weight: bold; color: #374151; margin-top: 8px;">
                    {{ $timLine }}
                </div>
            @endif
            <div style="font-size: 22px; font-weight: bold; color: #094690; margin-top: 14px;">
                SEBAGAI {{ $roleLabel }}
                @if($predikatLabel && $predikatLabel !== $roleLabel && $predikatLabel !== 'PESERTA')
                    &mdash; {{ $predikatLabel }}
                @elseif($predikatLabel === 'PESERTA' && $roleLabel === 'PEMAIN')
                    &mdash; PESERTA
                @endif
            </div>
            <p style="font-size: 15px; line-height: 1.5; color: #374151; margin: 14px auto 0 auto; width: 85%;">
                {!! html_entity_decode($template->text_description ?: ($edisi ? 'Dalam kegiatan ' . $edisi->nama_edisi : '')) !!}
            </p>
            @if($template->text_bottom_1)
                <p style="font-size: 14px; color: #4b5563; margin-top: 6px;">
                    {!! html_entity_decode($template->text_bottom_1) !!}
                </p>
            @endif
            <p style="font-size: 14px; font-weight: bold; color: #111827; margin-top: 12px;">
                {!! html_entity_decode($template->text_bottom_2 ?: ('Diterbitkan pada ' . \Carbon\Carbon::parse($sertifikat->tanggal_terbit)->translatedFormat('d F Y'))) !!}
            </p>
        </div>

        <table style="margin-top: 24px;">
            <tr>
                <td style="width: 33%; text-align: center; vertical-align: bottom;">
                    @if($ttdKiri && file_exists($ttdKiri))
                        <img src="{{ $ttdKiri }}" style="width: 220px;">
                    @endif
                </td>
                <td style="width: 34%; text-align: center; vertical-align: bottom;">
                    <img src="{{ $qrDataUri }}" style="width: 110px; height: 110px;"><br>
                    <span style="font-family: monospace; font-size: 10px; color: #4b5563;">
                        {{ $sertifikat->uuid_verifikasi }}
                    </span>
                </td>
                <td style="width: 33%; text-align: center; vertical-align: bottom;">
                    @if(file_exists($ttdKanan))
                        <img src="{{ $ttdKanan }}" style="width: 220px;">
                    @endif
                </td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
