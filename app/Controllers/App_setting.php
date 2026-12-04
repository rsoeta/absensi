<?php

namespace App\Controllers;

class App_setting extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function update($id)
    {
        // Proteksi Halaman Khusus Admin
        if (!session()->get('userid') || session()->get('level_id') != 1) {
            return redirect()->to('/auth');
        }

        $real_id = decrypt_url($id);
        $row = $this->db->table('app_setting')->where('id', $real_id)->get()->getRow();
        $bannerRow = $this->db->table('config')->select('value')->where('nama_config', 'banner_landing')->get()->getRow();

        if ($row) {
            // Di dalam fungsi update()
            $data = [
                'button'            => 'Update',
                'sett_apps'         => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
                'action'            => base_url('app_setting/update_action'),
                'id'                => $row->id ?? 1,
                'nama_aplikasi'     => $row->nama_aplikasi ?? '',
                'kepala_sekolah'    => $row->kepala_sekolah ?? '',
                'nama_sekolah'      => $row->nama_sekolah ?? '',
                'tema_aplikasi'     => $row->tema_aplikasi ?? 'default',
                'alamat_sekolah'    => $row->alamat_sekolah ?? '',
                'logo_sekolah'      => $row->logo_sekolah ?? '',
                'banner_landing'    => $bannerRow->value ?? '',
                'wa_blast'          => $row->wa_blast ?? '',
                'token_fonnte'      => $row->token_fonnte ?? '',
                'template_notif_wa' => $row->template_notif_wa ?? '',
            ];

            // ----------------------------------------------------


            return view('app_setting/app_setting_form', $data);
        } else {
            session()->setFlashdata('error', 'Record Not Found');
            return redirect()->to('/dashboard');
        }
    }

    public function update_action()
    {
        if (!session()->get('userid') || session()->get('level_id') != 1) {
            return redirect()->to('/auth');
        }

        // Validasi Form Standar CI4
        $rules = [
            'nama_aplikasi'  => 'required',
            'nama_sekolah'   => 'required',
            'alamat_sekolah' => 'required',
            'kepala_sekolah' => 'required',
        ];

        $file = $this->request->getFile('logo_sekolah');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['logo_sekolah'] = 'uploaded[logo_sekolah]|is_image[logo_sekolah]|mime_in[logo_sekolah,image/jpg,image/jpeg,image/png,image/webp]|ext_in[logo_sekolah,jpg,jpeg,png,webp]|max_size[logo_sekolah,2048]';
        }

        $bannerFile = $this->request->getFile('banner_landing');
        if ($bannerFile && $bannerFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['banner_landing'] = 'uploaded[banner_landing]|is_image[banner_landing]|mime_in[banner_landing,image/jpg,image/jpeg,image/png,image/webp]|ext_in[banner_landing,jpg,jpeg,png,webp]|max_size[banner_landing,4096]';
        }

        if (!$this->validate($rules)) {
            session()->setFlashdata('error', 'Gagal: Pastikan semua kolom teks serta format logo (JPG/PNG/WEBP maks 2MB) dan banner (JPG/PNG/WEBP maks 4MB) valid.');
            return redirect()->back()->withInput();
        }

        $id = (int) $this->request->getPost('id');
        $row = $this->db->table('app_setting')->where('id', $id)->get()->getRow();
        if (!$row) {
            session()->setFlashdata('error', 'Record Not Found');
            return redirect()->to('/dashboard');
        }

        // Gunakan nama logo dari database (hindari manipulasi input POST logo_sekolah_lama)
        $oldLogo = !empty($row->logo_sekolah) ? basename((string) $row->logo_sekolah) : '';
        $logo_sekolah = $oldLogo !== '' ? $oldLogo : 'default.png';

        // Proses Eksekusi Upload File CI4
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $logoDir = FCPATH . 'assets/img/logo/';
            if (!is_dir($logoDir)) {
                mkdir($logoDir, 0755, true);
            }

            // Generate nama acak agar aman dari duplikasi
            $newName = $file->getRandomName();
            $file->move($logoDir, $newName);
            $logo_sekolah = $newName;

            // Hapus logo lama dari server (jangan pernah hapus default.png)
            if ($oldLogo !== '' && $oldLogo !== 'default.png' && is_file($logoDir . $oldLogo)) {
                unlink($logoDir . $oldLogo);
            }
        }

        $data = [
            'nama_aplikasi'     => $this->request->getPost('nama_aplikasi'),
            'kepala_sekolah'    => $this->request->getPost('kepala_sekolah'),
            'nama_sekolah'      => $this->request->getPost('nama_sekolah'),
            'alamat_sekolah'    => $this->request->getPost('alamat_sekolah'),
            'logo_sekolah'      => $logo_sekolah,
            'wa_blast'          => $this->request->getPost('wa_blast'),
            'token_fonnte'      => $this->request->getPost('token_fonnte'),
            'template_notif_wa' => $this->request->getPost('template_notif_wa'),
            'tema_aplikasi'     => $this->request->getPost('tema_aplikasi'),
        ];

        $this->db->table('app_setting')->where('id', $id)->update($data);

        // Proses upload & simpan banner halaman landing pada tabel config
        if ($bannerFile && $bannerFile->isValid() && !$bannerFile->hasMoved()) {
            $bannerDir = FCPATH . 'assets/img/banner/';
            if (!is_dir($bannerDir)) {
                mkdir($bannerDir, 0755, true);
            }

            $existingBanner = $this->db->table('config')->where('nama_config', 'banner_landing')->get()->getRow();
            $oldBanner = ($existingBanner && !empty($existingBanner->value))
                ? basename((string) $existingBanner->value)
                : '';

            $newBannerName = $bannerFile->getRandomName();
            $bannerFile->move($bannerDir, $newBannerName);

            if ($existingBanner) {
                $this->db->table('config')
                    ->where('id_config', $existingBanner->id_config)
                    ->update(['value' => $newBannerName]);
            } else {
                $this->db->table('config')->insert([
                    'nama_config' => 'banner_landing',
                    'value'       => $newBannerName,
                ]);
            }

            if ($oldBanner !== '' && is_file($bannerDir . $oldBanner)) {
                unlink($bannerDir . $oldBanner);
            }
        }

        session()->setFlashdata('message', 'Update Record Success');
        return redirect()->to('/app_setting/update/' . encrypt_url($id));
    }
}
