<?php

namespace App\Controllers;

class Izin_sakit extends BaseController
{
    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function index()
    {
        $this->checkAuth();

        $data = [
            // --- UBAH BARIS INI: Tambahkan orderBy 'izin_sakit_id' DESC ---
            'izin_sakit_data' => $this->db->table('izin_sakit')->orderBy('izin_sakit_id', 'DESC')->get()->getResult(),
            'sett_apps'       => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
        ];

        return view('izin_sakit/izin_sakit_list', $data);
    }

    private function getSelectableUsers(): array
    {
        $users = $this->db->table('user')->where('level_id !=', 1)->get()->getResult();
        $siswaList = $this->db->table('siswa')
            ->select('siswa.nisn, siswa.nama_siswa, kelas.nama_kelas')
            ->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left')
            ->get()
            ->getResult();
        $guruList = $this->db->table('guru')->select('nip, nama_guru')->get()->getResult();
        $pegawaiList = $this->db->table('pegawai')->select('nip, nama_pegawai')->get()->getResult();

        $siswaMap = [];
        foreach ($siswaList as $s) {
            $siswaMap[$s->nisn] = $s;
        }
        $guruMap = [];
        foreach ($guruList as $g) {
            $guruMap[$g->nip] = $g;
        }
        $pegawaiMap = [];
        foreach ($pegawaiList as $p) {
            $pegawaiMap[$p->nip] = $p;
        }

        foreach ($users as $u) {
            if ($u->level_id == 2) {
                $dt = $guruMap[$u->username] ?? null;
                $u->nama_lengkap = $dt ? 'Guru - ' . $dt->nama_guru : 'Guru - Unknown';
            } elseif ($u->level_id == 3) {
                $dt = $pegawaiMap[$u->username] ?? null;
                $u->nama_lengkap = $dt ? 'Pegawai - ' . $dt->nama_pegawai : 'Pegawai - Unknown';
            } elseif ($u->level_id == 4) {
                $dt = $siswaMap[$u->username] ?? null;
                $kelasSuffix = ($dt && !empty($dt->nama_kelas)) ? ' (' . $dt->nama_kelas . ')' : '';
                $u->nama_lengkap = $dt ? 'Siswa - ' . $dt->nama_siswa . $kelasSuffix : 'Siswa - Unknown';
            } else {
                $u->nama_lengkap = $u->nama_lengkap ?? $u->username;
            }
        }

        return $users;
    }

    public function create()
    {
        $this->checkAuth();

        $data = [
            'button'        => 'Create',
            'action'        => base_url('izin_sakit/create_action'),
            'sett_apps'     => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
            'user_data'     => $this->getSelectableUsers(),
            'izin_sakit_id' => '',
            'user_id'       => '',
            'photo'         => '',
            'tanggal'       => date('Y-m-d'),
            'tanggal_lama'  => '',
            'keterangan'    => '',
            'deskripsi'     => '',
        ];

        return view('izin_sakit/izin_sakit_form', $data);
    }

