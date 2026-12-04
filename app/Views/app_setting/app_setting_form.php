<?= $this->extend('layout/template') ?>
<?= $this->section('content') ?>

<div id="content" class="app-content">
    <div class="col-xl-12 ui-sortable">
        <div class="panel panel-inverse">

            <div class="panel-heading ui-sortable-handle">
                <h4 class="panel-title">KELOLA DATA APP_SETTING</h4>
            </div>

            <div class="panel-body">
                <form action="<?= $action; ?>" method="post" enctype="multipart/form-data">
                    <table class="table table-bordered table-hover table-td-valign-middle">
                        <thead>
                            <tr>
                                <td width='200'>Nama Aplikasi</td>
                                <td><input type="text" class="form-control" name="nama_aplikasi" value="<?= $nama_aplikasi; ?>" required /></td>
                            </tr>
                            <tr>
                                <td>Nama Sekolah</td>
                                <td><input type="text" class="form-control" name="nama_sekolah" value="<?= $nama_sekolah; ?>" required /></td>
                            </tr>
                            <tr>
                                <td>Alamat Sekolah</td>
                                <td><textarea class="form-control" rows="3" name="alamat_sekolah" required><?= $alamat_sekolah; ?></textarea></td>
                            </tr>
                            <tr>
                                <td>Kepala Sekolah</td>
                                <td><input type="text" class="form-control" name="kepala_sekolah" value="<?= $kepala_sekolah; ?>" required /></td>
                            </tr>
                            <tr>
                                <td>Logo Sekolah</td>
                                <td>
                                    <img src="<?= base_url('assets/img/logo/' . $logo_sekolah); ?>" style="width: 150px;height: 150px;border-radius: 5%; display:block; margin-bottom:10px;">
                                    <input type="hidden" name="logo_sekolah_lama" value="<?= $logo_sekolah ?>">
                                    <p style="color: red; margin-top: 5px;"><small>Note : Pilih Logo Sekolah Jika Ingin Merubahnya</small></p>
                                    <input type="file" class="form-control" name="logo_sekolah" accept=".png,.jpg,.jpeg,.webp" />
                                </td>
                            </tr>
                            <tr>
                                <td>Banner Halaman Landing</td>
                                <td>
                                    <?php
                                    $bannerFile = !empty($banner_landing) ? basename((string) $banner_landing) : '';
                                    $bannerPreviewUrl = ($bannerFile !== '' && is_file(FCPATH . 'assets/img/banner/' . $bannerFile))
                                        ? base_url('assets/img/banner/' . rawurlencode($bannerFile))
                                        : base_url('assets/img/web/background-web.png');
                                    ?>
                                    <img src="<?= esc($bannerPreviewUrl, 'attr') ?>" alt="Banner Halaman Landing" style="max-width: 360px; width: 100%; height: 140px; object-fit: cover; border-radius: 6px; display: block; margin-bottom: 10px; border: 1px solid #ddd;">
                                    <p style="color: red; margin-top: 5px;"><small>Note : Pilih Gambar Banner Jika Ingin Merubahnya (JPG/PNG/WEBP, disarankan rasio 16:9, maks 4MB)</small></p>
                                    <input type="file" class="form-control" name="banner_landing" accept=".png,.jpg,.jpeg,.webp" />
                                </td>
                            </tr>
                            <tr>
                                <td>Wa Blast (Fonnte)</td>
                                <td>
                                    <select name="wa_blast" class="form-control">
                                        <option value="">-- Pilih --</option>
                                        <option value="Aktif" <?= $wa_blast == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                                        <option value="Non Aktif" <?= $wa_blast == 'Non Aktif' ? 'selected' : '' ?>>Non Aktif</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td>Token Fonnte</td>
                                <td>
                                    <?php if (!empty($has_token_fonnte)) : ?>
                                        <div class="mb-2">
                                            <span class="badge bg-success">
                                                <i class="fas fa-shield-alt me-1"></i> Token tersimpan: <code><?= esc($token_fonnte_masked ?? '••••••••') ?></code>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="token_fonnte" name="token_fonnte" autocomplete="new-password" value="" placeholder="<?= !empty($has_token_fonnte) ? 'Biarkan kosong jika tidak ingin mengubah token' : 'Masukkan Token API Fonnte' ?>" />
                                        <button type="button" class="btn btn-outline-secondary" id="toggle-token-fonnte" title="Tampilkan/Sembunyikan input baru">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <?php if (!empty($has_token_fonnte)) : ?>
                                        <div class="form-check mt-2">
                                            <input type="checkbox" class="form-check-input" id="clear_token_fonnte" name="clear_token_fonnte" value="1">
                                            <label class="form-check-label text-danger" for="clear_token_fonnte">Hapus token tersimpan</label>
                                        </div>
                                    <?php endif; ?>
                                    <small class="text-muted d-block mt-1">Dapatkan token dari dashboard <a href="https://fonnte.com" target="_blank">fonnte.com</a></small>
                                </td>
                            </tr>
                            <tr>
                                <td>Template Notifikasi WA</td>
                                <td>
                                    <div class="alert alert-info p-2 mb-2">
                                        <strong>Gunakan variabel berikut agar data otomatis berubah sesuai siswa yang absen:</strong><br>
                                        <code>[nama_sekolah]</code>, <code>[tanggal]</code>, <code>[nama_siswa]</code>, <code>[nisn]</code>, <code>[kelas]</code>, <code>[tipe_absen]</code> (Masuk/Pulang), <code>[jam_absen]</code>, <code>[status_absen]</code> (On-Time/Terlambat).
                                    </div>
                                    <textarea class="form-control" rows="12" name="template_notif_wa" placeholder="Masukkan format pesan WhatsApp di sini..."><?= $template_notif_wa; ?></textarea>
                                </td>
                            </tr>
                            <tr>
                                <td width='200'>Tema Tampilan Aplikasi</td>
                                <td>
                                    <!-- Kita gunakan operator ?? sebagai fallback jika variabel belum terkirim -->
                                    <?php $tema_aktif = $tema_aplikasi ?? 'persis'; ?>
                                    <select name="tema_aplikasi" id="tema_aplikasi" class="form-control">
                                        <option value="persis" <?= ($tema_aktif == 'persis' || $tema_aktif == 'default' || $tema_aktif == '') ? 'selected' : '' ?>>Modern Islamic Academic (Persis Emerald &amp; Gold)</option>
                                        <option value="muhammadiyah" <?= ($tema_aktif == 'muhammadiyah') ? 'selected' : '' ?>>Tema Muhammadiyah (Biru &amp; Kuning)</option>
                                        <option value="transparent" <?= ($tema_aktif == 'transparent') ? 'selected' : '' ?>>Dark Transparent (Klasik)</option>
                                    </select>
                                </td>
                            </tr>
                            <?php
                            $fontHeadingAktif = $app_font_heading ?? 'Plus Jakarta Sans';
                            $fontBodyAktif    = $app_font_body ?? 'Inter';
                            $fontSizeAktif    = (int) ($app_font_size ?? 14);
                            $headingOptions   = [
                                'Plus Jakarta Sans' => 'Plus Jakarta Sans (Modern Akademik - Default)',
                                'Poppins'           => 'Poppins (Tegas & Geometris)',
                                'Inter'             => 'Inter (Bersih & Minimalis)',
                                'Montserrat'        => 'Montserrat (Elegan & Lebar)',
                                'Outfit'            => 'Outfit (Modern & Ringkas)',
                                'Nunito'            => 'Nunito (Ramah & Bulat)',
                                'Merriweather'      => 'Merriweather (Serif Klasik Akademik)',
                                'Amiri'             => 'Amiri (Klasik Islami / Naskh)',
                            ];
                            $bodyOptions = [
                                'Inter'             => 'Inter (Standar UI & Tabel - Default)',
                                'Plus Jakarta Sans' => 'Plus Jakarta Sans (Serasi & Modern)',
                                'Poppins'           => 'Poppins (Ringan & Jelas)',
                                'Roboto'            => 'Roboto (Standar Android/Google)',
                                'Open Sans'         => 'Open Sans (Mudah Dibaca)',
                                'Nunito'            => 'Nunito (Lembut & Nyaman)',
                                'Lato'              => 'Lato (Profesional & Rapi)',
                            ];
                            $sizeOptions = [
                                12 => '12px (Sangat Padat / Compact)',
                                13 => '13px (Padat)',
                                14 => '14px (Standar / Direkomendasikan)',
                                15 => '15px (Sedang)',
                                16 => '16px (Besar & Nyaman)',
                                17 => '17px (Lebih Besar)',
                                18 => '18px (Ekstra Besar / Aksesibilitas)',
                            ];
                            ?>
                            <tr>
                                <td width='200'>Font Judul (Heading)</td>
                                <td>
                                    <select name="app_font_heading" id="app_font_heading" class="form-control">
                                        <?php foreach ($headingOptions as $val => $label) : ?>
                                            <option value="<?= esc($val) ?>" <?= ($fontHeadingAktif === $val) ? 'selected' : '' ?>><?= esc($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Diterapkan pada judul halaman, heading section, dan judul kartu.</small>
                                </td>
                            </tr>
                            <tr>
                                <td width='200'>Font Teks / Isi (Body &amp; Tabel)</td>
                                <td>
                                    <select name="app_font_body" id="app_font_body" class="form-control">
                                        <?php foreach ($bodyOptions as $val => $label) : ?>
                                            <option value="<?= esc($val) ?>" <?= ($fontBodyAktif === $val) ? 'selected' : '' ?>><?= esc($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Diterapkan pada paragraf, tabel data, input formulir, dan menu.</small>
                                </td>
                            </tr>
                            <tr>
                                <td width='200'>Ukuran Font Dasar</td>
                                <td>
                                    <select name="app_font_size" id="app_font_size" class="form-control">
                                        <?php foreach ($sizeOptions as $val => $label) : ?>
                                            <option value="<?= $val ?>" <?= ($fontSizeAktif === $val) ? 'selected' : '' ?>><?= esc($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Mengatur ukuran teks dasar aplikasi secara global (12px–18px).</small>
                                </td>
                            </tr>
                            <tr>
                                <td width='200'>Pratinjau Tipografi</td>
                                <td>
                                    <div id="font-live-preview" style="border: 1px solid var(--mia-border, #E2E8F0); border-radius: 10px; padding: 14px 16px; background: var(--mia-bg-light, #F8FAF9);">
                                        <div id="preview-heading-text" style="font-weight: 700; font-size: 1.25em; margin-bottom: 4px; color: var(--mia-primary, #00703C);">
                                            SMA Persis Pakenjeng — Sistem Absensi &amp; Profil Sekolah
                                        </div>
                                        <p id="preview-body-text" style="margin: 0; color: var(--mia-text-main, #1E293B); line-height: 1.55;">
                                            Contoh tampilan teks isi, daftar kehadiran siswa, dan formulir administrasi dengan ukuran <strong id="preview-size-label"><?= $fontSizeAktif ?>px</strong>.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>
                                    <input type="hidden" name="id" value="<?= $id; ?>" />
                                    <button type="submit" class="btn btn-danger"><i class="fas fa-save"></i> <?= $button ?></button>
                                </td>
                            </tr>
                    </table> <!-- Pastikan kode di atas berada SEBELUM tag </table> dan </form> ini -->
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var toggleTokenBtn = document.getElementById('toggle-token-fonnte');
    var tokenInput     = document.getElementById('token_fonnte');
    if (toggleTokenBtn && tokenInput) {
        toggleTokenBtn.addEventListener('click', function () {
            var isPassword = tokenInput.type === 'password';
            tokenInput.type = isPassword ? 'text' : 'password';
            var icon = toggleTokenBtn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'fas fa-eye-slash' : 'fas fa-eye';
            }
        });
    }

    var headingSelect = document.getElementById('app_font_heading');
    var bodySelect    = document.getElementById('app_font_body');
    var sizeSelect    = document.getElementById('app_font_size');
    var previewBox    = document.getElementById('font-live-preview');
    var previewHead   = document.getElementById('preview-heading-text');
    var previewBody   = document.getElementById('preview-body-text');
    var previewSize   = document.getElementById('preview-size-label');

    if (!headingSelect || !bodySelect || !sizeSelect || !previewBox) return;

    var loadedFonts = {};
    function loadGoogleFont(fontName) {
        if (!fontName || loadedFonts[fontName]) return;
        loadedFonts[fontName] = true;
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(fontName).replace(/%20/g, '+') + ':wght@400;500;600;700&display=swap';
        document.head.appendChild(link);
    }

    function updateFontPreview() {
        var hFont = headingSelect.value || 'Plus Jakarta Sans';
        var bFont = bodySelect.value || 'Inter';
        var fSize = parseInt(sizeSelect.value, 10) || 14;

        loadGoogleFont(hFont);
        loadGoogleFont(bFont);

        previewHead.style.fontFamily = "'" + hFont + "', sans-serif";
        previewBody.style.fontFamily = "'" + bFont + "', sans-serif";
        previewBox.style.fontSize    = fSize + 'px';
        previewBody.style.fontSize   = fSize + 'px';
        if (previewSize) {
            previewSize.textContent = fSize + 'px';
        }
    }

    headingSelect.addEventListener('change', updateFontPreview);
    bodySelect.addEventListener('change', updateFontPreview);
    sizeSelect.addEventListener('change', updateFontPreview);
    updateFontPreview();
});
</script>

<?= $this->endSection() ?>