<?php

namespace App\Controllers;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Pegawai extends BaseController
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
            'pegawai_data' => $this->db->table('pegawai')->get()->getResult(),
            'sett_apps'    => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
        ];
        return view('pegawai/pegawai_list', $data);
    }

    public function create()
    {
        $this->checkAuth();
        $data = [
            'button'            => 'Create',
            'status_pegawai'    => $this->db->table('status_pegawai')->get()->getResult(),
            'sett_apps'         => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
            'action'            => base_url('pegawai/create_action'),
            'pegawai_id'        => '',
            'nip' => '',
            'nama_pegawai' => '',
            'jk_kelamin' => '',
            'status_pegawai_id' => '',
            'alamat' => '',
            'no_hp' => '',
            'tempat_lahir' => '',
            'tanggal_lahir'     => '',
            'photo' => '',
            'password' => '',
        ];
        return view('pegawai/pegawai_form', $data);
    }

    public function create_action()
    {
        $this->checkAuth();

        if (!$this->validate(['nip' => 'required|is_unique[pegawai.nip]|is_unique[user.username]', 'nama_pegawai' => 'required', 'password' => 'required'])) {
            session()->setFlashdata('error', 'Validasi gagal. Pastikan NIP unik.');
            return redirect()->to('/pegawai/create');
        }

        $nip = $this->request->getPost('nip');
        $nama_pegawai = $this->request->getPost('nama_pegawai');

        $this->db->table('user')->insert([
            'password' => sha1($this->request->getPost('password')),
            'username' => $nip,
            'level_id' => 3
        ]);

        $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $nama_pegawai);
        $image_name = $nip . '_' . $safeNama . '.png';
        $qrDir = FCPATH . 'assets/img/qr/pegawai/';
        if (!is_dir($qrDir)) {
            mkdir($qrDir, 0755, true);
        }
        $qrData = @file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=' . urlencode($nip));
        if ($qrData !== false) {
            file_put_contents($qrDir . $image_name, $qrData);
        }

        $photoName = 'default.png';
        $file = $this->request->getFile('photo');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $photoDir = FCPATH . 'assets/img/pegawai/';
            if (!is_dir($photoDir)) {
                mkdir($photoDir, 0755, true);
            }
            $photoName = $file->getRandomName();
            $file->move($photoDir, $photoName);
        }

        $this->db->table('pegawai')->insert([
            'nip'               => $nip,
            'nama_pegawai'      => $nama_pegawai,
            'jk_kelamin'        => $this->request->getPost('jk_kelamin'),
            'status_pegawai_id' => $this->request->getPost('status_pegawai_id'),
            'alamat'            => $this->request->getPost('alamat'),
            'no_hp'             => $this->request->getPost('no_hp'),
            'tempat_lahir'      => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir'     => $this->request->getPost('tanggal_lahir'),
            'photo'             => $photoName,
            'qr_code'           => $image_name,
        ]);

        session()->setFlashdata('message', 'Create Record Success');
        return redirect()->to('/pegawai');
    }

    public function update($id)
    {
        $this->checkAuth();
        $row = $this->db->table('pegawai')->where('pegawai_id', decrypt_url($id))->get()->getRow();

        if ($row) {
            $data = [
                'button'            => 'Update',
                'status_pegawai'    => $this->db->table('status_pegawai')->get()->getResult(),
                'sett_apps'         => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
                'action'            => base_url('pegawai/update_action'),
                'pegawai_id'        => $row->pegawai_id,
                'nip'               => $row->nip,
                'nip_lama'          => $row->nip,
                'nama_pegawai'      => $row->nama_pegawai,
                'jk_kelamin'        => $row->jk_kelamin,
                'status_pegawai_id' => $row->status_pegawai_id,
                'alamat'            => $row->alamat,
                'no_hp'             => $row->no_hp,
                'tempat_lahir'      => $row->tempat_lahir,
                'tanggal_lahir'     => $row->tanggal_lahir,
                'photo'             => $row->photo ?: 'default.png',
            ];
            return view('pegawai/pegawai_form', $data);
        }
        return redirect()->to('/pegawai');
    }

    public function update_action()
    {
        $this->checkAuth();
        $pegawai_id = $this->request->getPost('pegawai_id');
        $nip_lama = $this->request->getPost('nip_lama');
        $nip = $this->request->getPost('nip');
        $nama_pegawai = $this->request->getPost('nama_pegawai');

        $rules = ['nama_pegawai' => 'required'];
        if ($nip != $nip_lama) {
            $rules['nip'] = 'required|is_unique[pegawai.nip]|is_unique[user.username]';
        }

        if (!$this->validate($rules)) {
            session()->setFlashdata('error', 'Validasi gagal. Pastikan NIP unik.');
            return redirect()->to('/pegawai/update/' . encrypt_url($pegawai_id));
        }

        $userData = ['username' => $nip, 'level_id' => 3];
        if (!empty($this->request->getPost('password'))) {
            $userData['password'] = sha1($this->request->getPost('password'));
        }
        $this->db->table('user')->where('username', $nip_lama)->update($userData);

        $row = $this->db->table('pegawai')->where('pegawai_id', $pegawai_id)->get()->getRow();
        $image_name = $row->qr_code;

        if ($nip != $nip_lama || $nama_pegawai != $row->nama_pegawai) {
            if ($row->qr_code && file_exists(FCPATH . 'assets/img/qr/pegawai/' . $row->qr_code)) {
                unlink(FCPATH . 'assets/img/qr/pegawai/' . $row->qr_code);
            }
            $safeNama = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $nama_pegawai);
            $image_name = $nip . '_' . $safeNama . '.png';
            $qrDir = FCPATH . 'assets/img/qr/pegawai/';
            if (!is_dir($qrDir)) {
                mkdir($qrDir, 0755, true);
            }
            $qrData = @file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=' . urlencode($nip));
            if ($qrData !== false) {
                file_put_contents($qrDir . $image_name, $qrData);
            }
        }

        $photoName = $this->request->getPost('photo_lama');
        $file = $this->request->getFile('photo');

        // Siapkan array data update untuk tabel pegawai
        $updateData = [
            'nip'               => $nip,
            'nama_pegawai'      => $nama_pegawai,
            'jk_kelamin'        => $this->request->getPost('jk_kelamin'),
            'status_pegawai_id' => $this->request->getPost('status_pegawai_id'),
            'alamat'            => $this->request->getPost('alamat'),
            'no_hp'             => $this->request->getPost('no_hp'),
            'tempat_lahir'      => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir'     => $this->request->getPost('tanggal_lahir'),
            'qr_code'           => $image_name,
        ];

        if ($file && $file->isValid() && !$file->hasMoved()) {
            if ($photoName && $photoName != 'default.png' && file_exists(FCPATH . 'assets/img/pegawai/' . $photoName)) {
                unlink(FCPATH . 'assets/img/pegawai/' . $photoName);
            }
            $photoDir = FCPATH . 'assets/img/pegawai/';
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

        // Eksekusi update database pegawai
        $this->db->table('pegawai')->where('pegawai_id', $pegawai_id)->update($updateData);

        session()->setFlashdata('message', 'Update Record Success');
        return redirect()->to('/pegawai');
    }

    public function delete($id)
    {
        $this->checkAuth();
        $row = $this->db->table('pegawai')->where('pegawai_id', decrypt_url($id))->get()->getRow();

        if ($row) {
            if ($row->photo && $row->photo != 'default.png' && file_exists(FCPATH . 'assets/img/pegawai/' . $row->photo)) {
                unlink(FCPATH . 'assets/img/pegawai/' . $row->photo);
            }
            if ($row->qr_code && file_exists(FCPATH . 'assets/img/qr/pegawai/' . $row->qr_code)) {
                unlink(FCPATH . 'assets/img/qr/pegawai/' . $row->qr_code);
            }

            $this->db->table('pegawai')->where('pegawai_id', $row->pegawai_id)->delete();
            $this->db->table('user')->where('username', $row->nip)->delete();

            session()->setFlashdata('message', 'Delete Record Success');
        } else {
            session()->setFlashdata('error', 'Record Not Found');
        }
        return redirect()->to('/pegawai');
    }

    public function excel()
    {
        $this->checkAuth();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Setup Header Tabel
        $headers = ['No', 'NIP', 'Nama Pegawai', 'Jenis Kelamin', 'Status Pegawai', 'Alamat', 'No HP', 'Tempat Lahir', 'Tanggal Lahir'];

        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '1', $h);
            $col++;
        }

        $pegawai_data = $this->db->table('pegawai')
            ->select('pegawai.*, status_pegawai.nama_status_pegawai')
            ->join('status_pegawai', 'status_pegawai.status_pegawai_id = pegawai.status_pegawai_id', 'left')
            ->orderBy('pegawai.nama_pegawai', 'ASC')
            ->get()->getResult();

        $no = 1;
        $numrow = 2;

        foreach ($pegawai_data as $data) {
            $sheet->setCellValue('A' . $numrow, $no++);
            $sheet->setCellValueExplicit('B' . $numrow, (string)($data->nip ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $numrow, $data->nama_pegawai ?? '');
            $sheet->setCellValue('D' . $numrow, $data->jk_kelamin ?? '');
            $sheet->setCellValue('E' . $numrow, $data->nama_status_pegawai ?? '');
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
        $sheet->setTitle("Data Pegawai");

        $filename = 'Data Pegawai ' . date('Y-m-d') . '.xlsx';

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
            return $this->response->setJSON([
                'status' => 'no',
                'message' => 'Error loading file: ' . $e->getMessage()
            ]);
        }

        $sheet      = $objExcel->getActiveSheet()->toArray(null, true, true, true);
        $validRows  = [];
        $seenNip    = [];
        $slotPlaced = false;

        for ($i = 3; $i <= count($sheet); $i++) {
            $identity_number = trim((string) ($sheet[$i]['A'] ?? ''));
            $nama_pegawai    = trim((string) ($sheet[$i]['B'] ?? ''));
            $jenis_kelamin   = trim((string) ($sheet[$i]['C'] ?? ''));
            $status_pegawai  = trim((string) ($sheet[$i]['D'] ?? ''));
            $alamat          = trim((string) ($sheet[$i]['E'] ?? ''));
            $no_hp           = trim((string) ($sheet[$i]['F'] ?? ''));
            $tempat_lahir    = trim((string) ($sheet[$i]['G'] ?? ''));
            $tanggal_lahir   = trim((string) ($sheet[$i]['H'] ?? ''));
            $password        = trim((string) ($sheet[$i]['I'] ?? ''));

            if ($identity_number === '' && $nama_pegawai === '') continue;

            $cekdatadidb = ($identity_number !== '')
                ? $this->db->table('user')->where('username', $identity_number)->get()->getRow()
                : null;
            $isDuplicateInFile = ($identity_number !== '' && isset($seenNip[$identity_number]));

            if ($identity_number === '' || $cekdatadidb || $isDuplicateInFile) {
                $str .= '<tr class="bg-danger not-allowed-to-insert-excel text-white">
                            <td>' . esc($identity_number) . '</td>
                            <td>' . esc($nama_pegawai) . '</td>
                            <td>' . esc($jenis_kelamin) . '</td>
                            <td>' . esc($status_pegawai) . '</td>
                            <td>' . esc($alamat) . '</td>
                            <td>' . esc($no_hp) . '</td>
                            <td>' . esc($tempat_lahir) . '</td>
                            <td>' . esc($tanggal_lahir) . '</td>
                            <td>' . esc($password) . '</td>
                        </tr>';
            } else {
                $seenNip[$identity_number] = true;
                $validRows[] = [
                    'nip'            => $identity_number,
                    'nama_pegawai'   => $nama_pegawai,
                    'jenis_kelamin'  => $jenis_kelamin,
                    'status_pegawai' => $status_pegawai,
                    'alamat'         => $alamat,
                    'no_hp'          => $no_hp,
                    'tempat_lahir'   => $tempat_lahir,
                    'tanggal_lahir'  => $tanggal_lahir,
                    'password'       => $password,
                ];

                $slot = '';
                if (!$slotPlaced) {
                    $slot = '<!--IMPORT_PAYLOAD_SLOT-->';
                    $slotPlaced = true;
                }

                // Kirim payload JSON tunggal agar tidak terpotong batas max_input_vars PHP
                $str .= '<tr>
                            <td>' . $slot . esc($identity_number) . '</td>
                            <td>' . esc($nama_pegawai) . '</td>
                            <td>' . esc($jenis_kelamin) . '</td>
                            <td>' . esc($status_pegawai) . '</td>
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

        if (file_exists($inputFileName)) {
            @unlink($inputFileName);
        }

        return $this->response->setJSON([
            'status' => 'ok',
            'data'   => $str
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
                $nama_pegawai   = (array) ($this->request->getPost('nama_pegawai') ?? []);
                $jenis_kelamin  = (array) ($this->request->getPost('jenis_kelamin') ?? []);
                $status_pegawai = (array) ($this->request->getPost('status_pegawai') ?? []);
                $alamat         = (array) ($this->request->getPost('alamat') ?? []);
                $no_hp          = (array) ($this->request->getPost('no_hp') ?? []);
                $tempat_lahir   = (array) ($this->request->getPost('tempat_lahir') ?? []);
                $tanggal_lahir  = (array) ($this->request->getPost('tanggal_lahir') ?? []);
                $password       = (array) ($this->request->getPost('password') ?? []);

                foreach ($nip as $key => $val) {
                    $rows[] = [
                        'nip'            => (string) ($val ?? ''),
                        'nama_pegawai'   => (string) ($nama_pegawai[$key] ?? ''),
                        'jenis_kelamin'  => (string) ($jenis_kelamin[$key] ?? ''),
                        'status_pegawai' => (string) ($status_pegawai[$key] ?? ''),
                        'alamat'         => (string) ($alamat[$key] ?? ''),
                        'no_hp'          => (string) ($no_hp[$key] ?? ''),
                        'tempat_lahir'   => (string) ($tempat_lahir[$key] ?? ''),
                        'tanggal_lahir'  => (string) ($tanggal_lahir[$key] ?? ''),
                        'password'       => (string) ($password[$key] ?? ''),
                    ];
                }
            }
        }

        if (empty($rows)) {
            session()->setFlashdata('error', 'Tidak ada data valid yang diimpor.');
            return redirect()->to('/pegawai');
        }

        $qrPath = FCPATH . 'assets/img/qr/pegawai/';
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

            $namaPegawaiVal = (string) ($row['nama_pegawai'] ?? '');
            $jkRaw          = (string) ($row['jenis_kelamin'] ?? '');
            $passVal        = (string) ($row['password'] ?? $nipVal);
            $tglRaw         = trim((string) ($row['tanggal_lahir'] ?? ''));
            $tsLahir        = $tglRaw !== '' ? strtotime($tglRaw) : false;

            // Insert User Login (level 3 = Pegawai)
            $this->db->table('user')->insert([
                'password' => sha1($passVal),
                'username' => $nipVal,
                'level_id' => 3
            ]);

            // Generate QR Code
            $safeNama   = preg_replace('/[^A-Za-z0-9_\-]/', '_', $namaPegawaiVal);
            $image_name = $nipVal . '_' . $safeNama . '.png';
            $qrData     = @file_get_contents('https://api.qrserver.com/v1/create-qr-code/?size=500x500&data=' . urlencode($nipVal), false, $qrContext);
            if ($qrData !== false) {
                file_put_contents($qrPath . $image_name, $qrData);
            }

            // Insert Data Pegawai
            $this->db->table('pegawai')->insert([
                'nip'               => $nipVal,
                'nama_pegawai'      => $namaPegawaiVal,
                'jk_kelamin'        => ($jkRaw == 'Laki-laki' || $jkRaw == 'L') ? 'L' : 'P',
                'status_pegawai_id' => (string) ($row['status_pegawai'] ?? ''),
                'alamat'            => (string) ($row['alamat'] ?? ''),
                'no_hp'             => (string) ($row['no_hp'] ?? ''),
                'tempat_lahir'      => (string) ($row['tempat_lahir'] ?? ''),
                'tanggal_lahir'     => $tsLahir !== false ? date('Y-m-d', $tsLahir) : null,
                'photo'             => 'default.png',
                'qr_code'           => $image_name,
            ]);

            $insertedCount++;
        }

        session()->setFlashdata('message', 'Import Data Excel Berhasil! (' . $insertedCount . ' pegawai ditambahkan)');
        return redirect()->to('/pegawai');
    }
}