<?php

namespace App\Services\Sertifikat;

/**
 * Kompatibilitas enkripsi/dekripsi parameter QR Code & URL sertifikat lama (CI3 security_helper.php).
 */
class LegacyCertCrypto
{
    private const SECRET_KEY = '1111111111111111';
    private const SECRET_IV = '2456378494765431';
    private const METHOD = 'aes-256-cbc';

    public static function enurl(string $string): string
    {
        $key = hash('sha256', self::SECRET_KEY);
        $iv = substr(hash('sha256', self::SECRET_IV), 0, 16);
        $result = openssl_encrypt($string, self::METHOD, $key, 0, $iv);

        return base64_encode($result);
    }

    public static function deurl(?string $string): ?string
    {
        if (empty($string)) {
            return null;
        }

        // Handle URL-encoded spaces or pluses safely
        $normalized = str_replace(' ', '+', $string);
        $decoded = base64_decode($normalized, true);
        if ($decoded === false) {
            return null;
        }

        $key = hash('sha256', self::SECRET_KEY);
        $iv = substr(hash('sha256', self::SECRET_IV), 0, 16);
        $output = openssl_decrypt($decoded, self::METHOD, $key, 0, $iv);

        return $output === false ? null : $output;
    }

    public static function detectLegacyType(string $decryptedId): string
    {
        if (ctype_digit($decryptedId)) {
            return '1';
        }

        if (preg_match('/^[a-zA-Z0-9\-]+$/', $decryptedId) && str_contains($decryptedId, '-')) {
            return '2';
        }

        return '0';
    }
}
