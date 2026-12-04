<?php

namespace App\Controllers;

class Siswa extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        date_default_timezone_set('Asia/Jakarta');
    }

    protected function checkAuth()
    {
        if (!session()->get('userid') || session()->get('level_id') != 1) {
            header('Location: ' . base_url('auth'));
            exit;
        }
    }

    public function index()
    {
        $this->checkAuth();
        $data = [
            'kelas_data' => $this->db->table('kelas')->get()->getResult(),
            'sett_apps'  => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
        ];
        return view('siswa/siswa_list', $data);
    }

    public function daftar_siswa()
    {
        $this->checkAuth();
        $kelas_id = $this->request->getGet('kelas_id');

        $data = [
            // Tambahkan perintah select() dan join() ke tabel kelas
            'siswa_data' => $this->db->table('siswa')
                ->select('siswa.*, kelas.nama_kelas')
                ->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left')
                ->where('siswa.kelas_id', $kelas_id)
                ->get()->getResult(),
            'kelas_id'   => $kelas_id,
            'kelas'      => $this->db->table('kelas')->get()->getResult(),
            'sett_apps'  => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
        ];

        return view('siswa/daftar_siswa', $data);
    }

    public function create()
    {
        $this->checkAuth();
        $data = [
            'button'           => 'Create',
            'kelas'            => $this->db->table('kelas')->get()->getResult(),
            'sett_apps'        => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
            'action'           => base_url('siswa/create_action'),
            'siswa_id'         => '',
            'nisn' => '',
            'nama_siswa' => '',
            'jk_kelamin' => '',
            'kelas_id'         => '',
            'alamat' => '',
            'tempat_lahir' => '',
            'tanggal_lahir' => '',
            'nama_wali_siswa'  => '',
            'no_hp_wali_siswa' => '',
            'photo' => '',
            'password' => '',
            'agama' => '',
            'nik' => '',
            'penerima_pip' => '',
            'asal_sekolah' => '',
            'no_wa_siswa' => '',
            'hobi' => '',
            'email' => '',
            'nama_ayah' => '',
            'pekerjaan_ayah' => '',
            'nama_ibu' => '',
            'pekerjaan_ibu' => '',
            'penerima_kps' => '',
            'nisn_lama' => ''
        ];
        return view('siswa/siswa_form', $data);
    }

    public function create_action()
    {
        $this->checkAuth();

        $rules = [
            'nisn' => 'required|is_unique[siswa.nisn]|is_unique[user.username]',
            'nama_siswa' => 'required',
            'password' => 'required'
        ];

        if (!$this->validate($rules)) {
            session()->setFlashdata('error', 'Validasi gagal, pastikan NISN unik.');
            return redirect()->to('/siswa/create');
        }

        $nisn = $this->request->getPost('nisn');
        $nama_siswa = $this->request->getPost('nama_siswa');
        $kelas_id = $this->request->getPost('kelas_id');

        $this->db->table('user')->insert([
            'password' => sha1($this->request->getPost('password')),
            'username' => $nisn,
            'level_id' => 4
        ]);

        $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $nama_siswa);
        $image_name = $nisn . '_' . $safeNama . '.png';
        $qrDir = FCPATH . 'assets/img/qr/siswa/';
        if (!is_dir($qrDir)) {
            mkdir($qrDir, 0755, true);
        }
        $qrData = @file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=' . urlencode($nisn));
        if ($qrData !== false) {
            file_put_contents($qrDir . $image_name, $qrData);
        }

        $photoName = 'default.png';
        $file = $this->request->getFile('photo');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $photoDir = FCPATH . 'assets/img/siswa/';
            if (!is_dir($photoDir)) {
                mkdir($photoDir, 0755, true);
            }
            $photoName = $file->getRandomName();
            $file->move($photoDir, $photoName);
        }

        $this->db->table('siswa')->insert([
            'nisn'             => $nisn,
            'nama_siswa'       => $nama_siswa,
            'jk_kelamin'       => $this->request->getPost('jk_kelamin'),
            'kelas_id'         => $kelas_id,
            'alamat'           => $this->request->getPost('alamat'),
            'tempat_lahir'     => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir'    => $this->request->getPost('tanggal_lahir'),
            'nama_wali_siswa'  => $this->request->getPost('nama_wali_siswa'),
            'no_hp_wali_siswa' => $this->request->getPost('no_hp_wali_siswa'),
            'agama'            => $this->request->getPost('agama'),
            'nik'              => $this->request->getPost('nik'),
            'penerima_pip'     => $this->request->getPost('penerima_pip'),
            'asal_sekolah'     => $this->request->getPost('asal_sekolah'),
            'no_wa_siswa'      => $this->request->getPost('no_wa_siswa'),
            'hobi'             => $this->request->getPost('hobi'),
            'email'            => $this->request->getPost('email'),
            'nama_ayah'        => $this->request->getPost('nama_ayah'),
            'pekerjaan_ayah'   => $this->request->getPost('pekerjaan_ayah'),
            'nama_ibu'         => $this->request->getPost('nama_ibu'),
            'pekerjaan_ibu'    => $this->request->getPost('pekerjaan_ibu'),
            'penerima_kps'     => $this->request->getPost('penerima_kps'),
            'photo'            => $photoName,
            'qr_code'          => $image_name,
        ]);

        if ($this->request->getPost('notif') == 'Ya') {
            $this->db->table('notif_siswa')->insert([
                'nama_siswa'  => $nama_siswa,
                'kelas'       => $kelas_id,
                'deksripsi'   => 'ditambahkan',
                'status_baca' => 'Belum Terbaca',
                'tanggal'     => date('Y-m-d H:i:s'),
            ]);
        }

        session()->setFlashdata('message', 'Create Record Success');
        return redirect()->to('/siswa/daftar_siswa?kelas_id=' . $kelas_id);
    }

    public function update($id)
    {
        $this->checkAuth();
        $row = $this->db->table('siswa')->where('siswa_id', decrypt_url($id))->get()->getRow();

        if ($row) {
            $data = [
                'button'           => 'Update',
                'kelas'            => $this->db->table('kelas')->get()->getResult(),
                'sett_apps'        => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
                'action'           => base_url('siswa/update_action'),
                'siswa_id'         => $row->siswa_id,
                'nisn'             => $row->nisn,
                'nisn_lama'        => $row->nisn,
                'nama_siswa'       => $row->nama_siswa,
                'jk_kelamin'       => $row->jk_kelamin,
                'kelas_id'         => $row->kelas_id,
                'alamat'           => $row->alamat,
                'tempat_lahir'     => $row->tempat_lahir,
                'tanggal_lahir'    => $row->tanggal_lahir,
                'nama_wali_siswa'  => $row->nama_wali_siswa,
                'no_hp_wali_siswa' => $row->no_hp_wali_siswa,
                'agama'            => $row->agama,
                'nik'              => $row->nik,
                'penerima_pip'     => $row->penerima_pip,
                'asal_sekolah'     => $row->asal_sekolah,
                'no_wa_siswa'      => $row->no_wa_siswa,
                'hobi'             => $row->hobi,
                'email'            => $row->email,
                'nama_ayah'        => $row->nama_ayah,
                'pekerjaan_ayah'   => $row->pekerjaan_ayah,
                'nama_ibu'         => $row->nama_ibu,
                'pekerjaan_ibu'    => $row->pekerjaan_ibu,
                'penerima_kps'     => $row->penerima_kps,
                'photo'            => $row->photo ?: 'default.png',
            ];
            return view('siswa/siswa_form', $data);
        }
        return redirect()->to('/siswa');
    }

    public function update_action()
    {
        $this->checkAuth();
        $siswa_id = $this->request->getPost('siswa_id');
        $nisn_lama = $this->request->getPost('nisn_lama');
        $nisn = $this->request->getPost('nisn');
        $nama_siswa = $this->request->getPost('nama_siswa');
        $kelas_id = $this->request->getPost('kelas_id');

        $rules = ['nama_siswa' => 'required'];
        if ($nisn != $nisn_lama) {
            $rules['nisn'] = 'required|is_unique[siswa.nisn]|is_unique[user.username]';
        }

        if (!$this->validate($rules)) {
            session()->setFlashdata('error', 'Validasi gagal. Pastikan NISN unik.');
            return redirect()->to('/siswa/update/' . encrypt_url($siswa_id));
        }

        $userData = ['username' => $nisn, 'level_id' => 4];
        if (!empty($this->request->getPost('password'))) {
            $userData['password'] = sha1($this->request->getPost('password'));
        }
        $this->db->table('user')->where('username', $nisn_lama)->update($userData);

        $row = $this->db->table('siswa')->where('siswa_id', $siswa_id)->get()->getRow();
        $image_name = $row->qr_code;

        if ($nisn != $nisn_lama || $nama_siswa != $row->nama_siswa) {
            if ($row->qr_code && file_exists(FCPATH . 'assets/img/qr/siswa/' . $row->qr_code)) {
                unlink(FCPATH . 'assets/img/qr/siswa/' . $row->qr_code);
            }
            $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $nama_siswa);
            $image_name = $nisn . '_' . $safeNama . '.png';
            $qrDir = FCPATH . 'assets/img/qr/siswa/';
            if (!is_dir($qrDir)) {
                mkdir($qrDir, 0755, true);
            }
            $qrData = @file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=' . urlencode($nisn));
            if ($qrData !== false) {
                file_put_contents($qrDir . $image_name, $qrData);
            }
        }

        $photoName = $this->request->getPost('photo_lama');
        $file = $this->request->getFile('photo');

        // Siapkan array data update untuk tabel siswa
        $updateData = [
            'nisn'             => $nisn,
            'nama_siswa'       => $nama_siswa,
            'jk_kelamin'       => $this->request->getPost('jk_kelamin'),
            'kelas_id'         => $kelas_id,
            'alamat'           => $this->request->getPost('alamat'),
            'tempat_lahir'     => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir'    => $this->request->getPost('tanggal_lahir'),
            'nama_wali_siswa'  => $this->request->getPost('nama_wali_siswa'),
            'no_hp_wali_siswa' => $this->request->getPost('no_hp_wali_siswa'),
            'agama'            => $this->request->getPost('agama'),
            'nik'              => $this->request->getPost('nik'),
            'penerima_pip'     => $this->request->getPost('penerima_pip'),
            'asal_sekolah'     => $this->request->getPost('asal_sekolah'),
            'no_wa_siswa'      => $this->request->getPost('no_wa_siswa'),
            'hobi'             => $this->request->getPost('hobi'),
            'email'            => $this->request->getPost('email'),
            'nama_ayah'        => $this->request->getPost('nama_ayah'),
            'pekerjaan_ayah'   => $this->request->getPost('pekerjaan_ayah'),
            'nama_ibu'         => $this->request->getPost('nama_ibu'),
            'pekerjaan_ibu'    => $this->request->getPost('pekerjaan_ibu'),
            'penerima_kps'     => $this->request->getPost('penerima_kps'),
            'qr_code'          => $image_name,
        ];

        if ($file && $file->isValid() && !$file->hasMoved()) {
            if ($photoName && $photoName != 'default.png' && file_exists(FCPATH . 'assets/img/siswa/' . $photoName)) {
                unlink(FCPATH . 'assets/img/siswa/' . $photoName);
            }
            $photoDir = FCPATH . 'assets/img/siswa/';
            if (!is_dir($photoDir)) {
                mkdir($photoDir, 0755, true);
            }
            $photoName = $file->getRandomName();
            $file->move($photoDir, $photoName);

            // --- KUNCI UTAMA: Reset Face Descriptor karena Admin mengunggah foto baru ---
            $updateData['face_descriptor'] = null;
        }

        // Masukkan nama foto ke dalam array data update
        $updateData['photo'] = $photoName;

        // Eksekusi update database siswa
        $this->db->table('siswa')->where('siswa_id', $siswa_id)->update($updateData);

        session()->setFlashdata('message', 'Update Record Success');
        return redirect()->to('/siswa/daftar_siswa?kelas_id=' . $kelas_id);
    }

    public function delete($id)
    {
        $this->checkAuth();
        $row = $this->db->table('siswa')->where('siswa_id', decrypt_url($id))->get()->getRow();

        if ($row) {
            if ($row->photo && $row->photo != 'default.png' && file_exists(FCPATH . 'assets/img/siswa/' . $row->photo)) {
                unlink(FCPATH . 'assets/img/siswa/' . $row->photo);
            }
            if ($row->qr_code && file_exists(FCPATH . 'assets/img/qr/siswa/' . $row->qr_code)) {
                unlink(FCPATH . 'assets/img/qr/siswa/' . $row->qr_code);
            }

            $kelas_id = $row->kelas_id;
            $this->db->table('siswa')->where('siswa_id', $row->siswa_id)->delete();
            $this->db->table('user')->where('username', $row->nisn)->delete();

            session()->setFlashdata('message', 'Delete Record Success');
            return redirect()->to('/siswa/daftar_siswa?kelas_id=' . $kelas_id);
        }

        session()->setFlashdata('error', 'Record Not Found');
        return redirect()->to('/siswa');
    }

    public function preview_excel()
    {
        $this->checkAuth();
        $str = '';
        $file = $this->request->getFile('file_excel');
        $kelas_id = $this->request->getPost('kelas');
        $is_notified = $this->request->getPost('notified');

        if (!$file || !$file->isValid()) {
            return $this->response->setJSON([
                'status' => 'no',
                'message' => 'Gagal mengunggah file. Pastikan file valid.'
            ]);
        }

        // Tentukan path upload sementara
        $uploadPath = FCPATH . 'temp_doc/';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        $fileName = $file->getRandomName();
        $file->move($uploadPath, $fileName);
        $inputFileName = $uploadPath . $fileName;

        try {
            $inputFileType = \PhpOffice\PhpSpreadsheet\IOFactory::identify($inputFileName);
            $objReader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($inputFileType);
            $objExcel = $objReader->load($inputFileName);
        } catch (\Exception $e) {
            die('Error loading file "' . pathinfo($inputFileName, PATHINFO_BASENAME) . '": ' . $e->getMessage());
        }

        $sheet = $objExcel->getActiveSheet()->toArray(null, true, true, true);

        // Ambil nama kelas untuk ditampilkan di tabel preview
        $kelas_row = $this->db->table('kelas')->where('kelas_id', $kelas_id)->get()->getRow();
        $nama_kelas = $kelas_row ? $kelas_row->nama_kelas : 'Unknown';

        $validRows = [];
        $seenNisn  = [];
        $slotPlaced = false;

        for ($i = 3; $i <= count($sheet); $i++) {
            $nisn             = trim((string) ($sheet[$i]['A'] ?? ''));
            $nama_siswa       = trim((string) ($sheet[$i]['B'] ?? ''));
            $jenis_kelamin    = trim((string) ($sheet[$i]['C'] ?? ''));
            $alamat           = trim((string) ($sheet[$i]['D'] ?? ''));
            $tempat_lahir     = trim((string) ($sheet[$i]['E'] ?? ''));
            $tanggal_lahir    = trim((string) ($sheet[$i]['F'] ?? ''));
            $nama_wali_siswa  = trim((string) ($sheet[$i]['G'] ?? ''));
            $no_hp_wali_siswa = trim((string) ($sheet[$i]['H'] ?? ''));
            $password         = trim((string) ($sheet[$i]['I'] ?? ''));
            $agama            = trim((string) ($sheet[$i]['J'] ?? ''));
            $nik              = trim((string) ($sheet[$i]['K'] ?? ''));
            $penerima_pip     = trim((string) ($sheet[$i]['L'] ?? ''));
            $asal_sekolah     = trim((string) ($sheet[$i]['M'] ?? ''));
            $no_wa_siswa      = trim((string) ($sheet[$i]['N'] ?? ''));
            $hobi             = trim((string) ($sheet[$i]['O'] ?? ''));
            $email            = trim((string) ($sheet[$i]['P'] ?? ''));
            $nama_ayah        = trim((string) ($sheet[$i]['Q'] ?? ''));
            $pekerjaan_ayah   = trim((string) ($sheet[$i]['R'] ?? ''));
            $nama_ibu         = trim((string) ($sheet[$i]['S'] ?? ''));
            $pekerjaan_ibu    = trim((string) ($sheet[$i]['T'] ?? ''));
            $penerima_kps     = trim((string) ($sheet[$i]['U'] ?? ''));

            // Lewati baris kosong
            if ($nisn === '' && $nama_siswa === '') continue;

            $cekdatadidb = ($nisn !== '')
                ? $this->db->table('user')->where('username', $nisn)->get()->getRow()
                : null;
            $isDuplicateInFile = ($nisn !== '' && isset($seenNisn[$nisn]));

            if ($nisn === '' || $cekdatadidb || $isDuplicateInFile) {
                // Jika data sudah ada atau duplikat di file, baris ditandai warna merah
                $str .= '<tr class="bg-danger not-allowed-to-insert-excel text-white">
                            <td>' . esc($nisn) . '</td>
                            <td>' . esc($nama_siswa) . '</td>
                            <td>' . esc($jenis_kelamin) . '</td>
                            <td>' . esc($nama_kelas) . '</td>
                            <td>' . esc($alamat) . '</td>
                            <td>' . esc($tempat_lahir) . '</td>
                            <td>' . esc($tanggal_lahir) . '</td>
                            <td>' . esc($nama_wali_siswa) . '</td>
                            <td>' . esc($no_hp_wali_siswa) . '</td>
                            <td>' . esc($password) . '</td>
                            <td>' . esc($agama) . '</td>
                            <td>' . esc($nik) . '</td>
                            <td>' . esc($penerima_pip) . '</td>
                            <td>' . esc($asal_sekolah) . '</td>
                            <td>' . esc($no_wa_siswa) . '</td>
                            <td>' . esc($hobi) . '</td>
                            <td>' . esc($email) . '</td>
                            <td>' . esc($nama_ayah) . '</td>
                            <td>' . esc($pekerjaan_ayah) . '</td>
                            <td>' . esc($nama_ibu) . '</td>
                            <td>' . esc($pekerjaan_ibu) . '</td>
                            <td>' . esc($penerima_kps) . '</td>
                        </tr>';
            } else {
                $seenNisn[$nisn] = true;
                $validRows[] = [
                    'nisn'             => $nisn,
                    'nama_siswa'       => $nama_siswa,
                    'jenis_kelamin'    => $jenis_kelamin,
                    'kelas_id'         => (string) $kelas_id,
                    'alamat'           => $alamat,
                    'tempat_lahir'     => $tempat_lahir,
                    'tanggal_lahir'    => $tanggal_lahir,
                    'nama_wali_siswa'  => $nama_wali_siswa,
                    'no_hp_wali_siswa' => $no_hp_wali_siswa,
                    'password'         => $password,
                    'agama'            => $agama,
                    'nik'              => $nik,
                    'penerima_pip'     => $penerima_pip,
                    'asal_sekolah'     => $asal_sekolah,
                    'no_wa_siswa'      => $no_wa_siswa,
                    'hobi'             => $hobi,
                    'email'            => $email,
                    'nama_ayah'        => $nama_ayah,
                    'pekerjaan_ayah'   => $pekerjaan_ayah,
                    'nama_ibu'         => $nama_ibu,
                    'pekerjaan_ibu'    => $pekerjaan_ibu,
                    'penerima_kps'     => $penerima_kps,
                ];

                $slot = '';
                if (!$slotPlaced) {
                    $slot = '<!--IMPORT_PAYLOAD_SLOT-->';
                    $slotPlaced = true;
                }

                // Kirim payload JSON tunggal agar tidak terpotong batas max_input_vars PHP
                $str .= '<tr>
                            <td>' . $slot . esc($nisn) . '</td>
                            <td>' . esc($nama_siswa) . '</td>
                            <td>' . esc($jenis_kelamin) . '</td>
                            <td>' . esc($nama_kelas) . '</td>
                            <td>' . esc($alamat) . '</td>
                            <td>' . esc($tempat_lahir) . '</td>
                            <td>' . esc($tanggal_lahir) . '</td>
                            <td>' . esc($nama_wali_siswa) . '</td>
                            <td>' . esc($no_hp_wali_siswa) . '</td>
                            <td>' . esc($password) . '</td>
                            <td>' . esc($agama) . '</td>
                            <td>' . esc($nik) . '</td>
                            <td>' . esc($penerima_pip) . '</td>
                            <td>' . esc($asal_sekolah) . '</td>
                            <td>' . esc($no_wa_siswa) . '</td>
                            <td>' . esc($hobi) . '</td>
                            <td>' . esc($email) . '</td>
                            <td>' . esc($nama_ayah) . '</td>
                            <td>' . esc($pekerjaan_ayah) . '</td>
                            <td>' . esc($nama_ibu) . '</td>
                            <td>' . esc($pekerjaan_ibu) . '</td>
                            <td>' . esc($penerima_kps) . '</td>
                        </tr>';
            }
        }

        if ($slotPlaced) {
            $payloadInput = '<input type="hidden" name="import_payload" value="' . htmlspecialchars((string) json_encode($validRows, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . '"/>';
            $str = str_replace('<!--IMPORT_PAYLOAD_SLOT-->', $payloadInput, $str);
        }

        // Hapus file sementara
        if (file_exists($inputFileName)) {
            unlink($inputFileName);
        }

        return $this->response->setJSON([
            'status' => 'ok',
            'message' => 'success',
            'data' => $str,
            'notify' => $is_notified
        ]);
    }

    public function insert_all_from_excel()
    {
        $this->checkAuth();
        @set_time_limit(0);

        $is_notified = $this->request->getPost('is_notified');
        $rawPayload  = (string) ($this->request->getPost('import_payload') ?? '');
        $rows        = [];

        if ($rawPayload !== '') {
            $decoded = json_decode($rawPayload, true);
            if (is_array($decoded)) {
                $rows = $decoded;
            }
        }

        // Fallback kompatibel bila masih menerima input array POST lama
        if (empty($rows)) {
            $nisn = $this->request->getPost('nisn');
            if (is_array($nisn)) {
                $nama_siswa       = (array) ($this->request->getPost('nama_siswa') ?? []);
                $jenis_kelamin    = (array) ($this->request->getPost('jenis_kelamin') ?? []);
                $kelas_id         = (array) ($this->request->getPost('kelas') ?? []);
                $alamat           = (array) ($this->request->getPost('alamat') ?? []);
                $tempat_lahir     = (array) ($this->request->getPost('tempat_lahir') ?? []);
                $tanggal_lahir    = (array) ($this->request->getPost('tanggal_lahir') ?? []);
                $nama_wali_siswa  = (array) ($this->request->getPost('nama_wali_siswa') ?? []);
                $no_hp_wali_siswa = (array) ($this->request->getPost('no_hp_wali_siswa') ?? []);
                $password         = (array) ($this->request->getPost('password') ?? []);
                $agama            = (array) ($this->request->getPost('agama') ?? []);
                $nik              = (array) ($this->request->getPost('nik') ?? []);
                $penerima_pip     = (array) ($this->request->getPost('penerima_pip') ?? []);
                $asal_sekolah     = (array) ($this->request->getPost('asal_sekolah') ?? []);
                $no_wa_siswa      = (array) ($this->request->getPost('no_wa_siswa') ?? []);
                $hobi             = (array) ($this->request->getPost('hobi') ?? []);
                $email            = (array) ($this->request->getPost('email') ?? []);
                $nama_ayah        = (array) ($this->request->getPost('nama_ayah') ?? []);
                $pekerjaan_ayah   = (array) ($this->request->getPost('pekerjaan_ayah') ?? []);
                $nama_ibu         = (array) ($this->request->getPost('nama_ibu') ?? []);
                $pekerjaan_ibu    = (array) ($this->request->getPost('pekerjaan_ibu') ?? []);
                $penerima_kps     = (array) ($this->request->getPost('penerima_kps') ?? []);

                foreach ($nisn as $key => $val) {
                    $rows[] = [
                        'nisn'             => (string) ($val ?? ''),
                        'nama_siswa'       => (string) ($nama_siswa[$key] ?? ''),
                        'jenis_kelamin'    => (string) ($jenis_kelamin[$key] ?? ''),
                        'kelas_id'         => (string) ($kelas_id[$key] ?? ''),
                        'alamat'           => (string) ($alamat[$key] ?? ''),
                        'tempat_lahir'     => (string) ($tempat_lahir[$key] ?? ''),
                        'tanggal_lahir'    => (string) ($tanggal_lahir[$key] ?? ''),
                        'nama_wali_siswa'  => (string) ($nama_wali_siswa[$key] ?? ''),
                        'no_hp_wali_siswa' => (string) ($no_hp_wali_siswa[$key] ?? ''),
                        'password'         => (string) ($password[$key] ?? ''),
                        'agama'            => (string) ($agama[$key] ?? ''),
                        'nik'              => (string) ($nik[$key] ?? ''),
                        'penerima_pip'     => (string) ($penerima_pip[$key] ?? ''),
                        'asal_sekolah'     => (string) ($asal_sekolah[$key] ?? ''),
                        'no_wa_siswa'      => (string) ($no_wa_siswa[$key] ?? ''),
                        'hobi'             => (string) ($hobi[$key] ?? ''),
                        'email'            => (string) ($email[$key] ?? ''),
                        'nama_ayah'        => (string) ($nama_ayah[$key] ?? ''),
                        'pekerjaan_ayah'   => (string) ($pekerjaan_ayah[$key] ?? ''),
                        'nama_ibu'         => (string) ($nama_ibu[$key] ?? ''),
                        'pekerjaan_ibu'    => (string) ($pekerjaan_ibu[$key] ?? ''),
                        'penerima_kps'     => (string) ($penerima_kps[$key] ?? ''),
                    ];
                }
            }
        }

        if (empty($rows)) {
            session()->setFlashdata('error', 'Tidak ada data valid yang diimpor.');
            return redirect()->to('/siswa');
        }

        $qrPath = FCPATH . 'assets/img/qr/siswa/';
        if (!is_dir($qrPath)) {
            mkdir($qrPath, 0755, true);
        }
        $qrContext = stream_context_create(['http' => ['timeout' => 5]]);
        $insertedCount = 0;

        foreach ($rows as $row) {
            $nisnVal = trim((string) ($row['nisn'] ?? ''));
            if ($nisnVal === '') {
                continue;
            }

            if ($this->db->table('user')->where('username', $nisnVal)->countAllResults() > 0) {
                continue;
            }

            $namaSiswaVal = (string) ($row['nama_siswa'] ?? '');
            $passVal      = (string) ($row['password'] ?? $nisnVal);
            $kelasVal     = (string) ($row['kelas_id'] ?? '');
            $tglLahirRaw  = trim((string) ($row['tanggal_lahir'] ?? ''));
            $tsLahir      = $tglLahirRaw !== '' ? strtotime($tglLahirRaw) : false;
            $tglLahirSql  = $tsLahir !== false ? date('Y-m-d', $tsLahir) : '1970-01-01';

            // Insert User Login
            $this->db->table('user')->insert([
                'password' => sha1($passVal),
                'username' => $nisnVal,
                'level_id' => 4
            ]);

            // Generate QR Code via API
            $safeNama   = preg_replace('/[^A-Za-z0-9_\-]/', '_', $namaSiswaVal);
            $image_name = $nisnVal . '_' . $safeNama . '.png';
            $qrData     = @file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=' . urlencode($nisnVal), false, $qrContext);
            if ($qrData !== false) {
                file_put_contents($qrPath . $image_name, $qrData);
            }

            // Insert Data Siswa
            $this->db->table('siswa')->insert([
                'nisn'             => $nisnVal,
                'nama_siswa'       => $namaSiswaVal,
                'jk_kelamin'       => (string) ($row['jenis_kelamin'] ?? ''),
                'kelas_id'         => $kelasVal,
                'alamat'           => (string) ($row['alamat'] ?? ''),
                'tempat_lahir'     => (string) ($row['tempat_lahir'] ?? ''),
                'tanggal_lahir'    => $tglLahirSql,
                'nama_wali_siswa'  => (string) ($row['nama_wali_siswa'] ?? ''),
                'no_hp_wali_siswa' => (string) ($row['no_hp_wali_siswa'] ?? ''),
                'agama'            => (string) ($row['agama'] ?? ''),
                'nik'              => (string) ($row['nik'] ?? ''),
                'penerima_pip'     => (string) ($row['penerima_pip'] ?? ''),
                'asal_sekolah'     => (string) ($row['asal_sekolah'] ?? ''),
                'no_wa_siswa'      => (string) ($row['no_wa_siswa'] ?? ''),
                'hobi'             => (string) ($row['hobi'] ?? ''),
                'email'            => (string) ($row['email'] ?? ''),
                'nama_ayah'        => (string) ($row['nama_ayah'] ?? ''),
                'pekerjaan_ayah'   => (string) ($row['pekerjaan_ayah'] ?? ''),
                'nama_ibu'         => (string) ($row['nama_ibu'] ?? ''),
                'pekerjaan_ibu'    => (string) ($row['pekerjaan_ibu'] ?? ''),
                'penerima_kps'     => (string) ($row['penerima_kps'] ?? ''),
                'photo'            => 'default.png',
                'qr_code'          => $image_name,
            ]);

            // Insert Notifikasi Jika Dipilih
            if ($is_notified == 'true' || $is_notified == '1') {
                $this->db->table('notif_siswa')->insert([
                    'nama_siswa'  => $namaSiswaVal,
                    'kelas'       => $kelasVal,
                    'deksripsi'   => 'ditambahkan',
                    'status_baca' => 'Belum Terbaca',
                    'tanggal'     => date('Y-m-d H:i:s'),
                ]);
            }

            $insertedCount++;
        }

        session()->setFlashdata('message', 'Import Data Excel Berhasil! (' . $insertedCount . ' siswa ditambahkan)');
        return redirect()->to('/siswa');
    }

    public function export_excel()
    {
        $this->checkAuth();
        $kelas_id = $this->request->getGet('id');
        $kelas_row = null;

        $builder = $this->db->table('siswa')
            ->select('siswa.*, kelas.nama_kelas')
            ->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left');

        if (!empty($kelas_id) && $kelas_id !== 'all') {
            $kelas_row = $this->db->table('kelas')->where('kelas_id', $kelas_id)->get()->getRow();
            $builder->where('siswa.kelas_id', $kelas_id);
        }

        $siswa = $builder->orderBy('siswa.kelas_id', 'ASC')
                         ->orderBy('siswa.nama_siswa', 'ASC')
                         ->get()->getResult();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Setup Header Tabel
        $headers = [
            'No', 'NISN', 'Nama Siswa', 'Jenis Kelamin', 'Kelas', 'Alamat', 
            'Tempat Lahir', 'Tanggal Lahir', 'Nama Wali Siswa', 'No HP Wali Siswa', 
            'Agama', 'NIK', 'Penerima PIP', 'Asal Sekolah', 'No WA Siswa', 
            'Hobi', 'Email', 'Nama Ayah', 'Pekerjaan Ayah', 'Nama Ibu', 
            'Pekerjaan Ibu', 'Penerima KPS'
        ];

        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '1', $h);
            $col++;
        }

        $no = 1;
        $numrow = 2;

        foreach ($siswa as $data) {
            $sheet->setCellValue('A' . $numrow, $no++);
            $sheet->setCellValueExplicit('B' . $numrow, (string)($data->nisn ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $numrow, $data->nama_siswa ?? '');
            $sheet->setCellValue('D' . $numrow, $data->jk_kelamin ?? '');
            $sheet->setCellValue('E' . $numrow, $data->nama_kelas ?? ($kelas_row ? $kelas_row->nama_kelas : ''));
            $sheet->setCellValue('F' . $numrow, $data->alamat ?? '');
            $sheet->setCellValue('G' . $numrow, $data->tempat_lahir ?? '');
            $sheet->setCellValue('H' . $numrow, $data->tanggal_lahir ?? '');
            $sheet->setCellValue('I' . $numrow, $data->nama_wali_siswa ?? '');
            $sheet->setCellValueExplicit('J' . $numrow, (string)($data->no_hp_wali_siswa ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('K' . $numrow, $data->agama ?? '');
            $sheet->setCellValueExplicit('L' . $numrow, (string)($data->nik ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('M' . $numrow, $data->penerima_pip ?? '');
            $sheet->setCellValue('N' . $numrow, $data->asal_sekolah ?? '');
            $sheet->setCellValueExplicit('O' . $numrow, (string)($data->no_wa_siswa ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('P' . $numrow, $data->hobi ?? '');
            $sheet->setCellValue('Q' . $numrow, $data->email ?? '');
            $sheet->setCellValue('R' . $numrow, $data->nama_ayah ?? '');
            $sheet->setCellValue('S' . $numrow, $data->pekerjaan_ayah ?? '');
            $sheet->setCellValue('T' . $numrow, $data->nama_ibu ?? '');
            $sheet->setCellValue('U' . $numrow, $data->pekerjaan_ibu ?? '');
            $sheet->setCellValue('V' . $numrow, $data->penerima_kps ?? '');
            $numrow++;
        }

        // Header Styling: Bold, Background Abu Terang
        $sheet->getStyle('A1:V1')->getFont()->setBold(true);
        $sheet->getStyle('A1:V1')->getFill()
              ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setARGB('FFE0E0E0');

        // Border styling untuk seluruh tabel jika ada data
        if ($numrow > 2) {
            $sheet->getStyle('A1:V' . ($numrow - 1))->getBorders()->getAllBorders()
                  ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        // Auto size untuk semua kolom A sampai V
        foreach (range('A', 'V') as $colLetter) {
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $sheet->getDefaultRowDimension()->setRowHeight(-1);
        $sheet->setTitle("Data Siswa");

        if ($kelas_row) {
            $clean_kelas = preg_replace('/[^A-Za-z0-9_\-]/', '_', $kelas_row->nama_kelas);
            $filename = 'Data Siswa Kelas ' . $clean_kelas . ' ' . date('Y-m-d') . '.xlsx';
        } else {
            $filename = 'Data Semua Siswa ' . date('Y-m-d') . '.xlsx';
        }

        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit();
    }

    // public function update_kelas($kelas_id_asal)
    // {
    //     $this->checkAuth();

    //     // Ambil array ID Siswa yang dicentang
    //     $id_siswa = $this->request->getPost('update');

    //     if (empty($id_siswa)) {
    //         session()->setFlashdata('error', 'Pilih minimal satu siswa terlebih dahulu!');
    //         return redirect()->to('/siswa/daftar_siswa?kelas_id=' . $kelas_id_asal);
    //     }

    //     // AKSI 1: HAPUS DATA TERPILIH
    //     if ($this->request->getPost('hapus') == 'Y') {
    //         $notify = $this->request->getPost('notify');

    //         foreach ($id_siswa as $id) {
    //             $siswa = $this->db->table('siswa')->where('siswa_id', $id)->get()->getRow();
    //             if ($siswa) {
    //                 // Hapus file fisik menggunakan struktur folder /assets/ yang baru
    //                 if ($siswa->photo && $siswa->photo != 'default.png' && file_exists(FCPATH . 'assets/img/siswa/' . $siswa->photo)) {
    //                     unlink(FCPATH . 'assets/img/siswa/' . $siswa->photo);
    //                 }
    //                 if ($siswa->qr_code && file_exists(FCPATH . 'assets/img/qr/siswa/' . $siswa->qr_code)) {
    //                     unlink(FCPATH . 'assets/img/qr/siswa/' . $siswa->qr_code);
    //                 }

    //                 // Masukkan Notifikasi jika dicentang
    //                 if ($notify == 'on') {
    //                     $this->db->table('notif_siswa')->insert([
    //                         'nama_siswa'  => $siswa->nama_siswa,
    //                         'kelas'       => $siswa->kelas_id,
    //                         'deksripsi'   => 'dihapus',
    //                         'status_baca' => 'Belum Terbaca',
    //                         'tanggal'     => date('Y-m-d H:i:s')
    //                     ]);
    //                 }

    //                 // Eksekusi Hapus Database
    //                 $this->db->table('user')->where('username', $siswa->nisn)->delete();
    //                 $this->db->table('siswa')->where('siswa_id', $id)->delete();
    //             }
    //         }
    //         session()->setFlashdata('message', 'Data siswa terpilih berhasil dihapus.');
    //     }

    //     // AKSI 2: PINDAH KELAS TERPILIH
    //     elseif ($this->request->getPost('pindah') == 'Y') {
    //         $tujuan_kelas = $this->request->getPost('kelas_id');

    //         if (empty($tujuan_kelas)) {
    //             session()->setFlashdata('error', 'Pilih kelas tujuan terlebih dahulu!');
    //             return redirect()->to('/siswa/daftar_siswa?kelas_id=' . $kelas_id_asal);
    //         }

    //         foreach ($id_siswa as $id) {
    //             $this->db->table('siswa')->where('siswa_id', $id)->update(['kelas_id' => $tujuan_kelas]);
    //         }
    //         session()->setFlashdata('message', 'Data siswa berhasil dipindahkan.');
    //     }

    //     // AKSI 3: CETAK KARTU MASSAL
    //     elseif ($this->request->getPost('cetak') == 'Y') {
    //         $ids = implode(',', $id_siswa);
    //         return redirect()->to('/siswa/cetak_bulk?ids=' . $ids);
    //     }

    //     return redirect()->to('/siswa/daftar_siswa?kelas_id=' . $kelas_id_asal);
    // }

    public function cetak($id)
    {
        $this->checkAuth();
        $real_id = decrypt_url($id);
        $row = $this->db->table('siswa')
            ->select('siswa.*, kelas.nama_kelas')
            ->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left')
            ->where('siswa.siswa_id', $real_id)
            ->get()
            ->getRow();

        if ($row) {
            $data = [
                'sett_apps'     => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
                'nisn'          => $row->nisn,
                'nama_siswa'    => $row->nama_siswa,
                'nama_kelas'    => $row->nama_kelas ?? '',
                'tempat_lahir'  => $row->tempat_lahir,
                'tanggal_lahir' => $row->tanggal_lahir,
                'alamat'        => $row->alamat,
                'photo'         => $row->photo,
                'qr_code'       => $row->qr_code,
            ];
            return view('siswa/cetak', $data);
        } else {
            session()->setFlashdata('error', 'Data siswa tidak ditemukan.');
            return redirect()->to('/siswa');
        }
    }

    public function cetak_semua()
    {
        $this->checkAuth();
        $ids = $this->request->getPost('update'); // Menangkap array ID dari checkbox

        if (!$ids) {
            session()->setFlashdata('error', 'Pilih minimal satu siswa untuk dicetak kartunya.');
            return redirect()->to('/siswa');
        }

        $siswa_data = $this->db->table('siswa')
            ->select('siswa.*, kelas.nama_kelas')
            ->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left')
            ->whereIn('siswa.siswa_id', $ids)
            ->get()
            ->getResult();

        $data = [
            'sett_apps' => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
            'siswa'     => $siswa_data
        ];

        return view('siswa/cetak_semua', $data);
    }

    public function cetak_bulk()
    {
        $this->checkAuth();

        // Tangkap parameter 'ids' dari URL
        $ids_string = $this->request->getGet('ids');

        if (empty($ids_string)) {
            session()->setFlashdata('error', 'Pilih minimal satu siswa untuk dicetak kartunya.');
            return redirect()->to('/siswa');
        }

        // Pecah string "179,180,181" menjadi array
        $ids = explode(',', $ids_string);

        // Ambil data siswa berdasarkan array ID yang dicentang
        $siswa_data = $this->db->table('siswa')
            ->select('siswa.*, kelas.nama_kelas')
            ->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left')
            ->whereIn('siswa.siswa_id', $ids)
            ->get()
            ->getResult();

        $data = [
            'sett_apps' => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
            'siswa'     => $siswa_data
        ];

        // Kita tetap menggunakan View 'cetak_semua' yang sudah dibuat di langkah sebelumnya
        return view('siswa/cetak_semua', $data);
    }

    public function semua_siswa()
    {
        // Pastikan ada fungsi proteksi login/admin (sesuaikan dengan bawaan controller Anda)
        $this->checkAuth();

        $db = \Config\Database::connect();

        // Ambil semua data siswa beserta nama kelasnya, urutkan berdasarkan kelas lalu nama
        $builder = $db->table('siswa');
        $builder->select('siswa.*, kelas.nama_kelas');
        $builder->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left');
        $builder->orderBy('kelas.nama_kelas', 'ASC');
        $builder->orderBy('siswa.nama_siswa', 'ASC');
        $siswa_data = $builder->get()->getResult();

        // Ambil data kelas untuk kebutuhan dropdown "Pindah Kelas"
        $kelas = $db->table('kelas')->get()->getResult();

        $data = [
            'siswa_data' => $siswa_data,
            'kelas'      => $kelas,
            'sett_apps'  => $db->table('app_setting')->where('id', 1)->get()->getRow(),
        ];

        return view('siswa/semua_siswa', $data);
    }

    public function download_kartu($id)
    {
        $this->checkAuth();

        $siswa_id = decrypt_url($id);

        $db = \Config\Database::connect();
        $builder = $db->table('siswa');
        $builder->select('siswa.*, kelas.nama_kelas');
        $builder->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left');
        $builder->where('siswa.siswa_id', $siswa_id);

        $siswa = $builder->get()->getRow();

        if (!$siswa) {
            session()->setFlashdata('error', 'Data siswa tidak ditemukan.');
            return redirect()->back();
        }

        $data = [
            'siswa'     => $siswa,
            'sett_apps' => $db->table('app_setting')->where('id', 1)->get()->getRow(),
        ];

        // Kita buatkan view terpisah khusus untuk proses download gambar
        return view('siswa/download_kartu_view', $data);
    }

    public function update_kelas($kelas_id = null)
    {
        $this->checkAuth();

        // Ambil array siswa_id yang dicentang dari checkbox
        $id_siswa_array = $this->request->getPost('update');

        if (empty($id_siswa_array)) {
            session()->setFlashdata('error', 'Tidak ada siswa yang dipilih.');
            return redirect()->back();
        }

        // =======================================================
        // 1. LOGIKA UNTUK DOWNLOAD MASSAL KARTU SISWA (GAMBAR ZIP)
        // =======================================================
        if ($this->request->getPost('download') == 'Y') {
            $db = \Config\Database::connect();
            $builder = $db->table('siswa');
            $builder->select('siswa.*, kelas.nama_kelas');
            $builder->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left');
            $builder->whereIn('siswa.siswa_id', $id_siswa_array); // Ambil hanya yang dicentang
            $siswa_data = $builder->get()->getResult();

            $data = [
                'siswa_data' => $siswa_data,
                'sett_apps'  => $db->table('app_setting')->where('id', 1)->get()->getRow(),
            ];

            return view('siswa/download_kartu_bulk_view', $data);
        }

        // =======================================================
        // 2. LOGIKA UNTUK CETAK MASSAL (PDF / PRINT)
        // =======================================================
        if ($this->request->getPost('cetak') == 'Y') {
            $siswa_data = $this->db->table('siswa')
                ->select('siswa.*, kelas.nama_kelas')
                ->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left')
                ->whereIn('siswa.siswa_id', $id_siswa_array)
                ->get()
                ->getResult();

            $data = [
                'sett_apps' => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
                'siswa'     => $siswa_data
            ];

            // Langsung lempar ke view agar terhindar dari limit karakter URL jika mencetak ratusan siswa sekaligus
            return view('siswa/cetak_semua', $data);
        }

        // =======================================================
        // 3. LOGIKA UNTUK HAPUS MASSAL
        // =======================================================
        if ($this->request->getPost('hapus') == 'Y') {
            $notify = $this->request->getPost('notify');

            foreach ($id_siswa_array as $id) {
                $siswa = $this->db->table('siswa')->where('siswa_id', $id)->get()->getRow();
                if ($siswa) {
                    // Hapus file fisik gambar dan QR Code
                    if ($siswa->photo && $siswa->photo != 'default.png' && file_exists(FCPATH . 'assets/img/siswa/' . $siswa->photo)) {
                        unlink(FCPATH . 'assets/img/siswa/' . $siswa->photo);
                    }
                    if ($siswa->qr_code && file_exists(FCPATH . 'assets/img/qr/siswa/' . $siswa->qr_code)) {
                        unlink(FCPATH . 'assets/img/qr/siswa/' . $siswa->qr_code);
                    }

                    // Masukkan Notifikasi jika dicentang
                    if ($notify == 'on') {
                        $this->db->table('notif_siswa')->insert([
                            'nama_siswa'  => $siswa->nama_siswa,
                            'kelas'       => $siswa->kelas_id,
                            'deksripsi'   => 'dihapus',
                            'status_baca' => 'Belum Terbaca',
                            'tanggal'     => date('Y-m-d H:i:s')
                        ]);
                    }

                    // Eksekusi Hapus Database
                    $this->db->table('user')->where('username', $siswa->nisn)->delete();
                    $this->db->table('siswa')->where('siswa_id', $id)->delete();
                }
            }
            session()->setFlashdata('message', 'Data siswa terpilih berhasil dihapus.');
            return redirect()->back();
        }

        // =======================================================
        // 4. LOGIKA UNTUK PINDAH KELAS
        // =======================================================
        if ($this->request->getPost('pindah') == 'Y') {
            $tujuan_kelas = $this->request->getPost('kelas_id');

            if (empty($tujuan_kelas)) {
                session()->setFlashdata('error', 'Pilih kelas tujuan terlebih dahulu!');
                return redirect()->back();
            }

            foreach ($id_siswa_array as $id) {
                $this->db->table('siswa')->where('siswa_id', $id)->update(['kelas_id' => $tujuan_kelas]);
            }
            session()->setFlashdata('message', 'Data siswa berhasil dipindahkan.');
            return redirect()->back();
        }
    }
}
