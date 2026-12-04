<?php

namespace App\Controllers;

class Landing_page extends BaseController
{
    protected $db;

    /** @var list<string> */
    private const ALLOWED_TABS = ['profil', 'fasilitas', 'program', 'ekstrakurikuler', 'galeri', 'berita'];

    /** @var list<string> */
    private const ITEM_CATEGORIES = ['fasilitas', 'program', 'ekstrakurikuler', 'berita'];

    /** @var list<string> */
    private const SECTION_TOGGLES = [
        'landing_show_sejarah',
        'landing_show_fasilitas',
        'landing_show_program',
        'landing_show_ekstrakurikuler',
        'landing_show_galeri',
        'landing_show_berita',
        'landing_show_kontak',
    ];

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function checkAdmin()
    {
        if (!session()->get('userid') || session()->get('level_id') != 1) {
            return redirect()->to('/auth');
        }

        return null;
    }

    /**
     * Pastikan tabel landing_items & landing_galeri tersedia di database.
     */
    private function ensureTablesExist(): void
    {
        try {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `landing_items` (
                    `id` int NOT NULL AUTO_INCREMENT,
                    `kategori` enum('fasilitas','program','ekstrakurikuler','berita') NOT NULL,
                    `judul` varchar(200) NOT NULL,
                    `ringkasan` text,
                    `isi` longtext,
                    `gambar` varchar(255) DEFAULT NULL,
                    `tanggal` date DEFAULT NULL,
                    `urutan` int NOT NULL DEFAULT '0',
                    `is_aktif` enum('Ya','Tidak') NOT NULL DEFAULT 'Ya',
                    `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_landing_items_kategori_aktif` (`kategori`, `is_aktif`, `urutan`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");

            $this->db->query("
                CREATE TABLE IF NOT EXISTS `landing_galeri` (
                    `id` int NOT NULL AUTO_INCREMENT,
                    `judul` varchar(150) NOT NULL,
                    `gambar` varchar(255) NOT NULL,
                    `urutan` int NOT NULL DEFAULT '0',
                    `is_aktif` enum('Ya','Tidak') NOT NULL DEFAULT 'Ya',
                    `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_landing_galeri_aktif` (`is_aktif`, `urutan`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
        } catch (\Throwable $e) {
            log_message('error', 'Gagal membuat tabel landing page: ' . $e->getMessage());
        }
    }

    private function upsertConfig(string $key, string $value): void
    {
        $existing = $this->db->table('config')->where('nama_config', $key)->get()->getRow();
        if ($existing) {
            $this->db->table('config')
                ->where('id_config', $existing->id_config)
                ->update(['value' => $value]);
        } else {
            $this->db->table('config')->insert([
                'nama_config' => $key,
                'value'       => $value,
            ]);
        }
    }

    /**
     * Ambil map pengaturan landing dari tabel config.
     *
     * @return array<string, string>
     */
    private function getConfigMap(): array
    {
        $map = [];
        $rows = $this->db->table('config')
            ->groupStart()
                ->where('nama_config', 'banner_landing')
                ->orLike('nama_config', 'landing_', 'after')
            ->groupEnd()
            ->get()
            ->getResult();

        foreach ($rows as $row) {
            if (!empty($row->nama_config)) {
                $map[$row->nama_config] = (string) ($row->value ?? '');
            }
        }

        return $map;
    }

    private function sanitizeHexColor(?string $color, string $default): string
    {
        $color = trim((string) $color);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtolower($color) : $default;
    }

    private function sanitizeHttpUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $url : null;
    }

    private function deleteAssetFile(string $subDir, ?string $fileName): void
    {
        $baseName = !empty($fileName) ? basename((string) $fileName) : '';
        if ($baseName === '') {
            return;
        }

        $fullPath = FCPATH . 'assets/img/' . trim($subDir, '/') . '/' . $baseName;
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    /**
     * Validasi file gambar berdasarkan konten biner asli (getimagesize).
     *
     * @return array{ok: bool, ext: ?string, error?: string}
     */
    private function validateImageUpload($file, int $maxKb, string $label, bool $required = false): array
    {
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                return ['ok' => false, 'ext' => null, 'error' => "{$label}: File gambar wajib diunggah."];
            }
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

    private function moveUploadedImage($file, string $subDir, string $verifiedExt): string
    {
        $targetDir = FCPATH . 'assets/img/' . trim($subDir, '/') . '/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $newName = time() . '_' . bin2hex(random_bytes(10)) . '.' . $verifiedExt;
        $file->move($targetDir, $newName);

        return $newName;
    }

    public function index()
    {
        if ($redirect = $this->checkAdmin()) {
            return $redirect;
        }

        $this->ensureTablesExist();

        $tab = (string) ($this->request->getGet('tab') ?? 'profil');
        if (!in_array($tab, self::ALLOWED_TABS, true)) {
            $tab = 'profil';
        }

        $counts = [
            'fasilitas'       => 0,
            'program'         => 0,
            'ekstrakurikuler' => 0,
            'berita'          => 0,
            'galeri'          => 0,
        ];

        $countRows = $this->db->table('landing_items')
            ->select('kategori, COUNT(*) AS total')
            ->groupBy('kategori')
            ->get()
            ->getResult();
        foreach ($countRows as $cr) {
            if (isset($counts[$cr->kategori])) {
                $counts[$cr->kategori] = (int) $cr->total;
            }
        }
        $counts['galeri'] = (int) $this->db->table('landing_galeri')->countAllResults();

        $items = [];
        if (in_array($tab, self::ITEM_CATEGORIES, true)) {
            $builder = $this->db->table('landing_items')->where('kategori', $tab);
            if ($tab === 'berita') {
                $builder->orderBy('urutan', 'ASC')->orderBy('tanggal', 'DESC')->orderBy('id', 'DESC');
            } else {
                $builder->orderBy('urutan', 'ASC')->orderBy('id', 'DESC');
            }
            $items = $builder->get()->getResult();
        }

        $galeri = [];
        if ($tab === 'galeri') {
            $galeri = $this->db->table('landing_galeri')
                ->orderBy('urutan', 'ASC')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResult();
        }

        $editItem = null;
        $editItemId = (int) ($this->request->getGet('edit_item') ?? 0);
        if ($editItemId > 0) {
            $editItem = $this->db->table('landing_items')->where('id', $editItemId)->get()->getRow();
        }

        $editGaleri = null;
        $editGaleriId = (int) ($this->request->getGet('edit_galeri') ?? 0);
        if ($editGaleriId > 0) {
            $editGaleri = $this->db->table('landing_galeri')->where('id', $editGaleriId)->get()->getRow();
        }

        return view('landing_page/index', [
            'sett_apps'   => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
            'tab'         => $tab,
            'cfg'         => $this->getConfigMap(),
            'counts'      => $counts,
            'items'       => $items,
            'galeri'      => $galeri,
            'editItem'    => $editItem,
            'editGaleri'  => $editGaleri,
        ]);
    }

    public function save_profil()
    {
        if ($redirect = $this->checkAdmin()) {
            return $redirect;
        }

        $this->ensureTablesExist();

        $rules = [
            'landing_tagline' => 'permit_empty|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            session()->setFlashdata('error', 'Gagal menyimpan profil: ' . implode(' | ', $this->validator->getErrors()));
            return redirect()->to('/landing_page?tab=profil')->withInput();
        }

        $bannerFile = $this->request->getFile('banner_landing');
        $bannerCheck = $this->validateImageUpload($bannerFile, 4096, 'Banner Halaman Landing');
        if (!$bannerCheck['ok']) {
            session()->setFlashdata('error', $bannerCheck['error']);
            return redirect()->to('/landing_page?tab=profil')->withInput();
        }

        $email = trim((string) $this->request->getPost('landing_email'));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            session()->setFlashdata('error', 'Format email publik tidak valid.');
            return redirect()->to('/landing_page?tab=profil')->withInput();
        }

        $socialFields = ['landing_instagram', 'landing_facebook', 'landing_youtube'];
        $socialValues = [];
        foreach ($socialFields as $field) {
            $sanitized = $this->sanitizeHttpUrl($this->request->getPost($field));
            if ($sanitized === null) {
                session()->setFlashdata('error', 'URL media sosial harus diawali http:// atau https://.');
                return redirect()->to('/landing_page?tab=profil')->withInput();
            }
            $socialValues[$field] = $sanitized;
        }

        $waDigits = preg_replace('/\D+/', '', (string) $this->request->getPost('landing_wa'));

        $this->upsertConfig('landing_tagline', trim((string) $this->request->getPost('landing_tagline')));
        $this->upsertConfig('landing_sejarah', trim((string) $this->request->getPost('landing_sejarah')));
        $this->upsertConfig('landing_warna_utama', $this->sanitizeHexColor($this->request->getPost('landing_warna_utama'), '#003366'));
        $this->upsertConfig('landing_warna_aksen', $this->sanitizeHexColor($this->request->getPost('landing_warna_aksen'), '#ffd700'));
        $this->upsertConfig('landing_wa', $waDigits);
        $this->upsertConfig('landing_email', $email);

        foreach ($socialValues as $key => $val) {
            $this->upsertConfig($key, $val);
        }

        foreach (self::SECTION_TOGGLES as $toggleKey) {
            $val = ($this->request->getPost($toggleKey) === 'Tidak') ? 'Tidak' : 'Ya';
            $this->upsertConfig($toggleKey, $val);
        }

        if ($bannerCheck['ext'] !== null && $bannerFile && $bannerFile->isValid() && !$bannerFile->hasMoved()) {
            $existingBanner = $this->db->table('config')->where('nama_config', 'banner_landing')->get()->getRow();
            $oldBanner = $existingBanner->value ?? '';

            $newBanner = $this->moveUploadedImage($bannerFile, 'banner', $bannerCheck['ext']);
            $this->upsertConfig('banner_landing', $newBanner);
            $this->deleteAssetFile('banner', $oldBanner);
        }

        session()->setFlashdata('message', 'Pengaturan profil, warna tema, dan visibilitas landing page berhasil disimpan.');
        return redirect()->to('/landing_page?tab=profil');
    }

    public function save_item()
    {
        if ($redirect = $this->checkAdmin()) {
            return $redirect;
        }

        $this->ensureTablesExist();

        $kategori = (string) $this->request->getPost('kategori');
        if (!in_array($kategori, self::ITEM_CATEGORIES, true)) {
            session()->setFlashdata('error', 'Kategori konten tidak valid.');
            return redirect()->to('/landing_page?tab=profil');
        }

        $rules = [
            'judul' => 'required|max_length[200]',
        ];

        if (!$this->validate($rules)) {
            session()->setFlashdata('error', 'Gagal menyimpan data: judul wajib diisi (maks 200 karakter).');
            return redirect()->to('/landing_page?tab=' . $kategori)->withInput();
        }

        $gambarFile = $this->request->getFile('gambar');
        $imgCheck = ['ok' => true, 'ext' => null];
        if ($kategori === 'berita') {
            $imgCheck = $this->validateImageUpload($gambarFile, 4096, 'Thumbnail Berita');
            if (!$imgCheck['ok']) {
                session()->setFlashdata('error', $imgCheck['error']);
                return redirect()->to('/landing_page?tab=' . $kategori)->withInput();
            }
        }

        $id = (int) $this->request->getPost('id');
        $existing = null;
        if ($id > 0) {
            $existing = $this->db->table('landing_items')->where('id', $id)->get()->getRow();
            if (!$existing) {
                session()->setFlashdata('error', 'Data konten tidak ditemukan.');
                return redirect()->to('/landing_page?tab=' . $kategori);
            }
        }

        $gambarName = $existing ? ($existing->gambar ?? null) : null;
        if ($kategori === 'berita' && $imgCheck['ext'] !== null && $gambarFile && $gambarFile->isValid() && !$gambarFile->hasMoved()) {
            $oldImage = $existing->gambar ?? '';
            $gambarName = $this->moveUploadedImage($gambarFile, 'landing', $imgCheck['ext']);
            $this->deleteAssetFile('landing', $oldImage);
        }

        $tanggal = trim((string) $this->request->getPost('tanggal'));
        if ($kategori === 'berita') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
                $tanggal = date('Y-m-d');
            }
        } else {
            $tanggal = null;
        }

        $payload = [
            'kategori'  => $kategori,
            'judul'     => trim((string) $this->request->getPost('judul')),
            'ringkasan' => trim((string) $this->request->getPost('ringkasan')),
            'isi'       => ($kategori === 'berita') ? trim((string) $this->request->getPost('isi')) : null,
            'gambar'    => $gambarName,
            'tanggal'   => $tanggal,
            'urutan'    => (int) $this->request->getPost('urutan'),
            'is_aktif'  => ($this->request->getPost('is_aktif') === 'Tidak') ? 'Tidak' : 'Ya',
        ];

        if ($existing) {
            $this->db->table('landing_items')->where('id', $id)->update($payload);
            session()->setFlashdata('message', 'Data ' . ucfirst($kategori) . ' berhasil diperbarui.');
        } else {
            $this->db->table('landing_items')->insert($payload);
            session()->setFlashdata('message', 'Data ' . ucfirst($kategori) . ' berhasil ditambahkan.');
        }

        return redirect()->to('/landing_page?tab=' . $kategori);
    }

    public function delete_item($id)
    {
        if ($redirect = $this->checkAdmin()) {
            return $redirect;
        }

        $this->ensureTablesExist();

        $item = $this->db->table('landing_items')->where('id', (int) $id)->get()->getRow();
        if (!$item) {
            session()->setFlashdata('error', 'Data tidak ditemukan.');
            return redirect()->to('/landing_page?tab=profil');
        }

        $tab = in_array($item->kategori, self::ITEM_CATEGORIES, true) ? $item->kategori : 'profil';
        $this->deleteAssetFile('landing', $item->gambar ?? '');
        $this->db->table('landing_items')->where('id', (int) $id)->delete();

        session()->setFlashdata('message', 'Data ' . ucfirst($tab) . ' berhasil dihapus.');
        return redirect()->to('/landing_page?tab=' . $tab);
    }

    public function save_galeri()
    {
        if ($redirect = $this->checkAdmin()) {
            return $redirect;
        }

        $this->ensureTablesExist();

        $id = (int) $this->request->getPost('id');
        $existing = null;
        if ($id > 0) {
            $existing = $this->db->table('landing_galeri')->where('id', $id)->get()->getRow();
            if (!$existing) {
                session()->setFlashdata('error', 'Foto galeri tidak ditemukan.');
                return redirect()->to('/landing_page?tab=galeri');
            }
        }

        $rules = [
            'judul' => 'required|max_length[150]',
        ];

        if (!$this->validate($rules)) {
            session()->setFlashdata('error', 'Gagal menyimpan galeri: judul wajib diisi (maks 150 karakter).');
            return redirect()->to('/landing_page?tab=galeri')->withInput();
        }

        $gambarFile = $this->request->getFile('gambar');
        $imgCheck = $this->validateImageUpload($gambarFile, 4096, 'Foto Galeri', !$existing);
        if (!$imgCheck['ok']) {
            session()->setFlashdata('error', $imgCheck['error']);
            return redirect()->to('/landing_page?tab=galeri')->withInput();
        }

        $gambarName = $existing ? $existing->gambar : '';
        if ($imgCheck['ext'] !== null && $gambarFile && $gambarFile->isValid() && !$gambarFile->hasMoved()) {
            $oldImage = $existing->gambar ?? '';
            $gambarName = $this->moveUploadedImage($gambarFile, 'landing', $imgCheck['ext']);
            $this->deleteAssetFile('landing', $oldImage);
        }

        $payload = [
            'judul'    => trim((string) $this->request->getPost('judul')),
            'gambar'   => $gambarName,
            'urutan'   => (int) $this->request->getPost('urutan'),
            'is_aktif' => ($this->request->getPost('is_aktif') === 'Tidak') ? 'Tidak' : 'Ya',
        ];

        if ($existing) {
            $this->db->table('landing_galeri')->where('id', $id)->update($payload);
            session()->setFlashdata('message', 'Foto galeri berhasil diperbarui.');
        } else {
            $this->db->table('landing_galeri')->insert($payload);
            session()->setFlashdata('message', 'Foto galeri berhasil ditambahkan.');
        }

        return redirect()->to('/landing_page?tab=galeri');
    }

    public function delete_galeri($id)
    {
        if ($redirect = $this->checkAdmin()) {
            return $redirect;
        }

        $this->ensureTablesExist();

        $foto = $this->db->table('landing_galeri')->where('id', (int) $id)->get()->getRow();
        if (!$foto) {
            session()->setFlashdata('error', 'Foto galeri tidak ditemukan.');
            return redirect()->to('/landing_page?tab=galeri');
        }

        $this->deleteAssetFile('landing', $foto->gambar ?? '');
        $this->db->table('landing_galeri')->where('id', (int) $id)->delete();

        session()->setFlashdata('message', 'Foto galeri berhasil dihapus.');
        return redirect()->to('/landing_page?tab=galeri');
    }
}
