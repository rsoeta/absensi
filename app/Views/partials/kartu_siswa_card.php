<?php
/**
 * Komponen Partial Kartu Identitas Modern (Modern Islamic Academic)
 * 100% CSS-based (tanpa ketergantungan background PNG eksternal) agar tajam saat
 * dicetak maupun dirender ke PNG/ZIP oleh html2canvas.
 *
 * Parameter:
 * - $card (array):
 *     - role_title (string): Judul kartu, mis. 'KARTU SISWA', 'KARTU GURU', 'KARTU PEGAWAI'
 *     - id_label (string): 'NISN' atau 'NIP'
 *     - id_value (string): Nilai NISN / NIP
 *     - nama (string): Nama lengkap
 *     - nama_kelas (string): Opsional nama kelas (badge kuning)
 *     - tempat_lahir (string)
 *     - tanggal_lahir (string)
 *     - alamat (string)
 *     - photo (string): Nama file foto
 *     - photo_folder (string): 'siswa' | 'guru' | 'pegawai'
 *     - qr_code (string): Nama file QR lokal
 *     - qr_folder (string): 'siswa' | 'guru' | 'pegawai'
 *     - card_id (string): Opsional attribute id
 *     - extra_class (string): Opsional class tambahan (mis. 'capture-area')
 *     - data_filename (string): Opsional data-filename
 * - $sett_apps (object|null)
 */

$card        = $card ?? [];
$roleTitle   = trim((string) ($card['role_title'] ?? 'KARTU SISWA'));
$idLabel     = trim((string) ($card['id_label'] ?? 'NISN'));
$idValue     = trim((string) ($card['id_value'] ?? ''));
$nama        = trim((string) ($card['nama'] ?? ''));
$namaKelas   = trim((string) ($card['nama_kelas'] ?? ''));
$tempatLahir = trim((string) ($card['tempat_lahir'] ?? ''));
$tglLahirRaw = trim((string) ($card['tanggal_lahir'] ?? ''));
$alamatRaw   = trim((string) ($card['alamat'] ?? ''));
$photoFile   = !empty($card['photo']) ? basename((string) $card['photo']) : '';
$photoFolder = in_array($card['photo_folder'] ?? 'siswa', ['siswa', 'guru', 'pegawai'], true)
    ? $card['photo_folder']
    : 'siswa';
$qrFile      = !empty($card['qr_code']) ? basename((string) $card['qr_code']) : '';
$qrFolder    = in_array($card['qr_folder'] ?? 'siswa', ['siswa', 'guru', 'pegawai'], true)
    ? $card['qr_folder']
    : 'siswa';

$cardId       = trim((string) ($card['card_id'] ?? ''));
$extraClass   = trim((string) ($card['extra_class'] ?? ''));
$dataFilename = trim((string) ($card['data_filename'] ?? ''));

$namaAplikasi = trim((string) ($sett_apps->nama_aplikasi ?? 'E-ABSENSI SEKOLAH'));
$namaSekolah  = trim((string) ($sett_apps->nama_sekolah ?? 'SMA PERSIS PAKENJENG'));
$alamatSek    = trim((string) ($sett_apps->alamat_sekolah ?? ''));
$logoFile     = !empty($sett_apps->logo_sekolah) ? basename((string) $sett_apps->logo_sekolah) : '';