    public function create_action()
    {
        $this->checkAuth();

        $isDev = (
            env('CI_ENVIRONMENT') === 'development' ||
            (isset($_SERVER['CI_ENVIRONMENT']) && $_SERVER['CI_ENVIRONMENT'] === 'development')
        );

        $items = $this->request->getPost('items');
        $allFiles = $this->request->getFiles();
        $photoFiles = isset($allFiles['photo_files']) && is_array($allFiles['photo_files'])
            ? $allFiles['photo_files']
            : [];

        $isLegacySingle = !is_array($items);
        if ($isLegacySingle) {
            $singleUser = $this->request->getPost('user_id');
            $items = [[
                'user_id'         => is_array($singleUser) ? $singleUser : [$singleUser],
                'tanggal'         => $this->request->getPost('tanggal'),
                'tanggal_selesai' => $this->request->getPost('tanggal_selesai'),
                'keterangan'      => $this->request->getPost('keterangan'),
                'deskripsi'       => $this->request->getPost('deskripsi'),
            ]];
            $legacyFile = $this->request->getFile('photo');
            if ($legacyFile) {
                $photoFiles = [0 => $legacyFile];
            }
        }

        $izinDir = FCPATH . 'assets/img/izin/';
        $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
        $seenPairs = [];
        $insertedCount = 0;
        $skippedDuplicate = 0;
        $skippedSunday = 0;
        $invalidRows = 0;

        foreach ($items as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }

            $rawUsers = $item['user_id'] ?? [];
            if (!is_array($rawUsers)) {
                $rawUsers = [$rawUsers];
            }
            $userIds = array_values(array_unique(array_filter(array_map('intval', $rawUsers), static fn ($v) => $v > 0)));

            $tglMulaiRaw   = trim((string) ($item['tanggal'] ?? ''));
            $tglSelesaiRaw = trim((string) ($item['tanggal_selesai'] ?? ''));
            $keterangan    = trim((string) ($item['keterangan'] ?? ''));
            $deskripsi     = trim((string) ($item['deskripsi'] ?? ''));

            if (empty($userIds) || $tglMulaiRaw === '' || $keterangan === '' || $deskripsi === '') {
                $invalidRows++;
                continue;
            }

            $tsMulai = strtotime($tglMulaiRaw);
            if ($tsMulai === false) {
                $invalidRows++;
                continue;
            }

            $tsSelesai = ($tglSelesaiRaw !== '') ? strtotime($tglSelesaiRaw) : $tsMulai;
            if ($tsSelesai === false) {
                $tsSelesai = $tsMulai;
            }

            if ($tsSelesai < $tsMulai) {
                [$tsMulai, $tsSelesai] = [$tsSelesai, $tsMulai];
            }

            // Batasi rentang maksimal 31 hari per baris sebagai pengaman
            $maxEnd = strtotime('+30 days', $tsMulai);
            if ($tsSelesai > $maxEnd) {
                $tsSelesai = $maxEnd;
            }

            $targetDates = [];
            for ($cur = $tsMulai; $cur <= $tsSelesai; $cur = strtotime('+1 day', $cur)) {
                if (!$isDev && date('l', $cur) === 'Sunday') {
                    $skippedSunday++;
                    continue;
                }
                $targetDates[] = date('Y-m-d', $cur);
            }

            if (empty($targetDates)) {
                continue;
            }

            $entriesToInsert = [];
            foreach ($userIds as $uid) {
                foreach ($targetDates as $tgl) {
                    $pairKey = $uid . '|' . $tgl;
                    if (isset($seenPairs[$pairKey])) {
                        $skippedDuplicate++;
                        continue;
                    }

                    $exists = $this->db->table('izin_sakit')
                        ->where('tanggal', $tgl)
                        ->where('user_id', $uid)
                        ->countAllResults();

                    if ($exists > 0) {
                        $skippedDuplicate++;
                        continue;
                    }

                    $seenPairs[$pairKey] = true;
                    $entriesToInsert[] = [
                        'user_id' => $uid,
                        'tanggal' => $tgl,
                    ];
                }
            }

            if (empty($entriesToInsert)) {
                continue;
            }

            $photoName = '';
            $file = $photoFiles[$idx] ?? null;
            if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE && $file->isValid() && !$file->hasMoved()) {
                $ext = strtolower((string) $file->getClientExtension());
                if (in_array($ext, $allowedExts, true)) {
                    if (!is_dir($izinDir)) {
                        mkdir($izinDir, 0755, true);
                    }
                    $photoName = $file->getRandomName();
                    $file->move($izinDir, $photoName);
                }
            }

