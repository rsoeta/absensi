<?php

namespace App\Controllers;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Guru extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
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
            'guru_data' => $this->db->table('guru')->get()->getResult(),
            'sett_apps' => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
        ];
        return view('guru/guru_list', $data);
    }

    public function create()
    {
        $this->checkAuth();
        $data = [
            'button'         => 'Create',
            'status_guru'    => $this->db->table('status_guru')->get()->getResult(),
            'sett_apps'      => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
            'action'         => base_url('guru/create_action'),
            'guru_id'        => '',
            'nip' => '',
            'nama_guru' => '',
            'jk_kelamin' => '',
            'status_guru_id' => '',
            'alamat' => '',
            'no_hp' => '',
            'tempat_lahir' => '',
            'tanggal_lahir'  => '',
            'photo' => '',
            'password' => '',
        ];
        return view('guru/guru_form', $data);
    }

    public function create_action()
    {
        $this->checkAuth();

        $rules = [
            'nip' => 'required|is_unique[guru.nip]|is_unique[user.username]',
            'nama_guru' => 'required',
            'password' => 'required'
        ];

        if (!$this->validate($rules)) {
            session()->setFlashdata('error', 'Validasi gagal, pastikan NIP unik dan form terisi.');
            return redirect()->to('/guru/create');
        }

        $nip = $this->request->getPost('nip');
        $nama_guru = $this->request->getPost('nama_guru');

        // Insert ke tabel User
        $this->db->table('user')->insert([
            'password' => sha1($this->request->getPost('password')),
            'username' => $nip,
            'level_id' => 2
        ]);

        // Generate QR Code via API & Save Local
        $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $nama_guru);
        $image_name = $nip . '_' . $safeNama . '.png';
        $qrDir = FCPATH . 'assets/img/qr/guru/';
        if (!is_dir($qrDir)) {
            mkdir($qrDir, 0755, true);
        }
        $qrData = @file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=' . urlencode($nip));
        if ($qrData !== false) {
            file_put_contents($qrDir . $image_name, $qrData);
        }

        // Upload Photo
        $photoName = 'default.png';
        $file = $this->request->getFile('photo');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $photoDir = FCPATH . 'assets/img/guru/';
            if (!is_dir($photoDir)) {
                mkdir($photoDir, 0755, true);
            }
            $photoName = $file->getRandomName();
            $file->move($photoDir, $photoName);
        }

        $this->db->table('guru')->insert([
            'nip'            => $nip,
            'nama_guru'      => $nama_guru,
            'jk_kelamin'     => $this->request->getPost('jk_kelamin'),
            'status_guru_id' => $this->request->getPost('status_guru_id'),
            'alamat'         => $this->request->getPost('alamat'),
            'no_hp'          => $this->request->getPost('no_hp'),
            'tempat_lahir'   => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir'  => $this->request->getPost('tanggal_lahir'),
            'photo'          => $photoName,
            'qr_code'        => $image_name,
        ]);

        session()->setFlashdata('message', 'Create Record Success');
        return redirect()->to('/guru');
    }

    public function update($id)
    {
        $this->checkAuth();
        $row = $this->db->table('guru')->where('guru_id', decrypt_url($id))->get()->getRow();

        if ($row) {
            $data = [
                'button'         => 'Update',
                'status_guru'    => $this->db->table('status_guru')->get()->getResult(),
                'sett_apps'      => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
                'action'         => base_url('guru/update_action'),
                'guru_id'        => $row->guru_id,
                'nip'            => $row->nip,
                'nip_lama'       => $row->nip,
                'nama_guru'      => $row->nama_guru,
                'jk_kelamin'     => $row->jk_kelamin,
                'status_guru_id' => $row->status_guru_id,
                'alamat'         => $row->alamat,
                'no_hp'          => $row->no_hp,
                'tempat_lahir'   => $row->tempat_lahir,
                'tanggal_lahir'  => $row->tanggal_lahir,
                'photo'          => $row->photo ?: 'default.png',
            ];
            return view('guru/guru_form', $data);
        }
        return redirect()->to('/guru');
    }

    public function update_action()
    {
        $this->checkAuth();
        $guru_id = $this->request->getPost('guru_id');
        $nip_lama = $this->request->getPost('nip_lama');
        $nip = $this->request->getPost('nip');
        $nama_guru = $this->request->getPost('nama_guru');

        $rules = ['nama_guru' => 'required'];
        if ($nip != $nip_lama) {
            $rules['nip'] = 'required|is_unique[guru.nip]|is_unique[user.username]';
        }

        if (!$this->validate($rules)) {
            session()->setFlashdata('error', 'Validasi gagal. Pastikan NIP unik.');
            return redirect()->to('/guru/update/' . encrypt_url($guru_id));
        }

        // Update User Table
        $userData = ['username' => $nip, 'level_id' => 2];
        if (!empty($this->request->getPost('password'))) {
            $userData['password'] = sha1($this->request->getPost('password'));
        }
        $this->db->table('user')->where('username', $nip_lama)->update($userData);

        $row = $this->db->table('guru')->where('guru_id', $guru_id)->get()->getRow();
        $image_name = $row->qr_code;

        // Generate QR Baru jika NIP atau Nama berubah
        if ($nip != $nip_lama || $nama_guru != $row->nama_guru) {
            if ($row->qr_code && file_exists(FCPATH . 'assets/img/qr/guru/' . $row->qr_code)) {
                unlink(FCPATH . 'assets/img/qr/guru/' . $row->qr_code);
            }
            $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $nama_guru);
            $image_name = $nip . '_' . $safeNama . '.png';
            $qrDir = FCPATH . 'assets/img/qr/guru/';
            if (!is_dir($qrDir)) {
                mkdir($qrDir, 0755, true);
            }
            $qrData = @file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=' . urlencode($nip));
            if ($qrData !== false) {
                file_put_contents($qrDir . $image_name, $qrData);
            }
        }

        // Update Photo
        $photoName = $this->request->getPost('photo_lama');
        $file = $this->request->getFile('photo');

        // Siapkan array data update untuk tabel guru
        $updateData = [
            'nip'            => $nip,
            'nama_guru'      => $nama_guru,
            'jk_kelamin'     => $this->request->getPost('jk_kelamin'),
            'status_guru_id' => $this->request->getPost('status_guru_id'),
            'alamat'         => $this->request->getPost('alamat'),
            'no_hp'          => $this->request->getPost('no_hp'),
            'tempat_lahir'   => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir'  => $this->request->getPost('tanggal_lahir'),
            'qr_code'        => $image_name,
        ];

        if ($file && $file->isValid() && !$file->hasMoved()) {
            if ($photoName && $photoName != 'default.png' && file_exists(FCPATH . 'assets/img/guru/' . $photoName)) {
                unlink(FCPATH . 'assets/img/guru/' . $photoName);
            }
            $photoDir = FCPATH . 'assets/img/guru/';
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

        // Eksekusi update database guru
        $this->db->table('guru')->where('guru_id', $guru_id)->update($updateData);

        session()->setFlashdata('message', 'Update Record Success');
        return redirect()->to('/guru');
    }

    public function delete($id)
    {
        $this->checkAuth();
        $row = $this->db->table('guru')->where('guru_id', decrypt_url($id))->get()->getRow();

        if ($row) {
            if ($row->photo && $row->photo != 'default.png' && file_exists(FCPATH . 'assets/img/guru/' . $row->photo)) {
                unlink(FCPATH . 'assets/img/guru/' . $row->photo);
            }
            if ($row->qr_code && file_exists(FCPATH . 'assets/img/qr/guru/' . $row->qr_code)) {
                unlink(FCPATH . 'assets/img/qr/guru/' . $row->qr_code);
            }

            $this->db->table('guru')->where('guru_id', $row->guru_id)->delete();
            $this->db->table('user')->where('username', $row->nip)->delete();

            session()->setFlashdata('message', 'Delete Record Success');
        } else {
            session()->setFlashdata('error', 'Record Not Found');
        }
        return redirect()->to('/guru');
    }

    public function excel()
    {
        $this->checkAuth();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Setup Header Tabel
        $headers = ['No', 'NIP', 'Nama Guru', 'Jenis Kelamin', 'Status Guru', 'Alamat', 'No HP', 'Tempat Lahir', 'Tanggal Lahir'];

        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '1', $h);
            $col++;
        }

        $guru_data = $this->db->table('guru')
            ->select('guru.*, status_guru.nama_status_guru')
            ->join('status_guru', 'status_guru.status_guru_id = guru.status_guru_id', 'left')
            ->orderBy('guru.nama_guru', 'ASC')
            ->get()->getResult();

        $no = 1;
        $numrow = 2;

        foreach ($guru_data as $data) {
            $sheet->setCellValue('A' . $numrow, $no++);
            $sheet->setCellValueExplicit('B' . $numrow, (string)($data->nip ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $numrow, $data->nama_guru ?? '');
            $sheet->setCellValue('D' . $numrow, $data->jk_kelamin ?? '');
            $sheet->setCellValue('E' . $numrow, $data->nama_status_guru ?? '');
            $sheet->setCellValue('F' . $numrow, $data->alamat ?? '');
            $sheet->setCellValueExplicit('G' . $numrow, (string)($data->no_hp ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('H' . $numrow, $data->tempat_lahir ?? '');
            $sheet->setCellValue('I' . $numrow, $data->tanggal_lahir ?? '');
            $numrow++;
        }

        // Header Styling: Bold, Background Abu Terang
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        $sheet->getStyle('A1:I1')->getFill()
              ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setARGB('FFE0E0E0');

        // Border styling untuk seluruh tabel jika ada data
        if ($numrow > 2) {
            $sheet->getStyle('A1:I' . ($numrow - 1))->getBorders()->getAllBorders()
                  ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        }

        // Auto size kolom A sampai I
        foreach (range('A', 'I') as $colLetter) {
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $sheet->getDefaultRowDimension()->setRowHeight(-1);
        $sheet->setTitle("Data Guru");

        $filename = 'Data Guru ' . date('Y-m-d') . '.xlsx';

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
    public function preview_excel()
    {
        $this->checkAuth();
        $str = '';
        $file = $this->request->getFile('file_excel');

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
            $inputFileType = IOFactory::identify($inputFileName);
            $objReader = IOFactory::createReader($inputFileType);
            $objExcel = $objReader->load($inputFileName);
        } catch (\Exception $e) {
            die('Error loading file "' . pathinfo($inputFileName, PATHINFO_BASENAME) . '": ' . $e->getMessage());
        }

        $sheet      = $objExcel->getActiveSheet()->toArray(null, true, true, true);
        $validRows  = [];
        $seenNip    = [];
        $slotPlaced = false;

        for ($i = 3; $i <= count($sheet); $i++) {
            $identity_number = trim((string) ($sheet[$i]['A'] ?? ''));
            $nama_guru       = trim((string) ($sheet[$i]['B'] ?? ''));
            $jenis_kelamin   = trim((string) ($sheet[$i]['C'] ?? ''));
            $status_guru     = trim((string) ($sheet[$i]['D'] ?? ''));
            $alamat          = trim((string) ($sheet[$i]['E'] ?? ''));
            $no_hp           = trim((string) ($sheet[$i]['F'] ?? ''));
            $tempat_lahir    = trim((string) ($sheet[$i]['G'] ?? ''));
            $tanggal_lahir   = trim((string) ($sheet[$i]['H'] ?? ''));
            $password        = trim((string) ($sheet[$i]['I'] ?? ''));

            // Jika baris kosong, lewati
            if ($identity_number === '' && $nama_guru === '') continue;

            $cekdatadidb = ($identity_number !== '')
                ? $this->db->table('user')->where('username', $identity_number)->get()->getRow()
                : null;
            $isDuplicateInFile = ($identity_number !== '' && isset($seenNip[$identity_number]));

            if ($identity_number === '' || $cekdatadidb || $isDuplicateInFile) {
                // Jika data sudah ada atau duplikat, baris ditandai warna merah
                $str .= '<tr class="bg-danger not-allowed-to-insert-excel text-white">
                            <td>' . esc($identity_number) . '</td>
                            <td>' . esc($nama_guru) . '</td>
                            <td>' . esc($jenis_kelamin) . '</td>
                            <td>' . esc($status_guru) . '</td>
                            <td>' . esc($alamat) . '</td>
                            <td>' . esc($no_hp) . '</td>
                            <td>' . esc($tempat_lahir) . '</td>
                            <td>' . esc($tanggal_lahir) . '</td>
                            <td>' . esc($password) . '</td>
                        </tr>';
            } else {
                $seenNip[$identity_number] = true;
                $validRows[] = [
                    'nip'           => $identity_number,
                    'nama_guru'     => $nama_guru,
                    'jenis_kelamin' => $jenis_kelamin,
                    'status_guru'   => $status_guru,
                    'alamat'        => $alamat,
                    'no_hp'         => $no_hp,
                    'tempat_lahir'  => $tempat_lahir,
                    'tanggal_lahir' => $tanggal_lahir,
                    'password'      => $password,
                ];

                $slot = '';
                if (!$slotPlaced) {
                    $slot = '<!--IMPORT_PAYLOAD_SLOT-->';
                    $slotPlaced = true;
                }

                // Kirim payload JSON tunggal agar tidak terpotong batas max_input_vars PHP
                $str .= '<tr>
                            <td>' . $slot . esc($identity_number) . '</td>
                            <td>' . esc($nama_guru) . '</td>
                            <td>' . esc($jenis_kelamin) . '</td>
                            <td>' . esc($status_guru) . '</td>
                            <td>' . esc($alamat) . '</td>
                            <td>' . esc($no_hp) . '</td>
                            <td>' . esc($tempat_lahir) . '</td>
                            <td>' . esc($tanggal_lahir) . '</td>
                            <td>' . esc($password) . '</td>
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
            'data' => $str
        ]);
    }

    public function insert_all_from_excel()
    {
        $this->checkAuth();
        @set_time_limit(0);

        $rawPayload = (string) ($this->request->getPost('import_payload') ?? '');
        $rows       = [];

        if ($rawPayload !== '') {
            $decoded = json_decode($rawPayload, true);
            if (is_array($decoded)) {
                $rows = $decoded;
            }
        }

        // Fallback kompatibel bila menerima POST array lama
        if (empty($rows)) {
            $nip = $this->request->getPost('nip');
            if (is_array($nip)) {
                $nama_guru     = (array) ($this->request->getPost('nama_guru') ?? []);
                $jenis_kelamin = (array) ($this->request->getPost('jenis_kelamin') ?? []);
                $status_guru   = (array) ($this->request->getPost('status_guru') ?? []);
                $alamat        = (array) ($this->request->getPost('alamat') ?? []);
                $no_hp         = (array) ($this->request->getPost('no_hp') ?? []);
                $tempat_lahir  = (array) ($this->request->getPost('tempat_lahir') ?? []);
                $tanggal_lahir = (array) ($this->request->getPost('tanggal_lahir') ?? []);
                $password      = (array) ($this->request->getPost('password') ?? []);

                foreach ($nip as $key => $val) {
                    $rows[] = [
                        'nip'           => (string) ($val ?? ''),
                        'nama_guru'     => (string) ($nama_guru[$key] ?? ''),
                        'jenis_kelamin' => (string) ($jenis_kelamin[$key] ?? ''),
                        'status_guru'   => (string) ($status_guru[$key] ?? ''),
                        'alamat'        => (string) ($alamat[$key] ?? ''),
                        'no_hp'         => (string) ($no_hp[$key] ?? ''),
                        'tempat_lahir'  => (string) ($tempat_lahir[$key] ?? ''),
                        'tanggal_lahir' => (string) ($tanggal_lahir[$key] ?? ''),
                        'password'      => (string) ($password[$key] ?? ''),
                    ];
                }
            }
        }

        if (empty($rows)) {
            session()->setFlashdata('error', 'Tidak ada data valid yang diimpor.');
            return redirect()->to('/guru');
        }

        $qrPath = FCPATH . 'assets/img/qr/guru/';
        if (!is_dir($qrPath)) {
            mkdir($qrPath, 0755, true);
        }
        $qrContext = stream_context_create(['http' => ['timeout' => 5]]);
        $insertedCount = 0;

        foreach ($rows as $row) {
            $nipVal = trim((string) ($row['nip'] ?? ''));
            if ($nipVal === '') {
                continue;
            }

            if ($this->db->table('user')->where('username', $nipVal)->countAllResults() > 0) {
                continue;
            }

            $namaGuruVal = (string) ($row['nama_guru'] ?? '');
            $passVal     = (string) ($row['password'] ?? $nipVal);
            $tglRaw      = trim((string) ($row['tanggal_lahir'] ?? ''));
            $tsLahir     = $tglRaw !== '' ? strtotime($tglRaw) : false;
            $tglSql      = $tsLahir !== false ? date('Y-m-d', $tsLahir) : '1970-01-01';

            // Insert User Login
            $this->db->table('user')->insert([
                'password' => sha1($passVal),
                'username' => $nipVal,
                'level_id' => 2
            ]);

            // Generate QR Code via API
            $safeNama   = preg_replace('/[^A-Za-z0-9_\-]/', '_', $namaGuruVal);
            $image_name = $nipVal . '_' . $safeNama . '.png';
            $qrData     = @file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=' . urlencode($nipVal), false, $qrContext);
            if ($qrData !== false) {
                file_put_contents($qrPath . $image_name, $qrData);
            }

            // Insert Data Guru
            $this->db->table('guru')->insert([
                'nip'            => $nipVal,
                'nama_guru'      => $namaGuruVal,
                'jk_kelamin'     => (string) ($row['jenis_kelamin'] ?? ''),
                'status_guru_id' => (string) ($row['status_guru'] ?? ''),
                'alamat'         => (string) ($row['alamat'] ?? ''),
                'no_hp'          => (string) ($row['no_hp'] ?? ''),
                'tempat_lahir'   => (string) ($row['tempat_lahir'] ?? ''),
                'tanggal_lahir'  => $tglSql,
                'photo'          => 'default.png',
                'qr_code'        => $image_name,
            ]);

            $insertedCount++;
        }

        session()->setFlashdata('message', 'Import Data Excel Berhasil! (' . $insertedCount . ' guru ditambahkan)');
        return redirect()->to('/guru');
    }

    public function cetak($encrypted_id = null)
    {
        $this->checkAuth();

        $real_id = decrypt_url($encrypted_id);
        $row = $this->db->table('guru')->where('guru_id', $real_id)->get()->getRow();

        if ($row) {
            $data = [
                'guru'           => $row,
                'guru_id'        => $row->guru_id ?? '',
                'sett_apps'      => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
                'nip'            => $row->nip ?? '',
                'qr_code'        => $row->qr_code ?? '',
                'nama_guru'      => $row->nama_guru ?? '',
                'jk_kelamin'     => $row->jk_kelamin ?? '',
                'status_guru_id' => $row->status_guru_id ?? '',
                'alamat'         => $row->alamat ?? '',
                'no_hp'          => $row->no_hp ?? '',
                'tempat_lahir'   => $row->tempat_lahir ?? '',
                'tanggal_lahir'  => $row->tanggal_lahir ?? '',
                'photo'          => $row->photo ?? '',
                'download_mode'  => false, // Format cetak PDF/Browser
            ];

            // Kita arahkan ke view cetak kartu guru yang sama dengan user panel
            return view('guru/cetak', $data);
        } else {
            session()->setFlashdata('error', 'Data Guru Tidak Ditemukan');
            return redirect()->to(site_url('guru'));
        }
    }

    public function download_kartu_img($encrypted_id = null)
    {
        $this->checkAuth();

        $real_id = decrypt_url($encrypted_id);
        $row = $this->db->table('guru')->where('guru_id', $real_id)->get()->getRow();

        if ($row) {
            $data = [
                'guru'           => $row, // Alias objek utama agar view tidak error "Undefined variable"
                'guru_id'        => $row->guru_id ?? '',
                'sett_apps'      => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
                'nip'            => $row->nip ?? '',
                'qr_code'        => $row->qr_code ?? '',
                'nama_guru'      => $row->nama_guru ?? '',
                'jk_kelamin'     => $row->jk_kelamin ?? '',
                'status_guru_id' => $row->status_guru_id ?? '',
                'alamat'         => $row->alamat ?? '',
                'no_hp'          => $row->no_hp ?? '',
                'tempat_lahir'   => $row->tempat_lahir ?? '',
                'tanggal_lahir'  => $row->tanggal_lahir ?? '',
                'photo'          => $row->photo ?? '',
                'download_mode'  => true, // Penanda agar skrip html2canvas berjalan otomatis
            ];

            // Kita arahkan ke view download kartu yang sudah ada skrip html2canvas-nya
            return view('guru/download_kartu_view', $data);
        } else {
            session()->setFlashdata('error', 'Data Guru Tidak Ditemukan');
            return redirect()->to(site_url('guru'));
        }
    }

    public function update_guru()
    {
        $this->checkAuth();

        // Ambil array guru_id yang dicentang dari checkbox
        $id_guru_array = $this->request->getPost('update');

        if (empty($id_guru_array)) {
            session()->setFlashdata('error', 'Tidak ada data guru yang dipilih.');
            return redirect()->back();
        }

        // =======================================================
        // 1. LOGIKA UNTUK DOWNLOAD MASSAL KARTU (GAMBAR)
        // =======================================================
        if ($this->request->getPost('download') == 'Y') {
            $guru_data = $this->db->table('guru')->whereIn('guru_id', $id_guru_array)->get()->getResult();

            $data = [
                'guru_data' => $guru_data,
                'sett_apps' => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
            ];

            // Pastikan Anda membuat/menyesuaikan view ini untuk merender html2canvas massal
            return view('guru/download_kartu_bulk_view', $data);
        }

        // =======================================================
        // 2. LOGIKA UNTUK CETAK MASSAL (PDF / PRINT)
        // =======================================================
        if ($this->request->getPost('cetak') == 'Y') {
            $guru_data = $this->db->table('guru')->whereIn('guru_id', $id_guru_array)->get()->getResult();

            $data = [
                'sett_apps' => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
                'guru_data' => $guru_data
            ];

            return view('guru/cetak_semua', $data);
        }

        // =======================================================
        // 3. LOGIKA UNTUK HAPUS MASSAL
        // =======================================================
        if ($this->request->getPost('hapus') == 'Y') {
            foreach ($id_guru_array as $id) {
                $guru = $this->db->table('guru')->where('guru_id', $id)->get()->getRow();
                if ($guru) {
                    // Hapus file fisik gambar dan QR Code
                    if ($guru->photo && $guru->photo != 'default.png' && file_exists(FCPATH . 'assets/img/guru/' . $guru->photo)) {
                        unlink(FCPATH . 'assets/img/guru/' . $guru->photo);
                    }
                    if ($guru->qr_code && file_exists(FCPATH . 'assets/img/qr/guru/' . $guru->qr_code)) {
                        unlink(FCPATH . 'assets/img/qr/guru/' . $guru->qr_code);
                    }

                    // Eksekusi Hapus Database User dan Guru
                    $this->db->table('user')->where('username', $guru->nip)->delete();
                    $this->db->table('guru')->where('guru_id', $id)->delete();
                }
            }
            session()->setFlashdata('message', 'Data guru terpilih berhasil dihapus.');
            return redirect()->back();
        }
    }
}
