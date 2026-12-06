{{-- Template khusus LEGACY_TRN_14 (kejurnas_u16_2025) - dapat dikustomisasi independen --}}
@php
    $bgFile = $template->background_image_path ?: 'logo_pbvsi_trans_500.jpg';
    $bgPath = str_contains($bgFile, '/') ? public_path($bgFile) : public_path('assets/sertifikat/images/' . $bgFile);
    $logoKiri = public_path('assets/sertifikat/logo/logo-pbvsi-300.png');
    $logoKananFile = $template->asset_logo_kanan ?: 'logo-pbvsi-300.png';
    $logoKanan = str_contains($logoKananFile, '/') ? public_path($logoKananFile) : public_path('assets/sertifikat/logo/' . $logoKananFile);
    $ttdKiriFile = $template->asset_ttd_kiri;
    $ttdKiri = $ttdKiriFile ? (str_contains($ttdKiriFile, '/') ? public_path($ttdKiriFile) : public_path('assets/sertifikat/images/' . $ttdKiriFile)) : null;
    $ttdKananFile = $template->asset_ttd_kanan ?: 'ttd_imam_stempel_new-2.png';
    $ttdKanan = str_contains($ttdKananFile, '/') ? public_path($ttdKananFile) : public_path('assets/sertifikat/images/' . $ttdKananFile);

    $predikatUpper = strtoupper($sertifikat->predikat ?: 'PESERTA');
    $isJuara = str_contains($predikatUpper, 'JUARA');
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 1cm; }
    html, body { font-family: serif; margin: 0; padding: 0; }
    table { width: 100%; border: 0; border-collapse: collapse; }
</style>
</head>
<body>
<div style="margin: 10px; background: url('{{ $bgPath }}') center no-repeat; background-size: auto;">
    <table>
        <tr>
            <td style="text-align: center; width: 20%;">
                @if(file_exists($logoKiri))
                    <img src="{{ $logoKiri }}" style="width: 130px;">
                @endif
            </td>
            <td style="text-align: center; width: 60%; border-bottom: 2px solid #094690; padding-bottom: 8px;">
                <span style="font-family: serif; font-weight: bold; font-size: 32px;">
                    {!! html_entity_decode($template->text_header ?: ($edisi->nama_edisi ?? 'KEJUARAAN NASIONAL BOLAVOLI')) !!}
                </span>
            </td>
            <td style="text-align: center; width: 20%;">
                @if(file_exists($logoKanan))
                    <img src="{{ $logoKanan }}" style="width: 150px;">
                @endif
            </td>
        </tr>
        <tr>
            <td colspan="3" style="text-align: center; padding-top: 12px;">
                <span style="font-family: sans-serif; font-weight: bold; font-size: 26px;">
                    {!! html_entity_decode($template->text_subheader ?: 'PIAGAM PENGHARGAAN') !!}
                </span>
                <p style="font-family: sans-serif; font-size: 16px; margin-top: 8px;">
                    {!! html_entity_decode($template->text_description ?: 'PENGURUS PUSAT PERSATUAN BOLAVOLI SELURUH INDONESIA (PP. PBVSI)<br>MENYAMPAIKAN APRESIASI DAN PENGHARGAAN SETINGGI-TINGGINYA KEPADA :') !!}
                </p>

                <p style="font-size: 38px; font-weight: bold; font-family: serif; margin: 18px 0 4px 0;">
                    {{ $sertifikat->nama_penerima }}
                </p>
                <p style="margin: 0; color: #555;">--------------------</p>
                @if($sertifikat->asal_instansi_tim)
                    <p style="font-family: sans-serif; font-weight: bold; font-size: 22px; margin: 6px 0;">
                        {{ $sertifikat->asal_instansi_tim }}
                    </p>
                @endif
                @if($sertifikat->jabatan_peran && strtoupper($sertifikat->jabatan_peran) !== 'PEMAIN')
                    <p style="font-family: sans-serif; font-size: 16px; margin: 4px 0; color: #094690; font-weight: bold;">
                        {{ strtoupper($sertifikat->jabatan_peran) }}
                    </p>
                @endif

                @if($isJuara)
                    <p style="font-family: sans-serif; font-weight: bold; font-size: 32px; margin: 10px 0;">
                        SEBAGAI {{ $predikatUpper }}
                    </p>
                @endif

                <p style="font-family: sans-serif; font-size: 16px; margin: 10px 0;">
                    @if(!$isJuara) SEBAGAI {{ $predikatUpper }} @endif
                    {!! html_entity_decode($template->text_bottom_1 ?: '') !!}
                </p>
                @if($template->text_bottom_2)
                    <p style="font-family: sans-serif; font-weight: bold; font-size: 15px; margin-top: 8px;">
                        {!! html_entity_decode($template->text_bottom_2) !!}
                    </p>
                @endif
            </td>
        </tr>
        <tr>
            <td colspan="3" style="padding-top: 18px;">
                <table>
                    <tr>
                        <td style="text-align: center; width: 33%; vertical-align: middle;">
                            @if($ttdKiri && file_exists($ttdKiri))
                                <img src="{{ $ttdKiri }}" style="width: 280px;">
                            @endif
                        </td>
                        <td style="text-align: center; width: 34%; vertical-align: middle;">
                            <img src="{{ $qrDataUri }}" style="width: 130px; height: 130px;"><br>
                            <span style="font-family: monospace; font-size: 11px;">
                                {{ $sertifikat->reg_token ? date('Ym', strtotime($sertifikat->tanggal_terbit)) . '/' . $sertifikat->reg_token : $sertifikat->nomor_sertifikat }}
                            </span>
                        </td>
                        <td style="text-align: center; width: 33%; vertical-align: middle;">
                            @if(file_exists($ttdKanan))
                                <img src="{{ $ttdKanan }}" style="width: 280px;">
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
