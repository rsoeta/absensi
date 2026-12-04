<?php
$cfg = $cfg ?? [];

$namaSekolah = !empty($sett_apps->nama_sekolah)
    ? (string) $sett_apps->nama_sekolah
    : (!empty($sett_apps->nama_aplikasi) ? (string) $sett_apps->nama_aplikasi : 'Sistem Absensi Sekolah');
$alamatSekolah = !empty($sett_apps->alamat_sekolah) ? (string) $sett_apps->alamat_sekolah : '';
$kepalaSekolah = !empty($sett_apps->kepala_sekolah) ? (string) $sett_apps->kepala_sekolah : '';

$tagline = !empty($cfg['landing_tagline'])
    ? (string) $cfg['landing_tagline']
    : 'Mencetak Generasi Berakhlak Mulia, Cerdas, dan Berkemajuan';
$sejarahText = !empty($cfg['landing_sejarah'])
    ? (string) $cfg['landing_sejarah']
    : $namaSekolah . ' berdiri untuk memberikan pendidikan berkualitas dengan landasan nilai-nilai Islam dan semangat kemajuan. Sejak awal berdiri, sekolah ini telah berkomitmen mencetak lulusan yang unggul dalam akademik maupun akhlak.';

$warnaUtama = (!empty($cfg['landing_warna_utama']) && preg_match('/^#[0-9a-fA-F]{6}$/', $cfg['landing_warna_utama']))
    ? $cfg['landing_warna_utama'] : '#00703C';
$warnaAksen = (!empty($cfg['landing_warna_aksen']) && preg_match('/^#[0-9a-fA-F]{6}$/', $cfg['landing_warna_aksen']))
    ? $cfg['landing_warna_aksen'] : '#FACC15';

$logoFile = !empty($sett_apps->logo_sekolah) ? basename((string) $sett_apps->logo_sekolah) : '';
$hasCustomLogo = ($logoFile !== '' && is_file(FCPATH . 'assets/img/logo/' . $logoFile));
$logoPath = $hasCustomLogo
    ? FCPATH . 'assets/img/logo/' . $logoFile
    : FCPATH . 'assets/img/logo/default.png';
$logoUrl = $hasCustomLogo
    ? base_url('assets/img/logo/' . rawurlencode($logoFile))
    : base_url('assets/img/logo/default.png');

$bannerFile = !empty($banner_landing) ? basename((string) $banner_landing) : '';
$hasCustomBanner = ($bannerFile !== '' && is_file(FCPATH . 'assets/img/banner/' . $bannerFile));
$hasDefaultBanner = is_file(FCPATH . 'assets/img/web/background-web.png');
$bannerUrl = $hasCustomBanner
    ? base_url('assets/img/banner/' . rawurlencode($bannerFile))
    : base_url('assets/img/web/background-web.png');

if ($hasCustomBanner) {
    $ogImageUrl  = $bannerUrl;
    $ogImagePath = FCPATH . 'assets/img/banner/' . $bannerFile;
} elseif ($hasDefaultBanner) {
    $ogImageUrl  = base_url('assets/img/web/background-web.png');
    $ogImagePath = FCPATH . 'assets/img/web/background-web.png';
} else {
    $ogImageUrl  = $logoUrl;
    $ogImagePath = $logoPath;
}

$hasMap = (isset($geo_setting->latitude, $geo_setting->longitude)
    && is_numeric($geo_setting->latitude)
    && is_numeric($geo_setting->longitude));
$mapLat = $hasMap ? (float) $geo_setting->latitude : null;
$mapLng = $hasMap ? (float) $geo_setting->longitude : null;

$showSection = static function (string $key) use ($cfg): bool {
    return ($cfg[$key] ?? 'Ya') !== 'Tidak';
};

$waDigits = !empty($cfg['landing_wa']) ? preg_replace('/\D+/', '', (string) $cfg['landing_wa']) : '';
$publicEmail = (!empty($cfg['landing_email']) && filter_var($cfg['landing_email'], FILTER_VALIDATE_EMAIL))
    ? (string) $cfg['landing_email'] : '';

