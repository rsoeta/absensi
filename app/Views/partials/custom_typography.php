<?php
/**
 * Custom Typography Partial
 *
 * Memuat konfigurasi font heading, font body, dan ukuran font dasar dari tabel `config`,
 * menyisipkan stylesheet Google Fonts sesuai allowlist, dan menimpa CSS variables / rules
 * tipografi agar berlaku konsisten di Web Profil, Admin Dashboard, Portal User, Login, dan Kios.
 */

$allowedHeadingFonts = [
    'Plus Jakarta Sans' => 'Plus+Jakarta+Sans:wght@600;700;800',
    'Poppins'           => 'Poppins:wght@600;700;800',
    'Inter'             => 'Inter:wght@600;700;800',
    'Montserrat'        => 'Montserrat:wght@600;700;800',
    'Outfit'            => 'Outfit:wght@600;700;800',
    'Nunito'            => 'Nunito:wght@600;700;800',
    'Merriweather'      => 'Merriweather:wght@700;900',
    'Amiri'             => 'Amiri:wght@700',
];

$allowedBodyFonts = [
    'Inter'             => 'Inter:wght@400;500;600;700',
    'Plus Jakarta Sans' => 'Plus+Jakarta+Sans:wght@400;500;600;700',
    'Poppins'           => 'Poppins:wght@400;500;600;700',
    'Roboto'            => 'Roboto:wght@400;500;700',
    'Open Sans'         => 'Open+Sans:wght@400;500;600;700',
    'Nunito'            => 'Nunito:wght@400;500;600;700',
    'Lato'              => 'Lato:wght@400;700',
];

$fontHeading = 'Plus Jakarta Sans';
$fontBody    = 'Inter';
$fontSizePx  = 14;

try {
    $db = \Config\Database::connect();
    $rows = $db->table('config')
        ->select('nama_config, value')
        ->whereIn('nama_config', ['app_font_heading', 'app_font_body', 'app_font_size'])
        ->get()
        ->getResultArray();

    foreach ($rows as $row) {
        $key = $row['nama_config'] ?? '';
        $val = trim((string) ($row['value'] ?? ''));

        if ($key === 'app_font_heading' && isset($allowedHeadingFonts[$val])) {
            $fontHeading = $val;
        } elseif ($key === 'app_font_body' && isset($allowedBodyFonts[$val])) {
            $fontBody = $val;
        } elseif ($key === 'app_font_size' && is_numeric($val)) {
            $fontSizePx = max(12, min(18, (int) $val));
        }
    }
} catch (\Throwable $e) {
    // Gunakan default jika tabel config belum tersedia atau koneksi gagal
}

$families = [];
$families[] = 'family=' . $allowedBodyFonts[$fontBody];
if ($fontHeading !== $fontBody) {
    $families[] = 'family=' . $allowedHeadingFonts[$fontHeading];
} else {
    // Pastikan bobot 600-800 juga termuat bila font heading & body sama
    $families = ['family=' . $allowedHeadingFonts[$fontHeading], 'family=' . $allowedBodyFonts[$fontBody]];
    $families = array_unique($families);
}

$googleFontsUrl = 'https://fonts.googleapis.com/css2?' . implode('&', $families) . '&display=swap';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?= htmlspecialchars($googleFontsUrl, ENT_QUOTES, 'UTF-8') ?>">
<style id="custom-typography-vars">
  :root {
    --mia-font-heading: '<?= $fontHeading ?>', 'Plus Jakarta Sans', 'Poppins', sans-serif;
    --mia-font-body: '<?= $fontBody ?>', 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    --mia-font-size-base: <?= $fontSizePx ?>px;
  }

  html,
  body {
    font-family: var(--mia-font-body) !important;
    font-size: var(--mia-font-size-base);
  }

  body {
    font-size: var(--mia-font-size-base);
  }

  h1, h2, h3, h4, h5, h6,
  .h1, .h2, .h3, .h4, .h5, .h6,
  .page-header,
  .panel-title,
  .card-title,
  .brand-text,
  .section-title,
  .hero-title {
    font-family: var(--mia-font-heading) !important;
  }

  .table,
  .form-control,
  .form-select,
  .btn,
  .menu-text,
  .nav-link,
  .dropdown-item,
  p,
  td,
  th,
  label,
  input,
  select,
  textarea {
    font-family: var(--mia-font-body);
  }

  .table,
  .form-control,
  .form-select,
  .btn,
  .menu-text {
    font-size: var(--mia-font-size-base);
  }
</style>
