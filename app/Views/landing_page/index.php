<?= $this->extend('layout/template') ?>
<?= $this->section('content') ?>

<?php
$warnaUtama = (!empty($cfg['landing_warna_utama']) && preg_match('/^#[0-9a-fA-F]{6}$/', $cfg['landing_warna_utama']))
    ? $cfg['landing_warna_utama'] : '#00703c';
$warnaAksen = (!empty($cfg['landing_warna_aksen']) && preg_match('/^#[0-9a-fA-F]{6}$/', $cfg['landing_warna_aksen']))
    ? $cfg['landing_warna_aksen'] : '#facc15';

$bannerFile = !empty($cfg['banner_landing']) ? basename((string) $cfg['banner_landing']) : '';
$bannerPreview = ($bannerFile !== '' && is_file(FCPATH . 'assets/img/banner/' . $bannerFile))
    ? base_url('assets/img/banner/' . rawurlencode($bannerFile))
    : base_url('assets/img/web/background-web.png');

$tabLabels = [
    'profil'          => 'Profil, Tema & Kontak',
    'fasilitas'       => 'Fasilitas',
    'program'         => 'Program Unggulan',
    'ekstrakurikuler' => 'Ekstrakurikuler',
    'galeri'          => 'Galeri Slider',
    'berita'          => 'Berita Terbaru',
];

$temaAktif = $sett_apps->tema_aplikasi ?? 'persis';
$isPersisTheme = ($temaAktif === 'persis' || $temaAktif === 'default' || $temaAktif === '');
$isLightTheme = ($temaAktif === 'muhammadiyah');
?>

<style>
<?php if ($isPersisTheme) : ?>
    .landing-cms-tabs {
        border-bottom: 2px solid var(--mia-primary) !important;
        gap: 6px;
    }

    .landing-cms-tabs .nav-link {
        border: 1px solid var(--mia-border) !important;
        border-bottom: none !important;
        background-color: var(--mia-surface-alt) !important;
        color: var(--mia-text) !important;
        font-weight: 600;
        border-radius: 8px 8px 0 0;
        padding: 8px 14px;
        transition: all 0.2s ease;
    }

    .landing-cms-tabs .nav-link:hover {
        background-color: var(--mia-primary-soft) !important;
        color: var(--mia-primary) !important;
    }

    .landing-cms-tabs .nav-link.active {
        background-color: var(--mia-primary) !important;
        border-color: var(--mia-primary) !important;
        color: #ffffff !important;
    }

    .landing-cms-tabs .nav-link.active .badge {
        background-color: var(--mia-accent) !important;
        color: #0F172A !important;
    }

    .landing-cms-card {
        background-color: var(--mia-surface) !important;
        color: var(--mia-text) !important;
        border-color: var(--mia-border) !important;
    }

    .landing-cms-card .card-header {
        background-color: var(--mia-surface-alt) !important;
        color: var(--mia-primary) !important;
    }
<?php else : ?>
    .landing-cms-tabs {
        border-bottom: 2px solid <?= $isLightTheme ? '#123e87' : 'rgba(255, 255, 255, 0.2)' ?> !important;
        gap: 6px;
    }

    .landing-cms-tabs .nav-link {
        border: 1px solid <?= $isLightTheme ? '#cbd5e1' : 'rgba(255, 255, 255, 0.22)' ?> !important;
        border-bottom: none !important;
        background-color: <?= $isLightTheme ? '#eef2f7' : 'rgba(255, 255, 255, 0.08)' ?> !important;
        color: <?= $isLightTheme ? '#123e87' : '#f1f5f9' ?> !important;
        font-weight: 600;
        border-radius: 6px 6px 0 0;
        padding: 8px 14px;
        transition: all 0.2s ease;
    }

    .landing-cms-tabs .nav-link:hover {
        background-color: <?= $isLightTheme ? '#dce5f2' : 'rgba(255, 255, 255, 0.18)' ?> !important;
        color: <?= $isLightTheme ? '#0b285a' : '#ffffff' ?> !important;
    }

    .landing-cms-tabs .nav-link.active {
        background-color: <?= $isLightTheme ? '#123e87' : '#0d6efd' ?> !important;
        border-color: <?= $isLightTheme ? '#123e87' : '#0d6efd' ?> !important;
        color: #ffffff !important;
    }

    .landing-cms-tabs .nav-link.active .badge {
        background-color: <?= $isLightTheme ? '#ffd500' : '#ffffff' ?> !important;
        color: <?= $isLightTheme ? '#111111' : '#0d6efd' ?> !important;
    }

    .landing-cms-card {
        background-color: <?= $isLightTheme ? '#ffffff' : 'rgba(255, 255, 255, 0.06)' ?> !important;
        color: <?= $isLightTheme ? '#333333' : '#f8f9fa' ?> !important;
    }

    .landing-cms-card .card-header {
        background-color: <?= $isLightTheme ? '#f1f5f9' : 'rgba(255, 255, 255, 0.1)' ?> !important;
        color: <?= $isLightTheme ? '#123e87' : '#ffffff' ?> !important;
    }
