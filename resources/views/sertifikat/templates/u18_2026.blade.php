@php
    $bgFile = $template->background_image_path ?: 'bg-sertifikat-kejurnas-u18-2026.jpg';
    $bgPath = str_contains($bgFile, '/') ? public_path($bgFile) : public_path('assets/sertifikat/images/' . $bgFile);
    $ttdPath = public_path('assets/sertifikat/images/' . ($template->asset_ttd_kanan ?: 'ttd_imam_stempel_new-2.png'));
    $predikatText = strtoupper($sertifikat->predikat ?: 'PESERTA');
    $timLine = trim(($sertifikat->asal_instansi_tim ?? '') . ($sertifikat->equipe ? " ({$sertifikat->equipe})" : '') . ($sertifikat->provinsi_nama ? " - {$sertifikat->provinsi_nama}" : ''));
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0cm; }
    html, body {
        font-family: sans-serif;
        margin: 0;
        padding: 0;
    }
    #bg_sertifikat {
        background-image: url('{{ $bgPath }}');
        background-repeat: no-repeat;
        background-size: 100% 100%;
        background-position: left top;
        width: 100%;
        height: 100%;
    }
    table { width: 100%; border: 0; border-collapse: collapse; }
</style>
</head>
<body>
<div id="bg_sertifikat">
    <p style="text-align: center; padding-top: 230px; padding-left: 105px; padding-right: 85px; color: #000000; font-size: 30px; margin: 0;">
        <strong>{{ $sertifikat->nama_penerima }}</strong><br>
        @if($timLine)
            <strong style="font-size: 20px;">{{ $timLine }}</strong>
        @endif
    </p>
    <p style="text-align: center; padding-top: 25px; padding-left: 105px; padding-right: 85px; color: #000000; font-size: 30px; margin: 0;">
        <strong>{{ $predikatText }}</strong>
    </p>

    <table style="font-family: serif; font-size: 15px; width: 100%; margin-top: 105px; padding-left: 85px;">
        <tr>
            <td style="text-align: center; width: 200px; vertical-align: top; font-weight: bold;"></td>
            <td style="text-align: center; width: 30%; vertical-align: top;">
                @if(file_exists($ttdPath))
                    <img src="{{ $ttdPath }}" style="width: 350px;">
                @endif
            </td>
            <td style="text-align: center; width: 39%; vertical-align: top; font-weight: bold; padding-left: 150px;">
                <img src="{{ $qrDataUri }}" style="width: 140px; height: 140px;"><br>
                <span style="display: block; font-family: monospace; font-size: 12px;">
                    {{ $sertifikat->reg_token ? date('Ymd', strtotime($sertifikat->tanggal_terbit)) . '/' . $sertifikat->reg_token : $sertifikat->nomor_sertifikat }}
                </span>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