$safeUrl = static function (?string $url): string {
    $url = trim((string) $url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $url : '';
};

$igUrl = $safeUrl($cfg['landing_instagram'] ?? '');
$fbUrl = $safeUrl($cfg['landing_facebook'] ?? '');
$ytUrl = $safeUrl($cfg['landing_youtube'] ?? '');

$fasilitasList = !empty($fasilitas) ? $fasilitas : [
    (object) ['judul' => 'Laboratorium Komputer', 'ringkasan' => 'Dilengkapi komputer modern untuk menunjang pembelajaran.'],
    (object) ['judul' => 'Perpustakaan', 'ringkasan' => 'Koleksi buku yang lengkap dan nyaman untuk belajar.'],
    (object) ['judul' => 'Lapangan Olahraga', 'ringkasan' => 'Sarana olahraga untuk mendukung kesehatan siswa.'],
];

$programList = !empty($program) ? $program : [
    (object) ['judul' => 'Program Tahfidz', 'ringkasan' => 'Mendorong siswa untuk menghafal Al-Qur’an.'],
    (object) ['judul' => 'Program Literasi', 'ringkasan' => 'Melatih kemampuan menulis, membaca, dan berpikir kritis.'],
    (object) ['judul' => 'Program Sains', 'ringkasan' => 'Mengembangkan kreativitas dan inovasi dalam bidang sains.'],
];

$ekstrakurikulerList = !empty($ekstrakurikuler) ? $ekstrakurikuler : [
    (object) ['judul' => 'Pramuka', 'ringkasan' => 'Melatih kedisiplinan dan kemandirian siswa.'],
    (object) ['judul' => 'Futsal', 'ringkasan' => 'Mengembangkan bakat olahraga dan sportivitas.'],
    (object) ['judul' => 'English Club', 'ringkasan' => 'Meningkatkan kemampuan bahasa Inggris siswa.'],
];

$galeriSlides = [];
if (!empty($galeri)) {
    foreach ($galeri as $g) {
        $gFile = basename((string) ($g->gambar ?? ''));
        if ($gFile !== '' && is_file(FCPATH . 'assets/img/landing/' . $gFile)) {
            $galeriSlides[] = [
                'url'   => base_url('assets/img/landing/' . rawurlencode($gFile)),
                'judul' => (string) ($g->judul ?? 'Galeri Sekolah'),
            ];
        }
    }
} else {
    $fallbackGallery = [
        ['file' => 'FB_IMG_1788706313421.jpg', 'judul' => 'Foto Lingkungan 1'],
        ['file' => 'FB_IMG_1788706315549.jpg', 'judul' => 'Foto Lingkungan 2'],
        ['file' => 'FB_IMG_1788706321016.jpg', 'judul' => 'Foto Guru 1'],
        ['file' => 'FB_IMG_1788706323802.jpg', 'judul' => 'Foto Guru 2'],
    ];
    foreach ($fallbackGallery as $fg) {
        if (is_file(FCPATH . 'assets/img/web/' . $fg['file'])) {
            $galeriSlides[] = [
                'url'   => base_url('assets/img/web/' . $fg['file']),
                'judul' => $fg['judul'],
            ];
        }
    }
}

$safeBannerUrl = htmlspecialchars(str_replace(['(', ')', '\\', "\r", "\n"], '', $bannerUrl), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?= esc($namaSekolah) ?></title>
  <?= view('partials/og_meta', [
      'ogTitle'       => $namaSekolah,
      'ogDescription' => $tagline . ' - ' . $sejarahText,
      'ogUrl'         => base_url('/'),
      'ogType'        => 'website',
      'ogSiteName'    => $namaSekolah,
      'ogImageUrl'    => $ogImageUrl,
      'ogImagePath'   => $ogImagePath,
      'ogImageAlt'    => 'Banner ' . $namaSekolah,
      'themeColor'    => $warnaUtama,
  ]) ?>
  <script>
    (function() {
      try {
        var t = localStorage.getItem('mia_theme');
        if (t === 'dark' || t === 'light') {
          document.documentElement.setAttribute('data-theme', t);
        }
      } catch (e) {}
    })();
  </script>
  <!-- Sisipkan kode favicon dinamis di sini -->
  <?php if ($hasCustomLogo) : ?>
    <link rel="icon" type="image/png" href="<?= esc($logoUrl, 'attr') ?>">
  <?php else : ?>
    <link rel="icon" type="image/png" href="<?= esc(base_url('assets/img/logo/default.png'), 'attr') ?>">
  <?php endif; ?>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --mia-primary: <?= $warnaUtama ?>;
      --mia-primary-hover: #005A30;
      --mia-primary-dark: #004D29;
      --mia-primary-soft: #E6F4ED;
      --mia-accent: <?= $warnaAksen ?>;
      --mia-accent-hover: #EAB308;
      --mia-accent-soft: #FEF9C3;
      --mia-accent-text: #854D0E;
      --mia-bg: #F8FAF9;
      --mia-surface: #FFFFFF;
      --mia-text: #1E293B;
      --mia-text-muted: #64748B;
      --mia-border: #E2E8F0;
      --mia-footer-bg: #004D29;
      --mia-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
      --mia-font-heading: 'Plus Jakarta Sans', 'Poppins', sans-serif;
      --mia-font-body: 'Inter', 'Segoe UI', sans-serif;
    }

    [data-theme="dark"] {
      --mia-bg: #0B1912;
      --mia-surface: #12261C;
      --mia-border: #1E3A2B;
      --mia-primary: #10B981;
      --mia-primary-hover: #059669;
      --mia-primary-dark: #064E3B;
      --mia-primary-soft: rgba(16, 185, 129, 0.16);
      --mia-accent: #FDE047;
      --mia-accent-hover: #FACC15;
      --mia-accent-soft: rgba(253, 224, 71, 0.16);
      --mia-accent-text: #FDE047;
      --mia-text: #F1F5F9;
      --mia-text-muted: #94A3B8;
      --mia-footer-bg: #07140E;
      --mia-shadow: 0 6px 20px rgba(0, 0, 0, 0.35);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    html {
      scroll-behavior: smooth;
    }

    body {
      font-family: var(--mia-font-body);
      line-height: 1.65;
      color: var(--mia-text);
      background: var(--mia-bg);
      overflow-x: hidden;
      transition: background-color 0.2s ease, color 0.2s ease;
    }

    h1, h2, h3, .brand-name, .btn-cta {
      font-family: var(--mia-font-heading);
      letter-spacing: -0.015em;
    }

    /* ====== STICKY NAVBAR (PUTIH BERSIH / DARK SURFACE) ====== */
    .top-nav {
      background: var(--mia-surface);
      border-bottom: 1px solid var(--mia-border);
      position: sticky;
      top: 0;
      z-index: 1000;
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
    }

    .nav-inner {
      max-width: 1140px;
      margin: 0 auto;
      padding: 10px 18px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
    }

    .nav-brand {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      color: var(--mia-text);
      min-width: 0;
    }

    .nav-brand img {
      width: 36px;
      height: 36px;
      object-fit: contain;
      border-radius: 8px;
      flex-shrink: 0;
    }

    .brand-name {
      font-weight: 700;
      font-size: 0.98rem;
      color: var(--mia-text);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 4px;
      overflow-x: auto;
      scrollbar-width: none;
    }

    .nav-links::-webkit-scrollbar {
      display: none;
    }

    .nav-links a.nav-item-link {
      color: var(--mia-text);
      text-decoration: none;
      font-weight: 600;
      font-size: 0.88rem;
      padding: 7px 10px;
      border-radius: 8px;
      white-space: nowrap;
      transition: color 0.18s ease, background-color 0.18s ease;
    }

    .nav-links a.nav-item-link:hover {
      color: var(--mia-primary);
      background: var(--mia-primary-soft);
    }

    .nav-actions {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-shrink: 0;
    }

    .theme-toggle-btn {
      background: var(--mia-primary-soft);
      color: var(--mia-primary);
      border: 1px solid var(--mia-border);
      border-radius: 8px;
      padding: 7px 10px;
      font-size: 0.85rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .theme-toggle-btn:hover {
      background: var(--mia-primary);
      color: #FFFFFF;
    }

    .btn-cta {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: var(--mia-accent);
      color: #0F172A;
      text-decoration: none;
      font-weight: 700;
      font-size: 0.88rem;
      padding: 8px 16px;
      border-radius: 8px;
      transition: background-color 0.2s ease, transform 0.15s ease;
      white-space: nowrap;
    }

    .btn-cta:hover {
      background: var(--mia-accent-hover);
      transform: translateY(-1px);
    }

    .btn-outline-hero {
      display: inline-flex;
      align-items: center;
      background: rgba(255, 255, 255, 0.12);
      color: #FFFFFF;
      border: 1px solid rgba(255, 255, 255, 0.35);
      text-decoration: none;
      font-family: var(--mia-font-heading);
      font-weight: 600;
      font-size: 0.9rem;
      padding: 9px 18px;
      border-radius: 8px;
      transition: background-color 0.2s ease;
    }

    .btn-outline-hero:hover {
      background: rgba(255, 255, 255, 0.22);
    }

    /* ====== HERO SECTION (EMERALD GRADIENT + POLA GEOMETRIS ISLAMI) ====== */
    header.hero {
      position: relative;
      background:
        linear-gradient(135deg, rgba(0, 112, 60, 0.88) 0%, rgba(0, 77, 41, 0.94) 100%),
        url('<?= $safeBannerUrl ?>') no-repeat center/cover;
      color: #FFFFFF;
      padding: 64px 18px;
      text-align: center;
      overflow: hidden;
    }

    header.hero::before {
      content: "";
      position: absolute;
      inset: 0;
      opacity: 0.05;
      pointer-events: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80' viewBox='0 0 80 80'%3E%3Cg fill='none' stroke='%23ffffff' stroke-width='1.5'%3E%3Cpolygon points='40,6 49,31 74,40 49,49 40,74 31,49 6,40 31,31'/%3E%3Crect x='20' y='20' width='40' height='40' transform='rotate(45 40 40)'/%3E%3C/g%3E%3C/svg%3E");
      background-size: 80px 80px;
    }

    .hero-content {
      position: relative;
      z-index: 1;
      max-width: 780px;
      margin: 0 auto;
    }

    .hero-logo-wrap {
      display: inline-flex;
      padding: 10px;
      background: rgba(255, 255, 255, 0.14);
      border: 1px solid rgba(255, 255, 255, 0.28);
      border-radius: 14px;
      margin-bottom: 16px;
      backdrop-filter: blur(4px);
    }

    header.hero img.logo {
      width: 78px;
      height: 78px;
      object-fit: contain;
      display: block;
    }

    header.hero h1 {
      font-size: clamp(1.55rem, 4.4vw, 2.55rem);
      font-weight: 800;
      margin-bottom: 10px;
      line-height: 1.22;
      color: #FFFFFF;
    }

    header.hero p {
      font-size: clamp(0.95rem, 2.2vw, 1.12rem);
      max-width: 660px;
      margin: 0 auto 22px;
      color: rgba(255, 255, 255, 0.92);
    }

    .hero-cta-group {
      display: flex;
      justify-content: center;
      flex-wrap: wrap;
      gap: 10px;
    }

    /* ====== ALTERNATING SECTIONS & COMPACT CARDS ====== */
    .band {
      padding: 48px 18px;
      background: var(--mia-bg);
    }

    .band-surface {
      background: var(--mia-surface);
      border-top: 1px solid var(--mia-border);
      border-bottom: 1px solid var(--mia-border);
    }

    .section-inner {
      max-width: 1120px;
      margin: 0 auto;
    }

    .section-header {
      text-align: center;
      margin-bottom: 24px;
    }

    .section-badge {
      display: inline-block;
      padding: 4px 12px;
      border-radius: 999px;
      font-size: 0.76rem;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      background: var(--mia-primary-soft);
      color: var(--mia-primary);
      margin-bottom: 8px;
    }

    .section-badge-gold {
      background: var(--mia-accent-soft);
      color: var(--mia-accent-text);
    }

    .section-header h2 {
      color: var(--mia-text);
      font-size: clamp(1.4rem, 3.2vw, 1.9rem);
      font-weight: 800;
    }

    .sejarah-box {
      max-width: 860px;
      margin: 0 auto;
      background: var(--mia-surface);
      border: 1px solid var(--mia-border);
      border-left: 4px solid var(--mia-primary);
      border-radius: 12px;
      padding: 22px 24px;
      box-shadow: var(--mia-shadow);
      font-size: 0.96rem;
      color: var(--mia-text);
      text-align: justify;
    }

    .card-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 16px;
    }

    .card {
      background: var(--mia-surface);
      border: 1px solid var(--mia-border);
      border-top: 3px solid var(--mia-primary);
      padding: 18px 20px;
      border-radius: 12px;
      box-shadow: var(--mia-shadow);
      transition: transform 0.22s ease, box-shadow 0.22s ease;
      display: flex;
      flex-direction: column;
    }

    .card:hover {
      transform: translateY(-3px);
    }

    .card-pill {
      align-self: flex-start;
      font-size: 0.72rem;
      font-weight: 700;
      padding: 3px 9px;
      border-radius: 999px;
      background: var(--mia-primary-soft);
      color: var(--mia-primary);
      margin-bottom: 10px;
    }

    .card-pill-gold {
      background: var(--mia-accent-soft);
      color: var(--mia-accent-text);
    }

    .card h3 {
      font-size: 1.08rem;
      font-weight: 700;
      color: var(--mia-text);
      margin-bottom: 6px;
    }

    .card p {
      font-size: 0.9rem;
      color: var(--mia-text-muted);
      text-align: left;
    }

    .news-thumb {
      width: 100%;
      aspect-ratio: 16 / 9;
      object-fit: cover;
      border-radius: 8px;
      margin-bottom: 12px;
    }

    .news-date {
      font-size: 0.78rem;
      font-weight: 600;
      color: var(--mia-text-muted);
      margin-bottom: 4px;
    }

    .btn-read {
      display: inline-block;
      margin-top: auto;
      padding-top: 12px;
      color: var(--mia-primary);
      font-family: var(--mia-font-heading);
      font-weight: 700;
      font-size: 0.88rem;
      text-decoration: none;
    }

    .btn-read:hover {
      color: var(--mia-primary-hover);
      text-decoration: underline;
    }

    /* ====== GALERI SLIDER ====== */
    .slider-container {
      position: relative;
      max-width: 100%;
      width: 820px;
      margin: 0 auto;
      overflow: hidden;
      border-radius: 12px;
      border: 1px solid var(--mia-border);
      box-shadow: var(--mia-shadow);
    }

    .slider {
      display: flex;
      transition: transform 0.5s ease-in-out;
    }

    .slide {
      min-width: 100%;
      position: relative;
    }

    .slide img {
      width: 100%;
      aspect-ratio: 16 / 9;
      object-fit: cover;
      display: block;
    }

    .slide-caption {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background: linear-gradient(transparent, rgba(0, 77, 41, 0.88));
      color: #FFFFFF;
      padding: 16px 16px 10px;
      font-size: 0.9rem;
      font-weight: 600;
      text-align: left;
    }

    .prev,
    .next {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background: var(--mia-primary);
      color: #FFFFFF;
      border: 2px solid rgba(255, 255, 255, 0.65);
      width: 38px;
      height: 38px;
      cursor: pointer;
      border-radius: 50%;
      font-size: 15px;
      z-index: 10;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .prev:hover,
    .next:hover {
      background: var(--mia-primary-hover);
    }

    .prev { left: 12px; }
    .next { right: 12px; }

    /* ====== KONTAK & MAPS ====== */
    .contact-card {
      background: var(--mia-surface);
      border: 1px solid var(--mia-border);
      border-radius: 12px;
      padding: 20px;
      text-align: center;
      box-shadow: var(--mia-shadow);
    }

    .contact-card p {
      margin-bottom: 6px;
      font-size: 0.92rem;
      color: var(--mia-text);
    }

    .contact-card a {
      color: var(--mia-primary);
      font-weight: 600;
      text-decoration: none;
    }

    .contact-card a:hover {
      text-decoration: underline;
    }

    .social-links {
      margin-top: 12px;
      display: flex;
      justify-content: center;
      flex-wrap: wrap;
      gap: 8px;
    }

    .social-links a {
      padding: 5px 12px;
      border-radius: 8px;
      background: var(--mia-primary-soft);
      color: var(--mia-primary);
      font-size: 0.85rem;
      font-weight: 600;
    }

    .map-responsive {
      position: relative;
      overflow: hidden;
      padding-bottom: 50%;
      height: 0;
      margin-top: 18px;
      border-radius: 12px;
      border: 1px solid var(--mia-border);
      box-shadow: var(--mia-shadow);
    }

    .map-responsive iframe {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      border: 0;
    }

    /* ====== FOOTER (HIJAU GELAP #004D29 + GARIS EMAS #FACC15) ====== */
    footer {
      background: var(--mia-footer-bg);
      color: #E2E8F0;
      border-top: 4px solid var(--mia-accent);
      text-align: center;
      padding: 22px 16px;
      font-size: 0.86rem;
    }

    footer strong {
      color: #FFFFFF;
    }

    @media (max-width: 768px) {
      .nav-inner {
        flex-wrap: wrap;
        padding: 8px 12px;
      }

      .nav-links {
        order: 3;
        width: 100%;
        padding-top: 6px;
        border-top: 1px solid var(--mia-border);
      }

      header.hero {
        padding: 44px 14px;
      }

      .band {
        padding: 34px 14px;
      }
    }
  </style>
  <?= view('partials/custom_typography') ?>
</head>

<body>

  <!-- ====== STICKY NAVBAR ====== -->
  <nav class="top-nav">
    <div class="nav-inner">
      <a href="<?= base_url('/') ?>" class="nav-brand">
        <img src="<?= esc($logoUrl, 'attr') ?>" alt="Logo <?= esc($namaSekolah, 'attr') ?>">
        <span class="brand-name"><?= esc($namaSekolah) ?></span>
      </a>

      <div class="nav-links">
        <?php if ($showSection('landing_show_sejarah')) : ?><a href="#sejarah" class="nav-item-link">Sejarah</a><?php endif; ?>
        <?php if ($showSection('landing_show_fasilitas')) : ?><a href="#fasilitas" class="nav-item-link">Fasilitas</a><?php endif; ?>
        <?php if ($showSection('landing_show_program')) : ?><a href="#program" class="nav-item-link">Program</a><?php endif; ?>
        <?php if ($showSection('landing_show_ekstrakurikuler')) : ?><a href="#ekstrakurikuler" class="nav-item-link">Ekstrakurikuler</a><?php endif; ?>
        <?php if ($showSection('landing_show_galeri') && !empty($galeriSlides)) : ?><a href="#gallery" class="nav-item-link">Galeri</a><?php endif; ?>
        <?php if ($showSection('landing_show_berita')) : ?><a href="#berita" class="nav-item-link">Berita</a><?php endif; ?>
        <?php if ($showSection('landing_show_kontak')) : ?><a href="#kontak" class="nav-item-link">Kontak</a><?php endif; ?>
      </div>

      <div class="nav-actions">
        <button type="button" id="publicThemeToggle" class="theme-toggle-btn" title="Mode Terang / Gelap" aria-label="Ganti Mode Terang atau Gelap">&#9790;</button>
        <a href="<?= base_url('auth'); ?>" class="btn-cta">Login</a>
      </div>
    </div>
  </nav>

  <!-- ====== HERO SECTION ====== -->
  <header class="hero">
    <div class="hero-content">
      <div class="hero-logo-wrap">
        <img src="<?= esc($logoUrl, 'attr') ?>" alt="Logo <?= esc($namaSekolah, 'attr') ?>" class="logo">
      </div>
      <h1><?= esc($namaSekolah) ?></h1>
      <p><?= esc($tagline) ?></p>
      <div class="hero-cta-group">
        <a href="<?= base_url('auth'); ?>" class="btn-cta">Masuk Sistem Absensi &rarr;</a>
        <?php if ($showSection('landing_show_sejarah')) : ?>
          <a href="#sejarah" class="btn-outline-hero">Profil Sekolah</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- ====== SEJARAH ====== -->
  <?php if ($showSection('landing_show_sejarah')) : ?>
    <section id="sejarah" class="band band-surface">
      <div class="section-inner">
        <div class="section-header">
          <span class="section-badge">Profil Sekolah</span>
          <h2>Sejarah</h2>
        </div>
        <div class="sejarah-box">
          <?= nl2br(esc($sejarahText)) ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- ====== FASILITAS ====== -->
  <?php if ($showSection('landing_show_fasilitas')) : ?>
    <section id="fasilitas" class="band">
      <div class="section-inner">
        <div class="section-header">
          <span class="section-badge">Sarana &amp; Prasarana</span>
          <h2>Fasilitas</h2>
        </div>
        <div class="card-grid">
          <?php foreach ($fasilitasList as $item) : ?>
            <div class="card">
              <span class="card-pill">Fasilitas</span>
              <h3><?= esc($item->judul) ?></h3>
              <p><?= nl2br(esc($item->ringkasan ?? '')) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- ====== PROGRAM ====== -->
  <?php if ($showSection('landing_show_program')) : ?>
    <section id="program" class="band band-surface">
      <div class="section-inner">
        <div class="section-header">
          <span class="section-badge section-badge-gold">Keunggulan Akademik</span>
          <h2>Program Unggulan</h2>
        </div>
        <div class="card-grid">
          <?php foreach ($programList as $item) : ?>
            <div class="card">
              <span class="card-pill card-pill-gold">Program Unggulan</span>
              <h3><?= esc($item->judul) ?></h3>
              <p><?= nl2br(esc($item->ringkasan ?? '')) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- ====== EKSTRAKURIKULER ====== -->
  <?php if ($showSection('landing_show_ekstrakurikuler')) : ?>
    <section id="ekstrakurikuler" class="band">
      <div class="section-inner">
        <div class="section-header">
          <span class="section-badge">Pengembangan Bakat</span>
          <h2>Ekstrakurikuler</h2>
        </div>
        <div class="card-grid">
          <?php foreach ($ekstrakurikulerList as $item) : ?>
            <div class="card">
              <span class="card-pill">Ekstrakurikuler</span>
              <h3><?= esc($item->judul) ?></h3>
              <p><?= nl2br(esc($item->ringkasan ?? '')) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- ====== GALERI (SLIDER) ====== -->
  <?php if ($showSection('landing_show_galeri') && !empty($galeriSlides)) : ?>
    <section id="gallery" class="band band-surface">
      <div class="section-inner">
        <div class="section-header">
          <span class="section-badge">Dokumentasi</span>
          <h2>Galeri Sekolah</h2>
        </div>
        <div class="slider-container">
          <div class="slider">
            <?php foreach ($galeriSlides as $slide) : ?>
              <div class="slide">
                <img src="<?= esc($slide['url'], 'attr') ?>" alt="<?= esc($slide['judul'], 'attr') ?>">
                <?php if ($slide['judul'] !== '') : ?>
                  <div class="slide-caption"><?= esc($slide['judul']) ?></div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if (count($galeriSlides) > 1) : ?>
            <button class="prev" aria-label="Slide sebelumnya">&#10094;</button>
            <button class="next" aria-label="Slide berikutnya">&#10095;</button>
          <?php endif; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- ====== BERITA ====== -->
  <?php if ($showSection('landing_show_berita')) : ?>
    <section id="berita" class="band">
      <div class="section-inner">
        <div class="section-header">
          <span class="section-badge section-badge-gold">Informasi Terkini</span>
          <h2>Berita Terbaru</h2>
        </div>
        <?php if (!empty($berita)) : ?>
          <div class="card-grid">
            <?php foreach ($berita as $b) : ?>
              <?php
              $bFile = !empty($b->gambar) ? basename((string) $b->gambar) : '';
              $hasThumb = ($bFile !== '' && is_file(FCPATH . 'assets/img/landing/' . $bFile));
              ?>
              <div class="card">
                <?php if ($hasThumb) : ?>
                  <img src="<?= esc(base_url('assets/img/landing/' . rawurlencode($bFile)), 'attr') ?>" alt="<?= esc($b->judul, 'attr') ?>" class="news-thumb">
                <?php endif; ?>
                <span class="card-pill card-pill-gold">Berita</span>
                <?php if (!empty($b->tanggal)) : ?>
                  <div class="news-date"><?= esc(date('d M Y', strtotime($b->tanggal))) ?></div>
                <?php endif; ?>
                <h3><?= esc($b->judul) ?></h3>
                <p><?= esc($b->ringkasan ?? '') ?></p>
                <a href="<?= base_url('berita/' . (int) $b->id) ?>" class="btn-read">Baca Selengkapnya &rarr;</a>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else : ?>
          <p style="text-align:center; color: var(--mia-text-muted);">Belum ada berita terbaru yang dipublikasikan.</p>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- ====== KONTAK ====== -->
  <?php if ($showSection('landing_show_kontak')) : ?>
    <section id="kontak" class="band band-surface">
      <div class="section-inner">
        <div class="section-header">
          <span class="section-badge">Hubungi Kami</span>
          <h2>Kontak &amp; Lokasi</h2>
        </div>
        <div class="contact-card">
          <p><strong>Alamat:</strong> <?= $alamatSekolah !== '' ? esc($alamatSekolah) : '-' ?></p>
          <?php if ($kepalaSekolah !== '') : ?>
            <p><strong>Kepala Sekolah:</strong> <?= esc($kepalaSekolah) ?></p>
          <?php endif; ?>
          <?php if ($waDigits !== '') : ?>
            <p><strong>WhatsApp:</strong> <a href="<?= esc('https://wa.me/' . $waDigits, 'attr') ?>" target="_blank" rel="noopener noreferrer">+<?= esc($waDigits) ?></a></p>
          <?php endif; ?>
          <?php if ($publicEmail !== '') : ?>
            <p><strong>Email:</strong> <a href="<?= esc('mailto:' . $publicEmail, 'attr') ?>"><?= esc($publicEmail) ?></a></p>
          <?php endif; ?>

          <?php if ($igUrl !== '' || $fbUrl !== '' || $ytUrl !== '') : ?>
            <div class="social-links">
              <?php if ($igUrl !== '') : ?><a href="<?= esc($igUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer">Instagram</a><?php endif; ?>
              <?php if ($fbUrl !== '') : ?><a href="<?= esc($fbUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer">Facebook</a><?php endif; ?>
              <?php if ($ytUrl !== '') : ?><a href="<?= esc($ytUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer">YouTube</a><?php endif; ?>
            </div>
          <?php endif; ?>

          <?php if ($hasMap) : ?>
            <div class="map-responsive">
              <iframe src="<?= esc('https://maps.google.com/maps?q=' . $mapLat . ',' . $mapLng . '&z=16&output=embed', 'attr') ?>" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- ====== FOOTER ====== -->
  <footer>
    <p>&copy; <?= date('Y') ?> <strong><?= esc($namaSekolah) ?></strong>. All rights reserved.</p>
  </footer>

  <!-- ====== SLIDER & THEME TOGGLE SCRIPT ====== -->
  <script>
    (function() {
      var toggleBtn = document.getElementById('publicThemeToggle');
      if (toggleBtn) {
        function syncBtn() {
          var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
          toggleBtn.innerHTML = isDark ? '&#9728;' : '&#9790;';
        }
        syncBtn();
        toggleBtn.addEventListener('click', function() {
          var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
          document.documentElement.setAttribute('data-theme', next);
          try { localStorage.setItem('mia_theme', next); } catch (e) {}
          syncBtn();
        });
      }
    })();

    const slides = document.querySelectorAll(".slide");
    const slider = document.querySelector(".slider");
    const nextBtn = document.querySelector(".next");
    const prevBtn = document.querySelector(".prev");

    if (slider && slides.length > 1) {
      let currentIndex = 0;

      function showSlide(index) {
        if (index >= slides.length) currentIndex = 0;
        else if (index < 0) currentIndex = slides.length - 1;
        else currentIndex = index;

        slider.style.transform = `translateX(${-currentIndex * 100}%)`;
      }

      if (nextBtn) {
        nextBtn.addEventListener("click", () => showSlide(currentIndex + 1));
      }
      if (prevBtn) {
        prevBtn.addEventListener("click", () => showSlide(currentIndex - 1));
      }

      setInterval(() => showSlide(currentIndex + 1), 4000);
    }
  </script>

</body>

</html>