            foreach ($entriesToInsert as $entry) {
                $this->db->table('izin_sakit')->insert([
                    'user_id'    => $entry['user_id'],
                    'photo'      => $photoName,
                    'keterangan' => $keterangan,
                    'tanggal'    => $entry['tanggal'],
                    'status'     => 'Waiting',
                    'deskripsi'  => $deskripsi,
                ]);
                $insertedCount++;
            }
        }

        $notes = [];
        if ($skippedDuplicate > 0) {
            $notes[] = "{$skippedDuplicate} dilewati karena sudah ada di tanggal tersebut";
        }
        if ($skippedSunday > 0) {
            $notes[] = "{$skippedSunday} hari Minggu dilewati";
        }
        if ($invalidRows > 0) {
            $notes[] = "{$invalidRows} baris belum lengkap dilewati";
        }
        $noteSuffix = !empty($notes) ? ' (' . implode('; ', $notes) . ')' : '';

        if ($insertedCount > 0) {
            session()->setFlashdata('message', "Berhasil menyimpan {$insertedCount} pengajuan Izin/Sakit." . $noteSuffix);
        } else {
            $errMsg = 'Tidak ada pengajuan baru yang disimpan.';
            if ($skippedDuplicate > 0 && $skippedSunday === 0 && $invalidRows === 0) {
                $errMsg = 'Seluruh data yang dipilih sudah terdaftar pada tanggal tersebut.';
            } elseif ($skippedSunday > 0 && $skippedDuplicate === 0 && $invalidRows === 0) {
                $errMsg = 'Tidak bisa mengajukan izin/sakit pada hari Minggu.';
            } elseif (!empty($notes)) {
                $errMsg .= $noteSuffix;
            }
            session()->setFlashdata('error', $errMsg);
        }

        return redirect()->to('/izin_sakit');
    }

    public function update($id)
    {
        $this->checkAuth();
        $real_id = decrypt_url($id);
        $row = $this->db->table('izin_sakit')->where('izin_sakit_id', $real_id)->get()->getRow();

        if (!$row) {
            session()->setFlashdata('error', 'Record Not Found');
            return redirect()->to('/izin_sakit');
        }

        $data = [
            'button'        => 'Update',
            'action'        => base_url('izin_sakit/update_action'),
            'sett_apps'     => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
            'user_data'     => $this->getSelectableUsers(),
            'izin_sakit_id' => $row->izin_sakit_id,
            'user_id'       => $row->user_id,
            'photo'         => $row->photo,
            'tanggal'       => $row->tanggal,
            'tanggal_lama'  => $row->tanggal,
            'keterangan'    => $row->keterangan,
            'deskripsi'     => $row->deskripsi,
        ];

        return view('izin_sakit/izin_sakit_form', $data);
    }

    public function update_action()
    {
        $this->checkAuth();
        $izin_sakit_id = $this->request->getPost('izin_sakit_id');
        $user_id = $this->request->getPost('user_id');
        $tanggal = $this->request->getPost('tanggal');
        $tanggal_lama = $this->request->getPost('tanggal_lama');

        if ($tanggal != $tanggal_lama) {
            $jml = $this->db->table('izin_sakit')->where('tanggal', $tanggal)->where('user_id', $user_id)->countAllResults();
            if ($jml > 0) {
                session()->setFlashdata('error', 'Sudah ada data pada hari tersebut');
                return redirect()->to('/izin_sakit');
            }
        }

        $row = $this->db->table('izin_sakit')->where('izin_sakit_id', $izin_sakit_id)->get()->getRow();
        $photo = $this->request->getPost('photo_lama');

        $file = $this->request->getFile('photo');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $izinDir = FCPATH . 'assets/img/izin/';
            if (!is_dir($izinDir)) {
                mkdir($izinDir, 0755, true);
            }
            $photo = $file->getRandomName();
            $file->move($izinDir, $photo);

            // Hapus foto lama jika tidak lagi digunakan baris lain
            if (!empty($row->photo) && file_exists(FCPATH . 'assets/img/izin/' . $row->photo)) {
                $stillUsed = $this->db->table('izin_sakit')
                    ->where('photo', $row->photo)
                    ->where('izin_sakit_id !=', $izin_sakit_id)
                    ->countAllResults();
                if ($stillUsed === 0) {
                    unlink(FCPATH . 'assets/img/izin/' . $row->photo);
                }
            }
        }

        $this->db->table('izin_sakit')->where('izin_sakit_id', $izin_sakit_id)->update([
            'user_id'    => $user_id,
            'photo'      => $photo,
            'keterangan' => $this->request->getPost('keterangan'),
            'tanggal'    => $tanggal,
            'deskripsi'  => $this->request->getPost('deskripsi'),
        ]);

        session()->setFlashdata('message', 'Update Record Success');
        return redirect()->to('/izin_sakit');
    }

    public function delete($id)
    {
        $this->checkAuth();
        $real_id = decrypt_url($id);
        $row = $this->db->table('izin_sakit')->where('izin_sakit_id', $real_id)->get()->getRow();

        if ($row) {
            // Hapus file fisik bukti surat hanya jika tidak digunakan baris lain
            if ($row->photo != null && $row->photo != '') {
                $stillUsed = $this->db->table('izin_sakit')
                    ->where('photo', $row->photo)
                    ->where('izin_sakit_id !=', $real_id)
                    ->countAllResults();
                $target_file = FCPATH . 'assets/img/izin/' . $row->photo;
                if ($stillUsed === 0 && file_exists($target_file)) {
                    unlink($target_file);
                }
            }

            $this->db->table('izin_sakit')->where('izin_sakit_id', $real_id)->delete();
            session()->setFlashdata('message', 'Delete Record Success');
        } else {
            session()->setFlashdata('error', 'Record Not Found');
        }
        return redirect()->to('/izin_sakit');
    }

    public function update_status()
    {
        $this->checkAuth();
        $izin_sakit_id = $this->request->getPost('izin_sakit_id');
        $status = $this->request->getPost('status');

        $row = $this->db->table('izin_sakit')->where('izin_sakit_id', $izin_sakit_id)->get()->getRow();
        if (!$row) return redirect()->to('/izin_sakit');

        $jml = $this->db->table('absen')->where('tanggal', $row->tanggal)->where('user_id', $row->user_id)->countAllResults();

        // Ambil Data Profil User
        $user = $this->db->table('user')->where('user_id', $row->user_id)->get()->getRow();
        $nama_user = 'Siswa/Pegawai';
        $no_hp = '';

        if ($user) {
            if ($user->level_id == 4) { // Jika Siswa
                $profil = $this->db->table('siswa')->where('nisn', $user->username)->get()->getRow();
                $nama_user = $profil ? $profil->nama_siswa : 'Unknown';
                $no_hp = $profil ? $profil->no_hp_wali_siswa : '';
            } else { // Jika Guru/Pegawai (opsional untuk notif)
                // Bisa dikembangkan jika guru juga punya wali/nomor sendiri
            }
        }

        if ($jml > 0) {
            session()->setFlashdata('error', 'Sudah ada data absen pada tanggal tersebut.');
        } else {
            // Update tabel Izin Sakit
            $this->db->table('izin_sakit')->where('izin_sakit_id', $izin_sakit_id)->update(['status' => $status]);

            if ($status == 'Approved') {
                $this->db->table('absen')->insert([
                    'user_id'      => $row->user_id,
                    'tanggal'      => $row->tanggal,
                    'keterangan'   => $row->keterangan,
                    'point'        => 1,
                    'point_pulang' => 1,
                ]);
            }

            // Kirim Pesan WA
            $setting = $this->db->table('app_setting')->where('id', 1)->get()->getRow();
            if ($setting && $setting->wa_blast == 'Aktif' && !empty($no_hp)) {
                $status_txt = ($status == 'Approved') ? 'di Setujui' : 'di Tolak';
                $pesan = "Assalamualaikum Wr Wb Bapak/Ibu wali murid. Pengajuan surat {$row->keterangan} Ananda *{$nama_user}* pada tanggal *{$row->tanggal}* {$status_txt} oleh Admin. Salam sehat selalu.";

                $this->db->table('notif')->insert([
                    'no_hp' => $no_hp,
                    'pesan' => $pesan
                ]);
            }
            session()->setFlashdata('message', 'Status Izin/Sakit Terupdate!');
        }
        return redirect()->to('/izin_sakit');
    }

    public function approved_all_data()
    {
        $this->checkAuth();
        $allData = $this->db->table('izin_sakit')->where('status', 'Waiting')->get()->getResult();
        $setting = $this->db->table('app_setting')->where('id', 1)->get()->getRow();

        foreach ($allData as $row) {
            $jml = $this->db->table('absen')->where('tanggal', $row->tanggal)->where('user_id', $row->user_id)->countAllResults();

            if ($jml == 0) {
                // Update ke Approved
                $this->db->table('izin_sakit')->where('izin_sakit_id', $row->izin_sakit_id)->update(['status' => 'Approved']);

                // Masukkan ke Absen
                $this->db->table('absen')->insert([
                    'user_id'      => $row->user_id,
                    'tanggal'      => $row->tanggal,
                    'keterangan'   => $row->keterangan,
                    'point'        => 1,
                    'point_pulang' => 1,
                ]);

                // Notifikasi WA
                $user = $this->db->table('user')->where('user_id', $row->user_id)->get()->getRow();
                if ($user && $user->level_id == 4 && $setting->wa_blast == 'Aktif') {
                    $profil = $this->db->table('siswa')->where('nisn', $user->username)->get()->getRow();
                    if ($profil && !empty($profil->no_hp_wali_siswa)) {
                        $pesan = "Assalamualaikum Wr Wb Bapak/Ibu wali murid. Pengajuan surat {$row->keterangan} Ananda *{$profil->nama_siswa}* pada tanggal *{$row->tanggal}* di Setujui oleh Admin secara otomatis. Terimakasih.";
                        $this->db->table('notif')->insert([
                            'no_hp' => $profil->no_hp_wali_siswa,
                            'pesan' => $pesan
                        ]);
                    }
                }
            }
        }

        session()->setFlashdata('message', 'Semua data Izin/Sakit berhasil di-Approved.');
        return redirect()->to('/izin_sakit');
    }

    public function download($gambar)
    {
        $this->checkAuth();
        return $this->response->download(FCPATH . 'assets/img/izin/' . $gambar, null);
    }

    public function detail_siswa()
    {
        $this->checkAuth();
        $user_id = $this->request->getPost('user_id');

        // Eksekusi JOIN manual yang ekuivalen dengan CI3
        $data = $this->db->table('user')
            ->select('siswa.*, kelas.nama_kelas')
            ->join('siswa', 'siswa.nisn = user.username')
            ->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left')
            ->where('user.user_id', $user_id)
            ->get()
            ->getRowArray();

        if ($data) {
            return $this->response->setJSON(['status' => 'success', 'data' => $data]);
        }

        return $this->response->setJSON(['status' => 'error']);
    }
}
