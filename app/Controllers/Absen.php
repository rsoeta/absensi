<?php

namespace App\Controllers;

class Absen extends BaseController
{
    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Builder dasar data absen sesuai level user (2=Guru, 3=Pegawai, 4=Siswa)
     */
    private function buildAbsenBaseQuery(int $level_id)
    {
        $builder = $this->db->table('absen');
        $builder->select('absen.*, user.level_id, user.username');

        if ($level_id === 2) {
            $builder->select('guru.nama_guru as nama_lengkap');
            $builder->join('user', 'user.user_id = absen.user_id');
            $builder->join('guru', 'guru.nip = user.username', 'left');
        } elseif ($level_id === 3) {
            $builder->select('pegawai.nama_pegawai as nama_lengkap');
            $builder->join('user', 'user.user_id = absen.user_id');
            $builder->join('pegawai', 'pegawai.nip = user.username', 'left');
        } elseif ($level_id === 4) {
            $builder->select('siswa.nama_siswa as nama_lengkap, kelas.nama_kelas');
            $builder->join('user', 'user.user_id = absen.user_id');
            $builder->join('siswa', 'siswa.nisn = user.username', 'left');
            $builder->join('kelas', 'kelas.kelas_id = siswa.kelas_id', 'left');
        }

        $builder->where('user.level_id', $level_id);
        return $builder;
    }

    /**
     * Terapkan filter pencarian DataTables pada query absen
     */
    private function applyAbsenSearch($builder, int $level_id, string $search): void
    {
        if ($search === '') {
            return;
        }

        $builder->groupStart();
        if ($level_id === 2) {
            $builder->like('guru.nama_guru', $search);
        } elseif ($level_id === 3) {
            $builder->like('pegawai.nama_pegawai', $search);
        } elseif ($level_id === 4) {
            $builder->like('siswa.nama_siswa', $search);
            $builder->orLike('kelas.nama_kelas', $search);
        }
        $builder->orLike('user.username', $search);
        $builder->orLike('absen.tanggal', $search);
        $builder->orLike('absen.keterangan', $search);
        $builder->orLike('absen.status_masuk', $search);
        $builder->orLike('absen.status_pulang', $search);
        $builder->groupEnd();
    }

    /**
     * Ambil 10 baris pertama secepat mungkin + total baris untuk SSR + deferLoading DataTables
     *
     * @return array{rows: array<int, object>, total: int}
     */
    private function getInitialAbsenPage(int $level_id, int $limit = 10): array
    {
        $total = $this->db->table('absen')
            ->join('user', 'user.user_id = absen.user_id')
            ->where('user.level_id', $level_id)
            ->countAllResults();

        $builder = $this->buildAbsenBaseQuery($level_id);
        $builder->orderBy('absen.tanggal', 'DESC');
        $builder->orderBy('COALESCE(absen.jam_pulang, absen.jam_masuk)', 'DESC', false);
        $builder->orderBy('absen.absen_id', 'DESC');
        $builder->limit($limit, 0);

        return [
            'rows'  => $builder->get()->getResult(),
            'total' => (int) $total,
        ];
    }

