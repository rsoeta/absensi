<?php

namespace App\Libraries;

use CodeIgniter\HTTP\IncomingRequest;

/**
 * Utility verifikasi anti-bot Cloudflare Turnstile untuk CodeIgniter 4.
 */
class Turnstile
{
    public const SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    // Cloudflare official dummy testing keys (Always Passes) untuk fallback development
    public const TEST_SITE_KEY   = '1x00000000000000000000AA';
    public const TEST_SECRET_KEY = '1x0000000000000000000000000000000AA';

    private const KNOWN_TEST_PREFIXES = [
        '1x00000000000000000000',
        '2x00000000000000000000',
        '3x00000000000000000000',
    ];

    /**
     * Mengambil Site Key publik dari environment dengan fallback test key Cloudflare.
     */
    public static function getSiteKey(): string
    {
        $siteKey = trim((string) (env('TURNSTILE_SITE_KEY') ?? ''));
        return $siteKey !== '' ? $siteKey : self::TEST_SITE_KEY;
    }

    /**
     * Mengambil Secret Key dari environment dengan fallback test key Cloudflare.
     * Hanya digunakan di sisi server, jangan pernah dikirim ke frontend.
     */
    public static function getSecretKey(): string
    {
        $secretKey = trim((string) (env('TURNSTILE_SECRET_KEY') ?? ''));
        return $secretKey !== '' ? $secretKey : self::TEST_SECRET_KEY;
    }

    /**
     * Memeriksa apakah aplikasi sedang memakai testing key bawaan Cloudflare.
     */
    public static function isUsingTestKeys(?string $siteKey = null, ?string $secretKey = null): bool
    {
        $rawSite   = $siteKey ?? trim((string) (env('TURNSTILE_SITE_KEY') ?? ''));
        $rawSecret = $secretKey ?? trim((string) (env('TURNSTILE_SECRET_KEY') ?? ''));

        if ($rawSite === '' || $rawSecret === '') {
            return true;
        }

        foreach (self::KNOWN_TEST_PREFIXES as $prefix) {
            if (strpos($rawSite, $prefix) === 0 || strpos($rawSecret, $prefix) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mengekstrak token Turnstile dari POST form (cf-turnstile-response / turnstileToken)
     * maupun JSON payload.
     */
    public static function extractTokenFromRequest(IncomingRequest $request): string
    {
        $token = trim((string) ($request->getPost('cf-turnstile-response') ?? ''));
        if ($token !== '') {
            return $token;
        }

        $token = trim((string) ($request->getPost('turnstileToken') ?? ''));
        if ($token !== '') {
            return $token;
        }

        $contentType = strtolower($request->getHeaderLine('Content-Type'));
        if (strpos($contentType, 'application/json') !== false) {
            try {
                $json = $request->getJSON(true);
                if (is_array($json)) {
                    $jsonToken = $json['cf-turnstile-response'] ?? ($json['turnstileToken'] ?? '');
                    return trim((string) $jsonToken);
                }
            } catch (\Throwable $e) {
                // Abaikan JSON tidak valid
            }
        }

        return '';
    }

    /**
     * Memverifikasi token respons Cloudflare Turnstile ke API siteverify.
     *
     * @return array{success: bool, status: int, message: string, error_codes: array<int, string>}
     */
    public static function verify(string $token, ?string $remoteIp = null, ?string $secretKeyOverride = null): array
    {
        $token = trim($token);
        if ($token === '') {
            return [
                'success'     => false,
                'status'      => 400,
                'message'     => 'Verifikasi keamanan Cloudflare Turnstile wajib diselesaikan terlebih dahulu.',
                'error_codes' => ['missing-input-response'],
            ];
        }

        $secretKey = $secretKeyOverride !== null && trim($secretKeyOverride) !== ''
            ? trim($secretKeyOverride)
            : self::getSecretKey();

        if (defined('ENVIRONMENT') && ENVIRONMENT === 'production' && self::isUsingTestKeys(null, $secretKey)) {
            if (function_exists('log_message')) {
                log_message('warning', 'Cloudflare Turnstile masih menggunakan testing keys di environment production.');
            }
        }

        if (!function_exists('curl_init')) {
            if (function_exists('log_message')) {
                log_message('error', 'Ekstensi PHP cURL tidak tersedia untuk verifikasi Cloudflare Turnstile.');
            }
            return [
                'success'     => false,
                'status'      => 403,
                'message'     => 'Layanan verifikasi keamanan server sedang tidak tersedia.',
                'error_codes' => ['curl-unavailable'],
            ];
        }

        $payload = [
            'secret'   => $secretKey,
            'response' => $token,
        ];

        $cleanIp = trim((string) $remoteIp);
        if ($cleanIp !== '' && filter_var($cleanIp, FILTER_VALIDATE_IP)) {
            $payload['remoteip'] = $cleanIp;
        }

        $ch = curl_init(self::SITEVERIFY_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($payload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $rawResponse = curl_exec($ch);
        $curlError   = curl_error($ch);
        $httpCode    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($rawResponse === false || $curlError !== '' || $httpCode !== 200) {
            if (function_exists('log_message')) {
                log_message('error', sprintf('Cloudflare Turnstile siteverify gagal (HTTP %d): %s', $httpCode, $curlError));
            }
            return [
                'success'     => false,
                'status'      => 403,
                'message'     => 'Gagal menghubungi layanan verifikasi Cloudflare Turnstile. Silakan coba lagi.',
                'error_codes' => ['siteverify-connection-error'],
            ];
        }

        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded)) {
            if (function_exists('log_message')) {
                log_message('error', 'Respons JSON Cloudflare Turnstile tidak valid.');
            }
            return [
                'success'     => false,
                'status'      => 403,
                'message'     => 'Respons verifikasi keamanan tidak valid. Silakan muat ulang verifikasi.',
                'error_codes' => ['invalid-siteverify-json'],
            ];
        }

        if (!empty($decoded['success'])) {
            return [
                'success'     => true,
                'status'      => 200,
                'message'     => 'Verifikasi keamanan berhasil.',
                'error_codes' => [],
            ];
        }

        $errorCodes = isset($decoded['error-codes']) && is_array($decoded['error-codes'])
            ? array_values(array_map('strval', $decoded['error-codes']))
            : ['verification-failed'];

        return [
            'success'     => false,
            'status'      => 403,
            'message'     => self::mapErrorMessage($errorCodes),
            'error_codes' => $errorCodes,
        ];
    }

    /**
     * Memetakan error code Turnstile menjadi pesan error ramah pengguna.
     *
     * @param array<int, string> $errorCodes
     */
    private static function mapErrorMessage(array $errorCodes): string
    {
        if (in_array('timeout-or-duplicate', $errorCodes, true)) {
            return 'Sesi verifikasi Turnstile sudah kadaluarsa atau pernah digunakan. Silakan centang ulang verifikasi.';
        }
        if (in_array('invalid-input-response', $errorCodes, true)) {
            return 'Token verifikasi Cloudflare Turnstile tidak valid. Silakan muat ulang verifikasi.';
        }
        if (in_array('invalid-input-secret', $errorCodes, true) || in_array('missing-input-secret', $errorCodes, true)) {
            return 'Konfigurasi kunci keamanan Turnstile di server tidak valid. Hubungi administrator.';
        }
        if (in_array('bad-request', $errorCodes, true)) {
            return 'Permintaan verifikasi keamanan tidak valid. Silakan muat ulang halaman.';
        }

        return 'Verifikasi anti-bot Cloudflare Turnstile gagal. Silakan coba lagi.';
    }
}
