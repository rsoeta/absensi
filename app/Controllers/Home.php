<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        $settApps = null;
        $geoSetting = null;
        $bannerLanding = '';

        try {
            $db = \Config\Database::connect();

            // Hanya ambil kolom publik yang aman (jangan ekspos token_fonnte / kredensial lain)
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

            $bannerRow = $db->table('config')
                ->select('value')
                ->where('nama_config', 'banner_landing')
                ->get()
                ->getRow();
            $bannerLanding = $bannerRow->value ?? '';
        } catch (\Throwable $e) {
            log_message('error', 'Gagal memuat pengaturan beranda: ' . $e->getMessage());
        }

        return view('index', [
            'sett_apps'      => $settApps,
            'geo_setting'    => $geoSetting,
            'banner_landing' => $bannerLanding,
        ]);
    }
}