    /**
     * Format 1 baris object absen menjadi array 8 kolom HTML standar DataTables
     */
    private function formatAbsenRowForTable(object $absen, int $no, int $level_id): array
    {
        $namaLengkap = esc((string) ($absen->nama_lengkap ?? 'Unknown'));
        $kelasBadge  = ($level_id === 4 && !empty($absen->nama_kelas))
            ? '<br><small class="text-muted fw-normal">' . esc((string) $absen->nama_kelas) . '</small>'
            : '';

        $tglTs   = !empty($absen->tanggal) ? strtotime((string) $absen->tanggal) : false;
        $tglHtml = $tglTs !== false ? date('d-M-Y', $tglTs) : esc((string) ($absen->tanggal ?? '-'));

        $ketHtml = esc((string) ($absen->keterangan ?? '-'));

        // Kolom Masuk
        $jamMasuk   = esc((string) ($absen->jam_masuk ?? '-'));
        $statusM    = (string) ($absen->status_masuk ?? '');
        if ($statusM === 'Terlambat') {
            $badgeMasuk = '<span class="badge bg-danger mb-1">Terlambat</span>';
        } elseif ($statusM === 'Tepat Waktu' || $statusM === 'Hadir') {
            $badgeMasuk = '<span class="badge bg-success mb-1">Tepat Waktu</span>';
        } else {
            $badgeMasuk = '<span class="badge bg-secondary mb-1">Tidak Ada</span>';
        }

        $aksiMasuk = '';
        if (!empty($absen->photo_masuk)) {
            $aksiMasuk .= '<a href="javascript:;" class="btn btn-xs btn-info text-white shadow-sm view_data" data-bs-toggle="modal" data-bs-target="#modal-dialog3" data-photo="' . esc((string) $absen->photo_masuk, 'attr') . '" title="Lihat Selfie Masuk"><i class="fas fa-camera"></i></a>';
        }
        if (!empty($absen->lat_masuk) && !empty($absen->long_masuk)) {
            $mapsMasuk = 'https://maps.google.com/?q=' . rawurlencode((string) $absen->lat_masuk . ',' . (string) $absen->long_masuk);
            $aksiMasuk .= '<a href="' . esc($mapsMasuk, 'attr') . '" target="_blank" class="btn btn-xs btn-success shadow-sm" title="Lihat Peta Masuk"><i class="fa fa-map-marker-alt"></i></a>';
        }
        $masukHtml = '<span class="d-block fw-bold text-primary mb-1">' . $jamMasuk . '</span>'
            . $badgeMasuk
            . '<div class="d-flex justify-content-center gap-1 mt-1">' . $aksiMasuk . '</div>';

        // Kolom Pulang
        $jamPulang = esc((string) ($absen->jam_pulang ?? '-'));
        $statusP   = (string) ($absen->status_pulang ?? '');
        if ($statusP === 'Terlambat') {
            $badgePulang = '<span class="badge bg-danger mb-1">Terlambat</span>';
        } elseif ($statusP === 'Tepat Waktu' || $statusP === 'Hadir') {
            $badgePulang = '<span class="badge bg-success mb-1">Tepat Waktu</span>';
        } else {
            $badgePulang = '<span class="badge bg-secondary mb-1">Tidak Ada</span>';
        }

        $aksiPulang = '';
        if (!empty($absen->photo_pulang)) {
            $aksiPulang .= '<a href="javascript:;" class="btn btn-xs btn-info text-white shadow-sm view_data" data-bs-toggle="modal" data-bs-target="#modal-dialog3" data-photo="' . esc((string) $absen->photo_pulang, 'attr') . '" title="Lihat Selfie Pulang"><i class="fas fa-camera"></i></a>';
        }
        if (!empty($absen->lat_pulang) && !empty($absen->long_pulang)) {
            $mapsPulang = 'https://maps.google.com/?q=' . rawurlencode((string) $absen->lat_pulang . ',' . (string) $absen->long_pulang);
            $aksiPulang .= '<a href="' . esc($mapsPulang, 'attr') . '" target="_blank" class="btn btn-xs btn-success shadow-sm" title="Lihat Peta Pulang"><i class="fa fa-map-marker-alt"></i></a>';
        }
        $pulangHtml = '<span class="d-block fw-bold text-primary mb-1">' . $jamPulang . '</span>'
            . $badgePulang
            . '<div class="d-flex justify-content-center gap-1 mt-1">' . $aksiPulang . '</div>';

        $pointHtml = '<small class="fw-bold">' . esc((string) ($absen->point ?? 0)) . ' | ' . esc((string) ($absen->point_pulang ?? 0)) . '</small>';

        $absenId   = (int) $absen->absen_id;
        $editUrl   = base_url('absen/update/' . $absenId . '/' . $level_id);
        $deleteUrl = base_url('absen/delete/' . $absenId . '/' . $level_id);
        $actionHtml = '<a href="' . esc($editUrl, 'attr') . '" class="btn btn-primary btn-sm mb-1 me-1" title="Edit Data"><i class="fas fa-pencil-alt"></i></a>'
            . '<a href="' . esc($deleteUrl, 'attr') . '" class="btn btn-danger btn-sm mb-1 btn-delete-absen" title="Hapus Data"><i class="fas fa-trash-alt"></i></a>';

        return [
            (string) $no,
            $namaLengkap . $kelasBadge,
            $tglHtml,
            $ketHtml,
            $masukHtml,
            $pulangHtml,
            $pointHtml,
            $actionHtml,
        ];
    }

