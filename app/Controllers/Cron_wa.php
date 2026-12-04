<?php

namespace App\Controllers;

class Cron_wa extends BaseController
{
    private function normalizeWaPhone(?string $phone): string
    {
        $clean = preg_replace('/[^0-9]/', '', (string) $phone);
        if ($clean === '') {
            return '';
        }
        if (strpos($clean, '0') === 0) {
            $clean = '62' . substr($clean, 1);
        } elseif (strpos($clean, '8') === 0) {
            $clean = '62' . $clean;
        }
        return $clean;
    }

    public function process()
    {
        $db = \Config\Database::connect();

        // Mengambil token Fonnte dinamis dari database app_setting
        $setting = $db->table('app_setting')->where('id', 1)->get()->getRow();
        if (!$setting || ($setting->wa_blast ?? '') !== 'Aktif') {
            return "WA Blast sedang nonaktif di pengaturan aplikasi.";
        }

        $token_fonnte = trim((string) ($setting->token_fonnte ?? ''));

        // Cegah eksekusi jika token kosong
        if ($token_fonnte === '') {
            return "Gagal: Token Fonnte belum dikonfigurasi di pengaturan aplikasi.";
        }

        $lockDir = WRITEPATH . 'cache/';
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0755, true);
        }
        $lockFp = @fopen($lockDir . 'wa_queue.lock', 'c+');
        if ($lockFp && !@flock($lockFp, LOCK_EX | LOCK_NB)) {
            @fclose($lockFp);
            return "Antrean WhatsApp sedang diproses proses lain.";
        }

        try {
            // ========================================================
            // AMBIL MAKSIMAL 5 PESAN (Ideal untuk Cronjob 1 Menit)
            // ========================================================
            $antrean = $db->table('tabel_antrean_wa')->where('status', 'pending')->orderBy('id', 'ASC')->limit(5)->get()->getResult();

            if (empty($antrean)) {
                return "Tidak ada antrean pesan WhatsApp.";
            }

            $sentCount   = 0;
            $failedCount = 0;

            foreach ($antrean as $index => $data) {
                $targetPhone = $this->normalizeWaPhone($data->no_hp ?? '');
                if (strlen($targetPhone) < 9) {
                    $db->table('tabel_antrean_wa')->where('id', $data->id)->update(['status' => 'gagal']);
                    $failedCount++;
                    continue;
                }

                $curl = curl_init();
                curl_setopt_array($curl, [
                    CURLOPT_URL            => 'https://api.fonnte.com/send',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING       => '',
                    CURLOPT_MAXREDIRS      => 10,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT        => 15,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST  => 'POST',
                    CURLOPT_POSTFIELDS     => [
                        'target'      => $targetPhone,
                        'message'     => $data->pesan,
                        'countryCode' => '62',
                    ],
                    CURLOPT_HTTPHEADER     => [
                        'Authorization: ' . $token_fonnte,
                    ],
                ]);

                $response = curl_exec($curl);
                $curlErr  = curl_error($curl);
                $httpcode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
                curl_close($curl);

                $decoded = is_string($response) ? json_decode($response, true) : null;
                $isOk    = ($curlErr === '' && $httpcode === 200 && is_array($decoded) && !empty($decoded['status']));

                $status_update = $isOk ? 'terkirim' : 'gagal';
                $db->table('tabel_antrean_wa')->where('id', $data->id)->update(['status' => $status_update]);

                if ($isOk) {
                    $sentCount++;
                } else {
                    $failedCount++;
                    log_message('warning', sprintf(
                        'Cron_wa gagal kirim WA ke %s (HTTP %d, err=%s, resp=%s)',
                        $targetPhone,
                        $httpcode,
                        $curlErr,
                        is_string($response) ? $response : ''
                    ));
                }

                // ========================================================
                // JEDA ACAK 5 - 10 DETIK ANTAR PESAN (Anti-Blokir)
                // ========================================================
                if ($index < count($antrean) - 1) {
                    sleep(rand(5, 10));
                }
            }

            return "Selesai memproses " . count($antrean) . " pesan (Terkirim: {$sentCount}, Gagal: {$failedCount}).";
        } finally {
            if ($lockFp) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }
}
