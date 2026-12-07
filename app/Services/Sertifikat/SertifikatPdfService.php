<?php

namespace App\Services\Sertifikat;

use App\Models\SertifikatTerbit;
use Mpdf\Mpdf;

class SertifikatPdfService
{
    public function __construct(
        protected SertifikatQrService $qrService
    ) {}

    public function renderHtml(SertifikatTerbit $sertifikat): string
    {
        $sertifikat->loadMissing(['template', 'edisi.turnamen', 'kegiatanKursus.materis', 'user']);
        $template = $sertifikat->template;

        $layoutConfig = $template->layout_config ?? [];
        if (!empty($layoutConfig['enabled']) && !empty($layoutConfig['elements'])) {
            $viewName = 'sertifikat.templates.custom_layout';
        } elseif (!empty($sertifikat->kegiatan_kursus_id) && view()->exists('sertifikat.templates.kursus_2hal')) {
            $viewName = 'sertifikat.templates.kursus_2hal';
        } else {
            $viewName = $template->blade_view ?? 'sertifikat.templates.universal';
            if (!view()->exists($viewName)) {
                $viewName = 'sertifikat.templates.universal';
            }
        }

        $qrDataUri = $this->qrService->getQrDataUri($sertifikat);
        $validationUrl = $this->qrService->getValidationUrl($sertifikat);

        return view($viewName, [
            'sertifikat' => $sertifikat,
            'template' => $template,
            'edisi' => $sertifikat->edisi,
            'qrDataUri' => $qrDataUri,
            'validationUrl' => $validationUrl,
        ])->render();
    }

    public function outputPdf(SertifikatTerbit $sertifikat, string $destination = 'I'): string
    {
        $sertifikat->loadMissing(['template']);
        $orientasi = strtoupper($sertifikat->template->orientasi ?? 'L') === 'P' ? 'P' : 'L';

        $tempDir = storage_path('app/mpdf-temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => $orientasi,
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
            'margin_header' => 0,
            'margin_footer' => 0,
            'tempDir' => $tempDir,
        ]);

        $mpdf->SetTitle('Sertifikat - ' . $sertifikat->nama_penerima);

        $bgFile = $sertifikat->template->background_image_path ?? null;
        if ($bgFile && str_ends_with(strtolower($bgFile), '.pdf')) {
            $bgFullPath = str_contains($bgFile, '/') ? public_path($bgFile) : public_path('assets/sertifikat/images/' . $bgFile);
            if (file_exists($bgFullPath)) {
                $mpdf->setSourceFile($bgFullPath);
                $tplId = $mpdf->importPage(1);
                $size = $mpdf->getTemplateSize($tplId);
                $mpdf->useTemplate($tplId, 0, 0, $size['width'], $size['height'], true);
            }
        }

        $layoutConfig = $sertifikat->template->layout_config ?? [];
        if (!empty($layoutConfig['enabled']) && !empty($layoutConfig['elements'])) {
            $this->renderCustomLayoutDirect($mpdf, $sertifikat, $layoutConfig);
        } else {
            $mpdf->WriteHTML($this->renderHtml($sertifikat));
            if (!empty($sertifikat->kegiatan_kursus_id) && view()->exists('sertifikat.templates.kursus_2hal_page2')) {
                $mpdf->AddPage('P');
                $page2Html = view('sertifikat.templates.kursus_2hal_page2', [
                    'sertifikat' => $sertifikat,
                ])->render();
                $mpdf->WriteHTML($page2Html);
            }
        }

        $safeName = preg_replace('/[^A-Za-z0-9\-]+/', '-', strtolower($sertifikat->nama_penerima));
        $filename = 'Sertifikat-' . trim($safeName, '-') . '.pdf';

        if ($destination === 'S') {
            return $mpdf->Output($filename, 'S');
        }

        return $mpdf->Output($filename, $destination);
    }

    protected function renderCustomLayoutDirect(Mpdf $mpdf, SertifikatTerbit $sertifikat, array $layoutConfig): void
    {
        $template = $sertifikat->template;
        $edisi = $sertifikat->edisi;
        $isLandscape = strtoupper($template->orientasi ?? 'L') === 'L';
        $pageW = $isLandscape ? 297.0 : 210.0;
        $pageH = $isLandscape ? 210.0 : 297.0;

        // Jika background berupa gambar (bukan PDF), inisialisasi halaman dulu lalu gambar sebagai full-bleed background
        $bgFile = $template->background_image_path ?? null;
        if ($bgFile && !str_ends_with(strtolower($bgFile), '.pdf')) {
            $bgPath = str_contains($bgFile, '/') ? public_path($bgFile) : public_path('assets/sertifikat/images/' . $bgFile);
            if (file_exists($bgPath)) {
                $mpdf->AddPage();
                $mpdf->Image($bgPath, 0, 0, $pageW, $pageH, '', '', true, false);
            }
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

        $qrDataUri = $this->qrService->getQrDataUri($sertifikat);

        foreach ($layoutConfig['elements'] ?? [] as $el) {
            $type = $el['type'] ?? 'text';
            $leftMm = round(((float) ($el['x'] ?? 10) / 100) * $pageW, 2);
            $topMm = round(((float) ($el['y'] ?? 10) / 100) * $pageH, 2);
            $widthMm = round(((float) ($el['w'] ?? 30) / 100) * $pageW, 2);

            if ($type === 'text') {
                $resolved = strtr((string) ($el['content'] ?? ''), $vars);
                $fontSize = (float) ($el['fontSize'] ?? 14);
                $fontWeight = ($el['fontWeight'] ?? 'normal') === 'bold' ? 'bold' : 'normal';
                $fontFamily = $el['fontFamily'] ?? 'sans-serif';
                $color = $el['color'] ?? '#111827';
                $align = $el['textAlign'] ?? 'center';

                $html = sprintf(
                    '<div style="width:100%%;font-size:%spt;font-weight:%s;font-family:%s;color:%s;text-align:%s;line-height:1.25;">%s</div>',
                    $fontSize,
                    $fontWeight,
                    $fontFamily,
                    $color,
                    $align,
                    nl2br(e($resolved))
                );
                $mpdf->WriteFixedPosHTML($html, $leftMm, $topMm, $widthMm, 45);
            } elseif ($type === 'image') {
                $imgFile = $el['imagePath'] ?? '';
                $imgFull = $imgFile ? (str_contains($imgFile, '/') ? public_path($imgFile) : public_path('assets/sertifikat/images/' . $imgFile)) : null;
                if ($imgFull && file_exists($imgFull)) {
                    $html = '<div style="text-align:center;"><img src="' . $imgFull . '" style="width:' . $widthMm . 'mm;height:auto;"></div>';
                    $mpdf->WriteFixedPosHTML($html, $leftMm, $topMm, $widthMm, 120);
                }
            } elseif ($type === 'qrcode') {
                $html = '<div style="text-align:center;"><img src="' . $qrDataUri . '" style="width:' . $widthMm . 'mm;height:' . $widthMm . 'mm;"></div>';
                $mpdf->WriteFixedPosHTML($html, $leftMm, $topMm, $widthMm, $widthMm + 5);
            }
        }
    }
}
