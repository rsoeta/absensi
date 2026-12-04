<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

class Home extends BaseController
{
    /**
     * Ambil data publik dasar (profil sekolah, geolocation, dan konfigurasi landing)
     * dengan column allowlist agar kredensial sensitif tidak pernah dikirim ke view.
     *
     * @return array<string, mixed>
     */
    private function getPublicLandingBase($db): array
    {
        $settApps = null;
        $geoSetting = null;
        $cfg = [];

        try {
            $settApps = $db->table('app_setting')
                ->select('nama_aplikasi, nama_sekolah, kepala_sekolah, alamat_sekolah, logo_sekolah, tema_aplikasi')
                ->where('id', 1)
                ->get()
                ->getRow();

            $geoSetting = $db->table('absen_geolocation')
                ->select('latitude, longitude')
                ->where('id', 1)
                ->get()
                ->getRow();

            $configRows = $db->table('config')
                ->select('nama_config, value')
                ->groupStart()
                    ->where('nama_config', 'banner_landing')
                    ->orLike('nama_config', 'landing_', 'after')
                ->groupEnd()
                ->get()
                ->getResult();

            foreach ($configRows as $row) {
                if (!empty($row->nama_config)) {
                    $cfg[$row->nama_config] = (string) ($row->value ?? '');
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal memuat pengaturan beranda: ' . $e->getMessage());
        }

        return [
            'sett_apps'      => $settApps,
            'geo_setting'    => $geoSetting,
            'banner_landing' => $cfg['banner_landing'] ?? '',
            'cfg'            => $cfg,
        ];
    }

    public function index(): string
    {
        $db = \Config\Database::connect();
        $data = $this->getPublicLandingBase($db);

        $groupedItems = [
            'fasilitas'       => [],
            'program'         => [],
            'ekstrakurikuler' => [],
            'berita'          => [],
        ];
        $galeri = [];

        try {
            if ($db->tableExists('landing_items')) {
                $rows = $db->table('landing_items')
                    ->select('id, kategori, judul, ringkasan, gambar, tanggal, urutan')
                    ->where('is_aktif', 'Ya')
                    ->orderBy('urutan', 'ASC')
                    ->orderBy('tanggal', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResult();

                foreach ($rows as $row) {
                    if (isset($groupedItems[$row->kategori])) {
                        $groupedItems[$row->kategori][] = $row;
                    }
                }
            }

            if ($db->tableExists('landing_galeri')) {
                $galeri = $db->table('landing_galeri')
                    ->select('id, judul, gambar, urutan')
                    ->where('is_aktif', 'Ya')
                    ->orderBy('urutan', 'ASC')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResult();
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal memuat konten landing page: ' . $e->getMessage());
        }

        $data['fasilitas'] = $groupedItems['fasilitas'];
        $data['program'] = $groupedItems['program'];
        $data['ekstrakurikuler'] = $groupedItems['ekstrakurikuler'];
        $data['berita'] = $groupedItems['berita'];
        $data['galeri'] = $galeri;

        return view('index', $data);
    }

    public function berita($id): string
    {
        $db = \Config\Database::connect();
        $berita = null;
        $beritaLainnya = [];

        try {
            if ($db->tableExists('landing_items')) {
                $berita = $db->table('landing_items')
                    ->select('id, judul, ringkasan, isi, gambar, tanggal')
                    ->where('id', (int) $id)
                    ->where('kategori', 'berita')
                    ->where('is_aktif', 'Ya')
                    ->get()
                    ->getRow();

                if ($berita) {
                    $beritaLainnya = $db->table('landing_items')
                        ->select('id, judul, ringkasan, gambar, tanggal')
                        ->where('kategori', 'berita')
                        ->where('is_aktif', 'Ya')
                        ->where('id !=', (int) $id)
                        ->orderBy('urutan', 'ASC')
                        ->orderBy('tanggal', 'DESC')
                        ->orderBy('id', 'DESC')
                        ->limit(3)
                        ->get()
                        ->getResult();
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal memuat detail berita: ' . $e->getMessage());
        }

        if (!$berita) {
            throw PageNotFoundException::forPageNotFound('Berita tidak ditemukan.');
        }

        $data = $this->getPublicLandingBase($db);
        $data['berita'] = $berita;
        $data['berita_lainnya'] = $beritaLainnya;

        return view('berita_detail', $data);
    }
}
