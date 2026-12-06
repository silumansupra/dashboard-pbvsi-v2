<?php

namespace App\Services\Sertifikat;

use App\Models\SertifikatTerbit;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class SertifikatQrService
{
    /**
     * Hasilkan URL validasi yang kompatibel dengan format lama maupun baru.
     */
    public function getValidationUrl(SertifikatTerbit $sertifikat): string
    {
        if (!empty($sertifikat->legacy_id)) {
            return url('/validasi') . '?id=' . urlencode(LegacyCertCrypto::enurl($sertifikat->legacy_id));
        }

        return route('sertifikat.validasi.uuid', ['uuid' => $sertifikat->uuid_verifikasi]);
    }

    /**
     * Render QR Code sebagai Data URI PNG (base64) untuk mPDF & web preview.
     */
    public function getQrDataUri(SertifikatTerbit $sertifikat): string
    {
        $url = $this->getValidationUrl($sertifikat);

        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::L,
            'scale' => 8,
            'outputBase64' => true,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($url);
    }

    /**
     * Simpan file PNG QR Code ke public/storage/sertifikat/qrcode dan kembalikan relative path.
     */
    public function generateAndSaveFile(SertifikatTerbit $sertifikat): string
    {
        $url = $this->getValidationUrl($sertifikat);
        $dir = public_path('assets/sertifikat/qrcode');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = ($sertifikat->uuid_verifikasi ?: bin2hex($url)) . '.png';
        $fullPath = $dir . DIRECTORY_SEPARATOR . $filename;

        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::L,
            'scale' => 10,
            'outputBase64' => false,
            'quietzoneSize' => 2,
        ]);

        (new QRCode($options))->render($url, $fullPath);

        return 'assets/sertifikat/qrcode/' . $filename;
    }
}
