<?php

namespace App\Controllers;

class App_setting extends BaseController
{
    private const ALLOWED_HEADING_FONTS = [
        'Plus Jakarta Sans',
        'Poppins',
        'Inter',
        'Montserrat',
        'Outfit',
        'Nunito',
        'Merriweather',
        'Amiri',
    ];

    private const ALLOWED_BODY_FONTS = [
        'Inter',
        'Plus Jakarta Sans',
        'Poppins',
        'Roboto',
        'Open Sans',
        'Nunito',
        'Lato',
    ];

    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function upsertConfig(string $namaConfig, string $value): void
    {
        $existing = $this->db->table('config')->where('nama_config', $namaConfig)->get()->getRow();
        if ($existing) {
            $this->db->table('config')
                ->where('id_config', $existing->id_config)
                ->update(['value' => $value]);
        } else {
            $this->db->table('config')->insert([
                'nama_config' => $namaConfig,
                'value'       => $value,
            ]);
        }
    }

    private function maskSecretToken(string $token): string
    {
        if ($token === '') {
            return '';
        }

        if (strlen($token) >= 8) {
            return substr($token, 0, 2) . '••••••••' . substr($token, -4);
        }

        return '••••••••';
    }

    /**
     * Validasi file gambar berdasarkan konten biner asli (getimagesize) agar
     * gambar valid dari WA/browser/Canva tidak gagal hanya karena mismatch ekstensi.
     *
     * @return array{ok: bool, ext: ?string, error?: string}
     */
    private function validateImageUpload($file, int $maxKb, string $label): array
    {
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'ext' => null];
        }

        $err = $file->getError();
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            $maxIni = ini_get('upload_max_filesize') ?: '2M';
            return ['ok' => false, 'ext' => null, 'error' => "{$label}: Ukuran file melebihi batas upload server PHP ({$maxIni})."];
        }

        if (!$file->isValid()) {
            return ['ok' => false, 'ext' => null, 'error' => "{$label}: " . $file->getErrorString()];
        }

        if ($file->getSize() > $maxKb * 1024) {
            $maxMb = round($maxKb / 1024, 1);
            return ['ok' => false, 'ext' => null, 'error' => "{$label}: Ukuran file maksimal {$maxMb} MB."];
        }

        $tmpPath = $file->getTempName();
        $imgInfo = ($tmpPath !== '' && is_file($tmpPath)) ? @getimagesize($tmpPath) : false;
        $allowedTypes = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_WEBP => 'webp',
            IMAGETYPE_GIF  => 'gif',
        ];

        if ($imgInfo === false || !isset($allowedTypes[$imgInfo[2]])) {
            return ['ok' => false, 'ext' => null, 'error' => "{$label}: File harus berupa gambar valid (JPG, PNG, WEBP, atau GIF)."];
        }

        return ['ok' => true, 'ext' => $allowedTypes[$imgInfo[2]]];
    }

    public function update($id)
    {
        // Proteksi Halaman Khusus Admin
        if (!session()->get('userid') || session()->get('level_id') != 1) {
            return redirect()->to('/auth');
        }

        $real_id = decrypt_url($id);
        $row = $this->db->table('app_setting')->where('id', $real_id)->get()->getRow();
        $configRows = $this->db->table('config')
            ->select('nama_config, value')
            ->whereIn('nama_config', ['banner_landing', 'app_font_heading', 'app_font_body', 'app_font_size'])
            ->get()
            ->getResultArray();
        $configMap = [];
        foreach ($configRows as $cfg) {
            $configMap[$cfg['nama_config']] = $cfg['value'];
        }

        $fontHeading = $configMap['app_font_heading'] ?? 'Plus Jakarta Sans';
        if (!in_array($fontHeading, self::ALLOWED_HEADING_FONTS, true)) {
            $fontHeading = 'Plus Jakarta Sans';
        }

        $fontBody = $configMap['app_font_body'] ?? 'Inter';
        if (!in_array($fontBody, self::ALLOWED_BODY_FONTS, true)) {
            $fontBody = 'Inter';
        }

        $fontSize = isset($configMap['app_font_size']) && is_numeric($configMap['app_font_size'])
            ? max(12, min(18, (int) $configMap['app_font_size']))
            : 14;

        if ($row) {
            $rawToken = trim((string) ($row->token_fonnte ?? ''));

            // Di dalam fungsi update()
            $data = [
                'button'              => 'Update',
                'sett_apps'           => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
                'action'              => base_url('app_setting/update_action'),
                'id'                  => $row->id ?? 1,
                'nama_aplikasi'       => $row->nama_aplikasi ?? '',
                'kepala_sekolah'      => $row->kepala_sekolah ?? '',
                'nama_sekolah'        => $row->nama_sekolah ?? '',
                'tema_aplikasi'       => $row->tema_aplikasi ?? 'default',
                'alamat_sekolah'      => $row->alamat_sekolah ?? '',
                'logo_sekolah'        => $row->logo_sekolah ?? '',
                'banner_landing'      => $configMap['banner_landing'] ?? '',
                'app_font_heading'    => $fontHeading,
                'app_font_body'       => $fontBody,
                'app_font_size'       => $fontSize,
                'wa_blast'            => $row->wa_blast ?? '',
                'has_token_fonnte'    => $rawToken !== '',
                'token_fonnte_masked' => $this->maskSecretToken($rawToken),
                'template_notif_wa'   => $row->template_notif_wa ?? '',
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

        if (!$this->validate($rules)) {
            session()->setFlashdata('error', 'Gagal: ' . implode(' | ', $this->validator->getErrors()));
            return redirect()->back()->withInput();
        }

        $file = $this->request->getFile('logo_sekolah');
        $logoCheck = $this->validateImageUpload($file, 4096, 'Logo Sekolah');
        if (!$logoCheck['ok']) {
            session()->setFlashdata('error', $logoCheck['error']);
            return redirect()->back()->withInput();
        }

        $bannerFile = $this->request->getFile('banner_landing');
        $bannerCheck = $this->validateImageUpload($bannerFile, 4096, 'Banner Halaman Landing');
        if (!$bannerCheck['ok']) {
            session()->setFlashdata('error', $bannerCheck['error']);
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

        // Proses Eksekusi Upload File Logo
        if ($logoCheck['ext'] !== null && $file && $file->isValid() && !$file->hasMoved()) {
            $logoDir = FCPATH . 'assets/img/logo/';
            if (!is_dir($logoDir)) {
                mkdir($logoDir, 0755, true);
            }

            // Generate nama acak dengan ekstensi sesuai format gambar terverifikasi
            $newName = time() . '_' . bin2hex(random_bytes(10)) . '.' . $logoCheck['ext'];
            $file->move($logoDir, $newName);
            $logo_sekolah = $newName;

            // Hapus logo lama dari server (jangan pernah hapus default.png)
            if ($oldLogo !== '' && $oldLogo !== 'default.png' && is_file($logoDir . $oldLogo)) {
                unlink($logoDir . $oldLogo);
            }
        }

        $clearToken  = $this->request->getPost('clear_token_fonnte') === '1';
        $postedToken = trim((string) ($this->request->getPost('token_fonnte') ?? ''));
        if ($clearToken) {
            $tokenFonnteToSave = '';
        } elseif ($postedToken !== '') {
            $tokenFonnteToSave = $postedToken;
        } else {
            $tokenFonnteToSave = (string) ($row->token_fonnte ?? '');
        }

        $data = [
            'nama_aplikasi'     => $this->request->getPost('nama_aplikasi'),
            'kepala_sekolah'    => $this->request->getPost('kepala_sekolah'),
            'nama_sekolah'      => $this->request->getPost('nama_sekolah'),
            'alamat_sekolah'    => $this->request->getPost('alamat_sekolah'),
            'logo_sekolah'      => $logo_sekolah,
            'wa_blast'          => $this->request->getPost('wa_blast'),
            'token_fonnte'      => $tokenFonnteToSave,
            'template_notif_wa' => $this->request->getPost('template_notif_wa'),
            'tema_aplikasi'     => $this->request->getPost('tema_aplikasi'),
        ];

        $this->db->table('app_setting')->where('id', $id)->update($data);

        // Simpan pengaturan custom font & ukuran font dasar pada tabel config
        $postedHeading = trim((string) $this->request->getPost('app_font_heading'));
        $postedBody    = trim((string) $this->request->getPost('app_font_body'));
        $postedSize    = (int) $this->request->getPost('app_font_size');

        $safeHeading = in_array($postedHeading, self::ALLOWED_HEADING_FONTS, true)
            ? $postedHeading
            : 'Plus Jakarta Sans';
        $safeBody = in_array($postedBody, self::ALLOWED_BODY_FONTS, true)
            ? $postedBody
            : 'Inter';
        $safeSize = ($postedSize >= 12 && $postedSize <= 18) ? $postedSize : 14;

        $this->upsertConfig('app_font_heading', $safeHeading);
        $this->upsertConfig('app_font_body', $safeBody);
        $this->upsertConfig('app_font_size', (string) $safeSize);

        // Proses upload & simpan banner halaman landing pada tabel config
        if ($bannerCheck['ext'] !== null && $bannerFile && $bannerFile->isValid() && !$bannerFile->hasMoved()) {
            $bannerDir = FCPATH . 'assets/img/banner/';
            if (!is_dir($bannerDir)) {
                mkdir($bannerDir, 0755, true);
            }

            $existingBanner = $this->db->table('config')->where('nama_config', 'banner_landing')->get()->getRow();
            $oldBanner = ($existingBanner && !empty($existingBanner->value))
                ? basename((string) $existingBanner->value)
                : '';

            $newBannerName = time() . '_' . bin2hex(random_bytes(10)) . '.' . $bannerCheck['ext'];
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
