@php
    $layoutConfig = $template->layout_config ?? [];
    $elements = $layoutConfig['elements'] ?? [];
    $isLandscape = strtoupper($template->orientasi ?? 'L') === 'L';
    $pageW = $isLandscape ? 297.0 : 210.0;
    $pageH = $isLandscape ? 210.0 : 297.0;

    $bgFile = $template->background_image_path;
    $isPdfBg = $bgFile && str_ends_with(strtolower($bgFile), '.pdf');
    $bgPath = null;
    if ($bgFile && !$isPdfBg) {
        $bgPath = str_contains($bgFile, '/') ? public_path($bgFile) : public_path('assets/sertifikat/images/' . $bgFile);
    }

    $vars = [
        '{{nama_penerima}}' => $sertifikat->nama_penerima ?? '',
        '{{nomor_sertifikat}}' => $sertifikat->nomor_sertifikat ?? '',
        '{{predikat}}' => strtoupper($sertifikat->predikat ?: 'PESERTA'),
        '{{asal_instansi_tim}}' => $sertifikat->asal_instansi_tim ?? '',
        '{{provinsi_nama}}' => $sertifikat->provinsi_nama ?? '',
        '{{equipe}}' => $sertifikat->equipe ?? '',
        '{{jabatan_peran}}' => $sertifikat->jabatan_peran ?? '',
        '{{tanggal_terbit}}' => $sertifikat->tanggal_terbit ? \Carbon\Carbon::parse($sertifikat->tanggal_terbit)->translatedFormat('d F Y') : '',
        '{{edisi_nama}}' => $edisi?->nama_edisi ?? '',
    ];
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0mm; }
    html, body {
        margin: 0;
        padding: 0;
        width: 100%;
        height: 100%;
    }
    .canvas-bg {
        @if($bgPath && file_exists($bgPath))
            background-image: url('{{ $bgPath }}');
            background-repeat: no-repeat;
            background-size: 100% 100%;
            background-position: left top;
        @endif
        width: 100%;
        height: 100%;
    }
</style>
</head>
<body>
<div class="canvas-bg">
    @foreach($elements as $el)
        @php
            $type = $el['type'] ?? 'text';
            $leftMm = round(((float) ($el['x'] ?? 10) / 100) * $pageW, 2);
            $topMm = round(((float) ($el['y'] ?? 10) / 100) * $pageH, 2);
            $widthMm = round(((float) ($el['w'] ?? 30) / 100) * $pageW, 2);
        @endphp

        @if($type === 'text')
            @php
                $rawText = (string) ($el['content'] ?? '');
                $resolvedText = strtr($rawText, $vars);
                $fontSize = (float) ($el['fontSize'] ?? 14);
                $fontWeight = ($el['fontWeight'] ?? 'normal') === 'bold' ? 'bold' : 'normal';
                $fontFamily = $el['fontFamily'] ?? 'sans-serif';
                $color = $el['color'] ?? '#111827';
                $align = $el['textAlign'] ?? 'center';
            @endphp
            <div style="position: fixed; left: {{ $leftMm }}mm; top: {{ $topMm }}mm; width: {{ $widthMm }}mm; font-size: {{ $fontSize }}pt; font-weight: {{ $fontWeight }}; font-family: {{ $fontFamily }}; color: {{ $color }}; text-align: {{ $align }}; line-height: 1.25;">
                {!! nl2br(e($resolvedText)) !!}
            </div>
        @elseif($type === 'image')
            @php
                $imgFile = $el['imagePath'] ?? '';
                $imgFull = $imgFile ? (str_contains($imgFile, '/') ? public_path($imgFile) : public_path('assets/sertifikat/images/' . $imgFile)) : null;
            @endphp
            @if($imgFull && file_exists($imgFull))
                <div style="position: fixed; left: {{ $leftMm }}mm; top: {{ $topMm }}mm; width: {{ $widthMm }}mm; text-align: center;">
                    <img src="{{ $imgFull }}" style="width: {{ $widthMm }}mm; height: auto;">
                </div>
            @endif
        @elseif($type === 'qrcode')
            <div style="position: fixed; left: {{ $leftMm }}mm; top: {{ $topMm }}mm; width: {{ $widthMm }}mm; text-align: center;">
                <img src="{{ $qrDataUri }}" style="width: {{ $widthMm }}mm; height: {{ $widthMm }}mm;">
            </div>
        @endif
    @endforeach
</div>
</body>
</html>