// Format TTL Indonesia rapi
$bulanIndo = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
];
$tglFormatted = '';
if ($tglLahirRaw !== '' && $tglLahirRaw !== '0000-00-00' && $tglLahirRaw !== '1970-01-01') {
    $ts = strtotime($tglLahirRaw);
    if ($ts !== false) {
        $tglFormatted = date('d', $ts) . ' ' . ($bulanIndo[(int) date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
    } else {
        $tglFormatted = $tglLahirRaw;
    }
}
$ttlParts = array_filter([$tempatLahir, $tglFormatted], static fn ($v) => $v !== '');
$ttlDisplay = !empty($ttlParts) ? implode(', ', $ttlParts) : '-';
$alamatDisplay = $alamatRaw !== '' ? $alamatRaw : '-';

// Resolusi Foto Profil aman
if ($photoFile !== '' && is_file(FCPATH . 'assets/img/' . $photoFolder . '/' . $photoFile)) {
    $fotoUrl = base_url('assets/img/' . $photoFolder . '/' . rawurlencode($photoFile));
} elseif (is_file(FCPATH . 'assets/img/' . $photoFolder . '/default.png')) {
    $fotoUrl = base_url('assets/img/' . $photoFolder . '/default.png');
} elseif (is_file(FCPATH . 'assets/img/siswa/default.png')) {
    $fotoUrl = base_url('assets/img/siswa/default.png');
} else {
    $fotoUrl = base_url('assets/img/icon/default.png');
}

// Resolusi Logo Sekolah aman
if ($logoFile !== '' && is_file(FCPATH . 'assets/img/logo/' . $logoFile)) {
    $logoUrl = base_url('assets/img/logo/' . rawurlencode($logoFile));
} else {
    $logoUrl = base_url('assets/img/logo/default.png');
}

// Resolusi QR Code lokal dengan fallback API
$isExternalQr = false;
if ($qrFile !== '' && is_file(FCPATH . 'assets/img/qr/' . $qrFolder . '/' . $qrFile)) {
    $qrUrl = base_url('assets/img/qr/' . $qrFolder . '/' . rawurlencode($qrFile));
} else {
    $isExternalQr = true;
    $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($idValue !== '' ? $idValue : '0');
}
?>
<?php if (empty($GLOBALS['__kartu_siswa_card_css'])) : $GLOBALS['__kartu_siswa_card_css'] = true; ?>
<style>
    .mia-id-card {
        width: 480px;
        height: 300px;
        border-radius: 12px;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid #CBD5E1;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.10);
        display: flex;
        flex-direction: column;
        box-sizing: border-box;
        font-family: 'Plus Jakarta Sans', 'Inter', 'Segoe UI', Arial, sans-serif;
        color: #1E293B;
        position: relative;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .mia-id-card * {
        box-sizing: border-box;
    }

    .mia-id-header {
        height: 74px;
        background: linear-gradient(135deg, #00703C 0%, #004D29 100%);
        border-bottom: 3px solid #FACC15;
        padding: 10px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        flex-shrink: 0;
    }

    .mia-id-logo-wrap {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: #ffffff;
        border: 2px solid #FACC15;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
        padding: 3px;
    }

    .mia-id-logo-wrap img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
    }

    .mia-id-head-text {
        flex: 1;
        min-width: 0;
    }

    .mia-id-app-label {
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 0.9px;
        text-transform: uppercase;
        color: #FDE047;
        line-height: 1.2;
        margin-bottom: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .mia-id-school-name {
        font-size: 15px;
        font-weight: 800;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        color: #FFFFFF;
        line-height: 1.2;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .mia-id-sub {
        font-size: 8.5px;
        color: rgba(255, 255, 255, 0.85);
        margin-top: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .mia-id-body {
        flex: 1;
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 16px;
        background: linear-gradient(180deg, #FFFFFF 0%, #F8FAF9 100%);
        min-height: 0;
    }

    .mia-id-qr-col {
        flex: 0 0 112px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .mia-id-qr-box {
        width: 110px;
        height: 110px;
        background: #FFFFFF;
        border: 1.5px solid #00703C;
        border-radius: 8px;
        padding: 5px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .mia-id-qr-box img {
        width: 98px;
        height: 98px;
        display: block;
        object-fit: contain;
    }

    .mia-id-qr-caption {
        margin-top: 4px;
        font-size: 8px;
        font-weight: 700;
        letter-spacing: 0.7px;
        color: #00703C;
        text-transform: uppercase;
    }

    .mia-id-info-col {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .mia-id-badges {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 5px;
        margin-bottom: 5px;
    }

    .mia-id-badge-role {
        display: inline-block;
        background: #E6F4ED;
        color: #00703C;
        border: 1px solid #B7E4CC;
        font-size: 8.5px;
        font-weight: 800;
        letter-spacing: 0.6px;
        padding: 2px 7px;
        border-radius: 999px;
        text-transform: uppercase;
    }

    .mia-id-badge-class {
        display: inline-block;
        background: #FEF9C3;
        color: #854D0E;
        border: 1px solid #FDE047;
        font-size: 8.5px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px;
    }

    .mia-id-name {
        font-size: 13.5px;
        font-weight: 800;
        color: #0F172A;
        line-height: 1.25;
        margin: 0 0 6px 0;
        word-break: break-word;
    }

    .mia-id-meta {
        width: 100%;
        border-collapse: collapse;
        font-size: 10px;
        line-height: 1.4;
    }

    .mia-id-meta td {
        padding: 1.5px 0;
        vertical-align: top;
    }

    .mia-id-meta .meta-label {
        width: 46px;
        color: #64748B;
        font-weight: 600;
        white-space: nowrap;
    }

    .mia-id-meta .meta-sep {
        width: 10px;
        color: #64748B;
        text-align: center;
    }

    .mia-id-meta .meta-val {
        color: #1E293B;
        font-weight: 500;
        word-break: break-word;
    }

    .mia-id-meta .meta-val-id {
        color: #00703C;
        font-weight: 700;
        letter-spacing: 0.2px;
    }

    .mia-id-alamat-clamp {
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .mia-id-photo-col {
        flex: 0 0 84px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .mia-id-photo-frame {
        width: 82px;
        height: 104px;
        border-radius: 8px;
        border: 2px solid #00703C;
        background: #E2E8F0;
        overflow: hidden;
    }

    .mia-id-photo-frame img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .mia-id-footer {
        height: 26px;
        background: #004D29;
        border-top: 2px solid #FACC15;
        padding: 0 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-shrink: 0;
        font-size: 8.5px;
    }

    .mia-id-footer-address {
        color: #E2E8F0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        flex: 1;
        min-width: 0;
    }

    .mia-id-footer-tag {
        color: #FDE047;
        font-weight: 700;
        white-space: nowrap;
        flex-shrink: 0;
    }

    @media print {
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .mia-id-card {
            box-shadow: none !important;
        }
    }
</style>
<?php endif; ?>

<div <?= $cardId !== '' ? 'id="' . esc($cardId, 'attr') . '"' : '' ?>
     class="mia-id-card<?= $extraClass !== '' ? ' ' . esc($extraClass, 'attr') : '' ?>"
     <?= $dataFilename !== '' ? 'data-filename="' . esc($dataFilename, 'attr') . '"' : '' ?>>
    <div class="mia-id-header">
        <div class="mia-id-logo-wrap">
            <img src="<?= esc($logoUrl, 'attr') ?>" alt="Logo Sekolah">
        </div>
        <div class="mia-id-head-text">
            <div class="mia-id-app-label"><?= esc($namaAplikasi) ?></div>
            <h2 class="mia-id-school-name"><?= esc($namaSekolah) ?></h2>
            <div class="mia-id-sub">Sistem Presensi &amp; <?= $photoFolder === 'siswa' ? 'Kartu Pelajar Digital' : 'Kartu Identitas Digital' ?></div>
        </div>
    </div>

    <div class="mia-id-body">
        <div class="mia-id-qr-col">
            <div class="mia-id-qr-box">
                <img src="<?= esc($qrUrl, 'attr') ?>"<?= $isExternalQr ? ' crossorigin="anonymous"' : '' ?> alt="QR Code">
            </div>
            <div class="mia-id-qr-caption">Scan Absensi</div>
        </div>

        <div class="mia-id-info-col">
            <div class="mia-id-badges">
                <span class="mia-id-badge-role"><?= esc($roleTitle) ?></span>
                <?php if ($namaKelas !== '') : ?>
                    <span class="mia-id-badge-class"><?= esc($namaKelas) ?></span>
                <?php endif; ?>
            </div>
            <div class="mia-id-name"><?= esc($nama !== '' ? $nama : '-') ?></div>
            <table class="mia-id-meta">
                <tr>
                    <td class="meta-label"><?= esc($idLabel) ?></td>
                    <td class="meta-sep">:</td>
                    <td class="meta-val meta-val-id"><?= esc($idValue !== '' ? $idValue : '-') ?></td>
                </tr>
                <tr>
                    <td class="meta-label">TTL</td>
                    <td class="meta-sep">:</td>
                    <td class="meta-val"><?= esc($ttlDisplay) ?></td>
                </tr>
                <tr>
                    <td class="meta-label">Alamat</td>
                    <td class="meta-sep">:</td>
                    <td class="meta-val"><span class="mia-id-alamat-clamp"><?= esc($alamatDisplay) ?></span></td>
                </tr>
            </table>
        </div>

        <div class="mia-id-photo-col">
            <div class="mia-id-photo-frame">
                <img src="<?= esc($fotoUrl, 'attr') ?>" alt="Foto Profil">
            </div>
        </div>
    </div>

    <div class="mia-id-footer">
        <div class="mia-id-footer-address"><?= esc($alamatSek !== '' ? $alamatSek : $namaSekolah) ?></div>
        <div class="mia-id-footer-tag">Kartu Resmi</div>
    </div>
</div>