<?php endif; ?>
</style>

<div id="content" class="app-content">
    <div class="col-xl-12 ui-sortable">
        <div class="panel panel-inverse">
            <div class="panel-heading ui-sortable-handle d-flex justify-content-between align-items-center">
                <h4 class="panel-title">KELOLA LANDING PAGE</h4>
                <div class="panel-heading-btn">
                    <a href="<?= base_url('/') ?>" target="_blank" class="btn btn-xs btn-success">
                        <i class="fas fa-external-link-alt"></i> Lihat Landing Page
                    </a>
                </div>
            </div>

            <div class="panel-body">
                <?php if (session()->getFlashdata('message')) : ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= esc(session()->getFlashdata('message')) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('error')) : ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= esc(session()->getFlashdata('error')) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <ul class="nav nav-tabs landing-cms-tabs mb-3">
                    <?php foreach ($tabLabels as $key => $label) : ?>
                        <li class="nav-item">
                            <a class="nav-link <?= ($tab === $key) ? 'active fw-bold' : '' ?>" href="<?= base_url('landing_page?tab=' . $key) ?>">
                                <?= esc($label) ?>
                                <?php if (isset($counts[$key])) : ?>
                                    <span class="badge bg-secondary ms-1"><?= (int) $counts[$key] ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($tab === 'profil') : ?>
                    <form action="<?= base_url('landing_page/save_profil') ?>" method="post" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-7">
                                <h5 class="mb-3"><i class="fas fa-palette"></i> Identitas, Tema Warna &amp; Hero</h5>
                                <table class="table table-bordered table-td-valign-middle">
                                    <tr>
                                        <td width="210">Warna Utama Tema</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <input type="color" id="landing_warna_utama" name="landing_warna_utama" class="form-control form-control-color" value="<?= esc($warnaUtama, 'attr') ?>" style="width:60px; height:38px; padding:2px;">
                                                <code id="hex_utama"><?= esc($warnaUtama) ?></code>
                                                <button type="button" class="btn btn-xs btn-outline-secondary" onclick="document.getElementById('landing_warna_utama').value='#00703c'; document.getElementById('hex_utama').textContent='#00703c';">Reset Default</button>
                                            </div>
                                            <small class="text-muted">Mengatur warna navbar, footer, judul section, dan tombol.</small>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Warna Aksen (Hover)</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <input type="color" id="landing_warna_aksen" name="landing_warna_aksen" class="form-control form-control-color" value="<?= esc($warnaAksen, 'attr') ?>" style="width:60px; height:38px; padding:2px;">
                                                <code id="hex_aksen"><?= esc($warnaAksen) ?></code>
                                                <button type="button" class="btn btn-xs btn-outline-secondary" onclick="document.getElementById('landing_warna_aksen').value='#facc15'; document.getElementById('hex_aksen').textContent='#facc15';">Reset Default</button>
                                            </div>
                                            <small class="text-muted">Mengatur warna highlight menu navbar saat diarahkan kursor.</small>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Tagline / Slogan Hero</td>
                                        <td>
                                            <input type="text" class="form-control" name="landing_tagline" maxlength="255"
                                                placeholder="Mencetak Generasi Berakhlak Mulia, Cerdas, dan Berkemajuan"
                                                value="<?= esc($cfg['landing_tagline'] ?? 'Mencetak Generasi Berakhlak Mulia, Cerdas, dan Berkemajuan', 'attr') ?>">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Banner Halaman Landing</td>
                                        <td>
                                            <img src="<?= esc($bannerPreview, 'attr') ?>" alt="Banner Preview" style="max-width:340px; width:100%; height:130px; object-fit:cover; border-radius:6px; display:block; margin-bottom:8px; border:1px solid #ddd;">
                                            <input type="file" class="form-control" name="banner_landing" accept=".png,.jpg,.jpeg,.webp">
                                            <small class="text-muted">Opsional (JPG/PNG/WEBP, disarankan rasio 16:9, maks 4MB).</small>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Teks Sejarah Sekolah</td>
                                        <td>
                                            <textarea class="form-control" name="landing_sejarah" rows="5" placeholder="Tuliskan sejarah singkat sekolah..."><?= esc($cfg['landing_sejarah'] ?? '') ?></textarea>
                                            <small class="text-muted">Kosongkan jika ingin memakai teks sejarah bawaan.</small>
                                        </td>
                                    </tr>
                                </table>
                            </div>

                            <div class="col-md-5">
                                <h5 class="mb-3"><i class="fas fa-address-book"></i> Kontak Publik &amp; Media Sosial</h5>
                                <table class="table table-bordered table-td-valign-middle mb-4">
                                    <tr>
                                        <td width="150">WhatsApp Publik</td>
                                        <td>
                                            <input type="text" class="form-control" name="landing_wa" placeholder="6281234567890" value="<?= esc($cfg['landing_wa'] ?? '', 'attr') ?>">
                                            <small class="text-muted">Format angka kode negara, misal: 62812...</small>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Email Publik</td>
                                        <td>
                                            <input type="email" class="form-control" name="landing_email" placeholder="info@sekolah.sch.id" value="<?= esc($cfg['landing_email'] ?? '', 'attr') ?>">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Instagram URL</td>
                                        <td>
                                            <input type="url" class="form-control" name="landing_instagram" placeholder="https://instagram.com/..." value="<?= esc($cfg['landing_instagram'] ?? '', 'attr') ?>">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Facebook URL</td>
                                        <td>
                                            <input type="url" class="form-control" name="landing_facebook" placeholder="https://facebook.com/..." value="<?= esc($cfg['landing_facebook'] ?? '', 'attr') ?>">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>YouTube URL</td>
                                        <td>
                                            <input type="url" class="form-control" name="landing_youtube" placeholder="https://youtube.com/..." value="<?= esc($cfg['landing_youtube'] ?? '', 'attr') ?>">
                                        </td>
                                    </tr>
                                </table>

                                <h5 class="mb-3"><i class="fas fa-eye"></i> Tampilkan / Sembunyikan Section</h5>
                                <table class="table table-bordered table-sm table-td-valign-middle">
                                    <?php
                                    $toggleList = [
                                        'landing_show_sejarah'         => 'Section Sejarah',
                                        'landing_show_fasilitas'       => 'Section Fasilitas',
                                        'landing_show_program'         => 'Section Program Unggulan',
                                        'landing_show_ekstrakurikuler' => 'Section Ekstrakurikuler',
                                        'landing_show_galeri'          => 'Section Galeri Sekolah',
                                        'landing_show_berita'          => 'Section Berita Terbaru',
                                        'landing_show_kontak'          => 'Section Kontak & Peta',
                                    ];
                                    foreach ($toggleList as $tKey => $tLabel) :
                                        $tVal = (($cfg[$tKey] ?? 'Ya') === 'Tidak') ? 'Tidak' : 'Ya';
                                    ?>
                                        <tr>
                                            <td><?= esc($tLabel) ?></td>
                                            <td width="130">
                                                <select name="<?= esc($tKey, 'attr') ?>" class="form-select form-select-sm">
                                                    <option value="Ya" <?= $tVal === 'Ya' ? 'selected' : '' ?>>Tampilkan</option>
                                                    <option value="Tidak" <?= $tVal === 'Tidak' ? 'selected' : '' ?>>Sembunyikan</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </table>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Pengaturan Profil &amp; Tema</button>
                        </div>
                    </form>

                    <script>
                        document.getElementById('landing_warna_utama')?.addEventListener('input', function() {
                            document.getElementById('hex_utama').textContent = this.value;
                        });
                        document.getElementById('landing_warna_aksen')?.addEventListener('input', function() {
                            document.getElementById('hex_aksen').textContent = this.value;
                        });
                    </script>

                <?php elseif ($tab === 'galeri') : ?>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="card border landing-cms-card">
                                <div class="card-header fw-bold">
                                    <?= $editGaleri ? 'Edit Foto Galeri' : 'Tambah Foto Galeri' ?>
                                </div>
                                <div class="card-body">
                                    <form action="<?= base_url('landing_page/save_galeri') ?>" method="post" enctype="multipart/form-data">
                                        <input type="hidden" name="id" value="<?= $editGaleri ? (int) $editGaleri->id : 0 ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Judul / Keterangan Foto <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="judul" required maxlength="150"
                                                value="<?= esc($editGaleri->judul ?? '', 'attr') ?>" placeholder="Misal: Kegiatan Upacara Bendera">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">File Foto <?= $editGaleri ? '(Opsional jika ganti)' : '<span class="text-danger">*</span>' ?></label>
                                            <?php if ($editGaleri && !empty($editGaleri->gambar)) : ?>
                                                <?php $gFile = basename((string) $editGaleri->gambar); ?>
                                                <?php if (is_file(FCPATH . 'assets/img/landing/' . $gFile)) : ?>
                                                    <img src="<?= esc(base_url('assets/img/landing/' . rawurlencode($gFile)), 'attr') ?>" alt="Preview" style="width:100%; height:130px; object-fit:cover; border-radius:6px; margin-bottom:8px;">
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <input type="file" class="form-control" name="gambar" accept=".png,.jpg,.jpeg,.webp" <?= $editGaleri ? '' : 'required' ?>>
                                            <small class="text-muted">JPG/PNG/WEBP, disarankan rasio 16:9, maks 4MB.</small>
                                        </div>
                                        <div class="row">
                                            <div class="col-6 mb-3">
                                                <label class="form-label">Urutan</label>
                                                <input type="number" class="form-control" name="urutan" value="<?= $editGaleri ? (int) $editGaleri->urutan : 0 ?>">
                                            </div>
                                            <div class="col-6 mb-3">
                                                <label class="form-label">Status</label>
                                                <?php $gAktif = $editGaleri->is_aktif ?? 'Ya'; ?>
                                                <select name="is_aktif" class="form-select">
                                                    <option value="Ya" <?= $gAktif === 'Ya' ? 'selected' : '' ?>>Aktif</option>
                                                    <option value="Tidak" <?= $gAktif === 'Tidak' ? 'selected' : '' ?>>Nonaktif</option>
                                                </select>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> <?= $editGaleri ? 'Update Foto' : 'Upload Foto' ?></button>
                                        <?php if ($editGaleri) : ?>
                                            <a href="<?= base_url('landing_page?tab=galeri') ?>" class="btn btn-secondary btn-sm">Batal</a>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-td-valign-middle">
                                    <thead>
                                        <tr>
                                            <th width="50">No</th>
                                            <th width="140">Preview</th>
                                            <th>Judul / Keterangan</th>
                                            <th width="80">Urutan</th>
                                            <th width="90">Status</th>
                                            <th width="140">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($galeri)) : ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-4">Belum ada foto galeri di database.</td>
                                            </tr>
                                        <?php else : ?>
                                            <?php foreach ($galeri as $idx => $g) : ?>
                                                <?php $gFile = basename((string) $g->gambar); ?>
                                                <tr>
                                                    <td><?= $idx + 1 ?></td>
                                                    <td>
                                                        <?php if ($gFile !== '' && is_file(FCPATH . 'assets/img/landing/' . $gFile)) : ?>
                                                            <img src="<?= esc(base_url('assets/img/landing/' . rawurlencode($gFile)), 'attr') ?>" alt="<?= esc($g->judul, 'attr') ?>" style="width:120px; height:68px; object-fit:cover; border-radius:4px;">
                                                        <?php else : ?>
                                                            <span class="text-muted small">File tidak ditemukan</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= esc($g->judul) ?></td>
                                                    <td><?= (int) $g->urutan ?></td>
                                                    <td>
                                                        <span class="badge <?= $g->is_aktif === 'Ya' ? 'bg-success' : 'bg-secondary' ?>">
                                                            <?= $g->is_aktif === 'Ya' ? 'Aktif' : 'Nonaktif' ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="<?= base_url('landing_page?tab=galeri&edit_galeri=' . (int) $g->id) ?>" class="btn btn-xs btn-warning"><i class="fas fa-edit"></i> Edit</a>
                                                        <form action="<?= base_url('landing_page/delete_galeri/' . (int) $g->id) ?>" method="post" class="d-inline" onsubmit="return swalConfirmForm(event, this, 'Hapus foto galeri ini?')">
                                                            <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i> Hapus</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php else : ?>
                    <?php
                    $isBerita = ($tab === 'berita');
                    $activeEdit = ($editItem && $editItem->kategori === $tab) ? $editItem : null;
                    ?>
                    <div class="row">
                        <div class="<?= $isBerita ? 'col-md-5' : 'col-md-4' ?> mb-3">
                            <div class="card border landing-cms-card">
                                <div class="card-header fw-bold">
                                    <?= $activeEdit ? 'Edit ' . esc($tabLabels[$tab]) : 'Tambah ' . esc($tabLabels[$tab]) ?>
                                </div>
                                <div class="card-body">
                                    <form action="<?= base_url('landing_page/save_item') ?>" method="post" <?= $isBerita ? 'enctype="multipart/form-data"' : '' ?>>
                                        <input type="hidden" name="id" value="<?= $activeEdit ? (int) $activeEdit->id : 0 ?>">
                                        <input type="hidden" name="kategori" value="<?= esc($tab, 'attr') ?>">

                                        <div class="mb-3">
                                            <label class="form-label">Judul <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="judul" required maxlength="200"
                                                value="<?= esc($activeEdit->judul ?? '', 'attr') ?>" placeholder="Masukkan judul...">
                                        </div>

                                        <?php if ($isBerita) : ?>
                                            <div class="mb-3">
                                                <label class="form-label">Tanggal Publikasi</label>
                                                <input type="date" class="form-control" name="tanggal"
                                                    value="<?= esc($activeEdit->tanggal ?? date('Y-m-d'), 'attr') ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Thumbnail Berita (Opsional)</label>
                                                <?php if ($activeEdit && !empty($activeEdit->gambar)) : ?>
                                                    <?php $bFile = basename((string) $activeEdit->gambar); ?>
                                                    <?php if (is_file(FCPATH . 'assets/img/landing/' . $bFile)) : ?>
                                                        <img src="<?= esc(base_url('assets/img/landing/' . rawurlencode($bFile)), 'attr') ?>" alt="Thumbnail" style="width:100%; height:130px; object-fit:cover; border-radius:6px; margin-bottom:8px;">
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                <input type="file" class="form-control" name="gambar" accept=".png,.jpg,.jpeg,.webp">
                                                <small class="text-muted">JPG/PNG/WEBP maks 3MB.</small>
                                            </div>
                                        <?php endif; ?>

                                        <div class="mb-3">
                                            <label class="form-label"><?= $isBerita ? 'Ringkasan Kartu' : 'Deskripsi' ?></label>
                                            <textarea class="form-control" name="ringkasan" rows="3" placeholder="<?= $isBerita ? 'Ringkasan singkat yang tampil di halaman depan...' : 'Deskripsi singkat...' ?>"><?= esc($activeEdit->ringkasan ?? '') ?></textarea>
                                        </div>

                                        <?php if ($isBerita) : ?>
                                            <div class="mb-3">
                                                <label class="form-label">Isi Berita Lengkap</label>
                                                <textarea class="form-control" name="isi" rows="7" placeholder="Tuliskan isi berita selengkapnya..."><?= esc($activeEdit->isi ?? '') ?></textarea>
                                            </div>
                                        <?php endif; ?>

                                        <div class="row">
                                            <div class="col-6 mb-3">
                                                <label class="form-label">Urutan</label>
                                                <input type="number" class="form-control" name="urutan" value="<?= $activeEdit ? (int) $activeEdit->urutan : 0 ?>">
                                            </div>
                                            <div class="col-6 mb-3">
                                                <label class="form-label">Status</label>
                                                <?php $iAktif = $activeEdit->is_aktif ?? 'Ya'; ?>
                                                <select name="is_aktif" class="form-select">
                                                    <option value="Ya" <?= $iAktif === 'Ya' ? 'selected' : '' ?>>Aktif</option>
                                                    <option value="Tidak" <?= $iAktif === 'Tidak' ? 'selected' : '' ?>>Nonaktif</option>
                                                </select>
                                            </div>
                                        </div>

                                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> <?= $activeEdit ? 'Update' : 'Simpan' ?></button>
                                        <?php if ($activeEdit) : ?>
                                            <a href="<?= base_url('landing_page?tab=' . $tab) ?>" class="btn btn-secondary btn-sm">Batal</a>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="<?= $isBerita ? 'col-md-7' : 'col-md-8' ?>">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-td-valign-middle">
                                    <thead>
                                        <tr>
                                            <th width="45">No</th>
                                            <?php if ($isBerita) : ?>
                                                <th width="100">Thumbnail</th>
                                            <?php endif; ?>
                                            <th>Judul &amp; Ringkasan</th>
                                            <th width="70">Urutan</th>
                                            <th width="85">Status</th>
                                            <th width="<?= $isBerita ? '190' : '140' ?>">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($items)) : ?>
                                            <tr>
                                                <td colspan="<?= $isBerita ? 6 : 5 ?>" class="text-center text-muted py-4">Belum ada data pada kategori ini.</td>
                                            </tr>
                                        <?php else : ?>
                                            <?php foreach ($items as $idx => $item) : ?>
                                                <tr>
                                                    <td><?= $idx + 1 ?></td>
                                                    <?php if ($isBerita) : ?>
                                                        <td>
                                                            <?php $bFile = !empty($item->gambar) ? basename((string) $item->gambar) : ''; ?>
                                                            <?php if ($bFile !== '' && is_file(FCPATH . 'assets/img/landing/' . $bFile)) : ?>
                                                                <img src="<?= esc(base_url('assets/img/landing/' . rawurlencode($bFile)), 'attr') ?>" alt="Thumb" style="width:85px; height:52px; object-fit:cover; border-radius:4px;">
                                                            <?php else : ?>
                                                                <span class="text-muted small">-</span>
                                                            <?php endif; ?>
                                                        </td>
                                                    <?php endif; ?>
                                                    <td>
                                                        <strong><?= esc($item->judul) ?></strong>
                                                        <?php if ($isBerita && !empty($item->tanggal)) : ?>
                                                            <div class="text-muted small mb-1"><i class="far fa-calendar-alt"></i> <?= esc($item->tanggal) ?></div>
                                                        <?php endif; ?>
                                                        <div class="small text-muted"><?= esc(mb_strimwidth((string) ($item->ringkasan ?? ''), 0, 120, '...')) ?></div>
                                                    </td>
                                                    <td><?= (int) $item->urutan ?></td>
                                                    <td>
                                                        <span class="badge <?= $item->is_aktif === 'Ya' ? 'bg-success' : 'bg-secondary' ?>">
                                                            <?= $item->is_aktif === 'Ya' ? 'Aktif' : 'Nonaktif' ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($isBerita) : ?>
                                                            <a href="<?= base_url('berita/' . (int) $item->id) ?>" target="_blank" class="btn btn-xs btn-info text-white"><i class="fas fa-eye"></i> Baca</a>
                                                        <?php endif; ?>
                                                        <a href="<?= base_url('landing_page?tab=' . $tab . '&edit_item=' . (int) $item->id) ?>" class="btn btn-xs btn-warning"><i class="fas fa-edit"></i> Edit</a>
                                                        <form action="<?= base_url('landing_page/delete_item/' . (int) $item->id) ?>" method="post" class="d-inline" onsubmit="return swalConfirmForm(event, this, 'Hapus item ini?')">
                                                            <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i> Hapus</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