    public function guru()
    {
        $this->checkAuth();
        $page = $this->getInitialAbsenPage(2, 10);
        $data = [
            'absen_data'    => $page['rows'],
            'total_records' => $page['total'],
            'level_id'      => 2,
            'sett_apps'     => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
        ];
        return view('absen/absen_list', $data);
    }

    public function pegawai()
    {
        $this->checkAuth();
        $page = $this->getInitialAbsenPage(3, 10);
        $data = [
            'absen_data'    => $page['rows'],
            'total_records' => $page['total'],
            'level_id'      => 3,
            'sett_apps'     => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
        ];
        return view('absen/absen_list', $data);
    }

    public function siswa()
    {
        $this->checkAuth();
        $page = $this->getInitialAbsenPage(4, 10);
        $data = [
            'absen_data'    => $page['rows'],
            'total_records' => $page['total'],
            'level_id'      => 4,
            'sett_apps'     => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
        ];
        return view('absen/absen_list', $data);
    }

    /**
     * Endpoint Server-Side Pagination + Prefetch DataTables untuk /absen/{guru|pegawai|siswa}
     */
    public function datatables($level_id)
    {
        $this->checkAuth();

        $levelId = (int) $level_id;
        if (!in_array($levelId, [2, 3, 4], true)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Level tidak valid']);
        }

        $draw   = (int) ($this->request->getPost('draw') ?? 1);
        $start  = max(0, (int) ($this->request->getPost('start') ?? 0));
        $length = (int) ($this->request->getPost('length') ?? 10);
        if ($length < 1 || $length > 100) {
            $length = 10;
        }

        $searchArr   = $this->request->getPost('search');
        $searchValue = is_array($searchArr) ? trim((string) ($searchArr['value'] ?? '')) : '';

        $recordsTotal = (int) $this->db->table('absen')
            ->join('user', 'user.user_id = absen.user_id')
            ->where('user.level_id', $levelId)
            ->countAllResults();

        if ($searchValue === '') {
            $recordsFiltered = $recordsTotal;
        } else {
            $filteredBuilder = $this->buildAbsenBaseQuery($levelId);
            $this->applyAbsenSearch($filteredBuilder, $levelId, $searchValue);
            $recordsFiltered = (int) $filteredBuilder->countAllResults();
        }

        $builder = $this->buildAbsenBaseQuery($levelId);
        $this->applyAbsenSearch($builder, $levelId, $searchValue);

        $orderArr = $this->request->getPost('order');
        $orderApplied = false;
        if (is_array($orderArr) && isset($orderArr[0]['column'])) {
            $colIdx = (int) $orderArr[0]['column'];
            $dir    = (strtolower((string) ($orderArr[0]['dir'] ?? 'desc')) === 'asc') ? 'ASC' : 'DESC';

            $namaExpr = $levelId === 2
                ? 'guru.nama_guru'
                : ($levelId === 3 ? 'pegawai.nama_pegawai' : 'siswa.nama_siswa');

            $orderMap = [
                1 => $namaExpr,
                2 => 'absen.tanggal',
                3 => 'absen.keterangan',
                4 => 'absen.jam_masuk',
                5 => 'absen.jam_pulang',
                6 => 'absen.point',
            ];

            if (isset($orderMap[$colIdx])) {
                $builder->orderBy($orderMap[$colIdx], $dir);
                $builder->orderBy('absen.absen_id', 'DESC');
                $orderApplied = true;
            }
        }

        if (!$orderApplied) {
            $builder->orderBy('absen.tanggal', 'DESC');
            $builder->orderBy('COALESCE(absen.jam_pulang, absen.jam_masuk)', 'DESC', false);
            $builder->orderBy('absen.absen_id', 'DESC');
        }

        $builder->limit($length, $start);
        $rows = $builder->get()->getResult();

        $data = [];
        $no = $start + 1;
        foreach ($rows as $row) {
            $data[] = $this->formatAbsenRowForTable($row, $no++, $levelId);
        }

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    // =========================================================================
    // 1. FUNGSI DELETE (Sudah Diperbarui dengan pengaman !empty)
    // =========================================================================
    public function delete($id, $level_id)
    {
        $this->checkAuth();

        // Langsung gunakan parameter asli tanpa decrypt_url
        $real_id = $id;
        $real_level = $level_id;

        $row = $this->db->table('absen')->where('absen_id', $real_id)->get()->getRow();
        if ($row) {
            // Gunakan !empty() agar tidak error jika kolom tidak ada di tabel database
            if (!empty($row->selfie_masuk) && file_exists(FCPATH . 'assets/bukti_absen/' . $row->selfie_masuk)) {
                unlink(FCPATH . 'assets/bukti_absen/' . $row->selfie_masuk);
            }
            if (!empty($row->selfie_keluar) && file_exists(FCPATH . 'assets/bukti_absen/' . $row->selfie_keluar)) {
                unlink(FCPATH . 'assets/bukti_absen/' . $row->selfie_keluar);
            }

            $this->db->table('absen')->where('absen_id', $real_id)->delete();
            session()->setFlashdata('message', 'Data Absen berhasil dihapus.');
        } else {
            session()->setFlashdata('error', 'Data tidak ditemukan.');
        }

        // Redirect sesuai level_id
        if ($real_level == '2') return redirect()->to('/absen/guru');
        if ($real_level == '3') return redirect()->to('/absen/pegawai');
        return redirect()->to('/absen/siswa');
    }

    // =========================================================================
    // 2. FUNGSI CREATE (Menampilkan Form Tambah)
    // =========================================================================
    public function create($level_id)
    {
        $this->checkAuth();

        // Ambil data user sesuai level_id untuk pilihan dropdown di Form
        $users = $this->db->table('user')->where('level_id', $level_id)->get()->getResult();
        foreach ($users as $u) {
            if ($level_id == 2) {
                $dt = $this->db->table('guru')->where('nip', $u->username)->get()->getRow();
                $u->nama_lengkap = $dt ? $dt->nama_guru : 'Unknown';
            } elseif ($level_id == 3) {
                $dt = $this->db->table('pegawai')->where('nip', $u->username)->get()->getRow();
                $u->nama_lengkap = $dt ? $dt->nama_pegawai : 'Unknown';
            } elseif ($level_id == 4) {
                $dt = $this->db->table('siswa')->where('nisn', $u->username)->get()->getRow();
                $u->nama_lengkap = $dt ? $dt->nama_siswa : 'Unknown';
            }
        }

        $data = [
            'button'        => 'Create',
            'action'        => base_url("absen/create_action/$level_id"),
            'level_id'      => $level_id,
            'user_data'     => $users,
            'absen_id'      => '',
            'user_id'       => '',
            'tanggal'       => date('Y-m-d'),
            'keterangan'    => '',
            'jam_masuk'     => '',
            'jam_pulang'    => '',
            'status_masuk'  => '',
            'status_pulang' => '',
            'sett_apps'     => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
        ];

        return view('absen/absen_form', $data);
    }

    // =========================================================================
    // 3. FUNGSI CREATE ACTION (Memproses Data Tambah)
    // =========================================================================
    public function create_action($level_id)
    {
        $this->checkAuth();

        $data = [
            'user_id'       => $this->request->getPost('user_id'),
            'tanggal'       => $this->request->getPost('tanggal'),
            'keterangan'    => $this->request->getPost('keterangan'),
            'jam_masuk'     => $this->request->getPost('jam_masuk'),
            'jam_pulang'    => $this->request->getPost('jam_pulang'),
            'status_masuk'  => $this->request->getPost('status_masuk'),
            'status_pulang' => $this->request->getPost('status_pulang'),
        ];

        $this->db->table('absen')->insert($data);
        session()->setFlashdata('message', 'Data Absen berhasil ditambahkan.');

        if ($level_id == '2') return redirect()->to('/absen/guru');
        if ($level_id == '3') return redirect()->to('/absen/pegawai');
        return redirect()->to('/absen/siswa');
    }

    // =========================================================================
    // 4. FUNGSI UPDATE (Menampilkan Form Edit)
    // =========================================================================
    public function update($id, $level_id)
    {
        $this->checkAuth();

        $row = $this->db->table('absen')->where('absen_id', $id)->get()->getRow();

        if ($row) {
            // Ambil data user sesuai level_id untuk pilihan dropdown
            $users = $this->db->table('user')->where('level_id', $level_id)->get()->getResult();
            foreach ($users as $u) {
                if ($level_id == 2) {
                    $dt = $this->db->table('guru')->where('nip', $u->username)->get()->getRow();
                    $u->nama_lengkap = $dt ? $dt->nama_guru : 'Unknown';
                } elseif ($level_id == 3) {
                    $dt = $this->db->table('pegawai')->where('nip', $u->username)->get()->getRow();
                    $u->nama_lengkap = $dt ? $dt->nama_pegawai : 'Unknown';
                } elseif ($level_id == 4) {
                    $dt = $this->db->table('siswa')->where('nisn', $u->username)->get()->getRow();
                    $u->nama_lengkap = $dt ? $dt->nama_siswa : 'Unknown';
                }
            }

            $data = [
                'button'        => 'Update',
                'action'        => base_url("absen/update_action/$level_id"),
                'level_id'      => $level_id,
                'user_data'     => $users,
                'absen_id'      => $row->absen_id,
                'user_id'       => $row->user_id,
                'tanggal'       => $row->tanggal,
                'keterangan'    => $row->keterangan,
                'jam_masuk'     => $row->jam_masuk,
                'jam_pulang'    => $row->jam_pulang,
                'status_masuk'  => $row->status_masuk,
                'status_pulang' => $row->status_pulang,
                'sett_apps'     => $this->db->table('app_setting')->where('id', 1)->get()->getRow(),
            ];

            return view('absen/absen_form', $data);
        } else {
            session()->setFlashdata('error', 'Data tidak ditemukan.');
            if ($level_id == '2') return redirect()->to('/absen/guru');
            if ($level_id == '3') return redirect()->to('/absen/pegawai');
            return redirect()->to('/absen/siswa');
        }
    }

    // =========================================================================
    // 5. FUNGSI UPDATE ACTION (Memproses Data Edit)
    // =========================================================================
    public function update_action($level_id)
    {
        $this->checkAuth();

        $absen_id = $this->request->getPost('absen_id');

        $data = [
            'user_id'       => $this->request->getPost('user_id'),
            'tanggal'       => $this->request->getPost('tanggal'),
            'keterangan'    => $this->request->getPost('keterangan'),
            'jam_masuk'     => $this->request->getPost('jam_masuk'),
            'jam_pulang'    => $this->request->getPost('jam_pulang'),
            'status_masuk'  => $this->request->getPost('status_masuk'),
            'status_pulang' => $this->request->getPost('status_pulang'),
        ];

        $this->db->table('absen')->where('absen_id', $absen_id)->update($data);
        session()->setFlashdata('message', 'Data Absen berhasil diperbarui.');

        if ($level_id == '2') return redirect()->to('/absen/guru');
        if ($level_id == '3') return redirect()->to('/absen/pegawai');
        return redirect()->to('/absen/siswa');
    }
}
