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
    ? $cfg['landing_warna_utama'] : '#003366';
$warnaAksen = (!empty($cfg['landing_warna_aksen']) && preg_match('/^#[0-9a-fA-F]{6}$/', $cfg['landing_warna_aksen']))
    ? $cfg['landing_warna_aksen'] : '#ffd700';

// Hitung luminansi agar teks navbar/footer & judul selalu kontras dengan warna tema
[$r, $g, $b] = sscanf($warnaUtama, '#%02x%02x%02x');
$luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
$onPrimaryText = ($luminance > 0.62) ? '#111827' : '#ffffff';
$navHoverBg = ($luminance > 0.62) ? 'rgba(0, 0, 0, 0.10)' : 'rgba(255, 255, 255, 0.15)';

[$ar, $ag, $ab] = sscanf($warnaAksen, '#%02x%02x%02x');
$accentLum = (0.299 * $ar + 0.587 * $ag + 0.114 * $ab) / 255;
$navHoverColor = (abs($luminance - $accentLum) < 0.25)
    ? (($luminance > 0.62) ? '#000000' : '#ffd700')
    : $warnaAksen;
$headingColor = ($luminance > 0.72)
    ? sprintf('#%02x%02x%02x', (int) round($r * 0.45), (int) round($g * 0.45), (int) round($b * 0.45))
    : $warnaUtama;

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
  <!-- Sisipkan kode favicon dinamis di sini -->
  <?php if ($hasCustomLogo) : ?>
    <link rel="icon" type="image/png" href="<?= esc($logoUrl, 'attr') ?>">
  <?php else : ?>
    <link rel="icon" type="image/png" href="<?= esc(base_url('assets/img/logo/default.png'), 'attr') ?>">
  <?php endif; ?>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Google+Sans:ital,opsz,wght@0,17..18,400..700;1,17..18,400..700&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary-color: <?= $warnaUtama ?>;
      --accent-color: <?= $warnaAksen ?>;
      --on-primary-color: <?= $onPrimaryText ?>;
      --nav-hover-color: <?= $navHoverColor ?>;
      --nav-hover-bg: <?= $navHoverBg ?>;
      --heading-color: <?= $headingColor ?>;
    }

    /* ====== RESET & GLOBAL ====== */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      line-height: 1.6;
      color: #333;
      background: #f8f9fa;
      overflow-x: hidden;
    }

    h2 {
      text-align: center;
      margin: 30px 0 15px;
      color: var(--heading-color);
      font-size: clamp(1.5rem, 4vw, 2rem);
    }

    /* ====== HEADER ====== */
    header {
      background: linear-gradient(rgba(0, 0, 0, 0.65), rgba(0, 0, 0, 0.65)), url('<?= htmlspecialchars(str_replace(['(', ')', '\\', "\r", "\n"], '', $bannerUrl), ENT_QUOTES, 'UTF-8') ?>') no-repeat center/cover;
      color: white;
      padding: 60px 15px;
      text-align: center;
    }

    header img.logo {
      width: 90px;
      height: auto;
      margin-bottom: 12px;
    }

    header h1 {
      font-size: clamp(1.4rem, 5vw, 2.5rem);
      margin-bottom: 10px;
      line-height: 1.3;
    }

    header p {
      font-size: clamp(0.9rem, 2.5vw, 1.15rem);
      max-width: 700px;
      margin: 0 auto;
      opacity: 0.9;
    }

    /* ====== NAVBAR RESPONSIVE ====== */
    nav {
      background: var(--primary-color);
      padding: 10px 5px;
      text-align: center;
      position: sticky;
      top: 0;
      z-index: 1000;
      white-space: nowrap;
      overflow-x: auto;
      scrollbar-width: none;
    }

    nav::-webkit-scrollbar {
      display: none;
    }

    nav a {
      color: var(--on-primary-color);
      margin: 0 4px;
      padding: 6px 10px;
      border-radius: 6px;
      text-decoration: none;
      font-weight: 600;
      font-size: 0.95rem;
      display: inline-block;
      transition: color 0.2s, background-color 0.2s;
    }

    nav a:hover {
      color: var(--nav-hover-color);
      background: var(--nav-hover-bg);
    }

    /* ====== SECTION & GRID ====== */
    section {
      padding: 40px 15px;
      max-width: 1100px;
      margin: auto;
    }

    section p {
      font-size: 0.95rem;
      text-align: justify;
    }

    .card-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 15px;
      margin-top: 20px;
    }

    .card {
      background: white;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
      transition: transform 0.3s;
      display: flex;
      flex-direction: column;
    }

    .card:hover {
      transform: translateY(-3px);
    }

    .card h3 {
      font-size: 1.15rem;
      color: var(--heading-color);
      margin-bottom: 8px;
    }

    .card p {
      font-size: 0.9rem;
      color: #555;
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
      font-size: 0.8rem;
      color: #777;
      margin-bottom: 6px;
    }

    .btn-read {
      display: inline-block;
      margin-top: auto;
      padding-top: 12px;
      color: var(--heading-color);
      font-weight: 600;
      font-size: 0.9rem;
      text-decoration: none;
    }

    .btn-read:hover {
      text-decoration: underline;
    }

    /* ====== GALERI SLIDER ====== */
    .gallery {
      padding: 40px 15px;
      background: #f1f3f5;
      text-align: center;
      max-width: 100%;
    }

    .slider-container {
      position: relative;
      max-width: 100%;
      width: 800px;
      margin: auto;
      overflow: hidden;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .slider {
      display: flex;
      transition: transform 0.5s ease-in-out;
    }

    .slide {
      min-width: 100%;
      box-sizing: border-box;
      position: relative;
    }

    .slide img {
      width: 100%;
      height: auto;
      aspect-ratio: 16 / 9;
      object-fit: cover;
      display: block;
      border-radius: 10px;
    }

    .slide-caption {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background: rgba(0, 0, 0, 0.55);
      color: #fff;
      padding: 8px 14px;
      font-size: 0.9rem;
      text-align: left;
    }

    .prev,
    .next {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background: var(--primary-color);
      opacity: 0.85;
      color: var(--on-primary-color);
      border: none;
      padding: 10px 14px;
      cursor: pointer;
      border-radius: 50%;
      font-size: 16px;
      z-index: 10;
    }

    .prev {
      left: 10px;
    }

    .next {
      right: 10px;
    }

    /* ====== KONTAK & MAPS ====== */
    #kontak p {
      text-align: center;
      margin-bottom: 6px;
      font-size: 0.92rem;
    }

    #kontak p:first-of-type {
      margin-top: 10px;
    }

    .social-links {
      text-align: center;
      margin-top: 10px;
    }

    .social-links a {
      display: inline-block;
      margin: 4px 8px;
      color: var(--heading-color);
      font-weight: 600;
      text-decoration: none;
      font-size: 0.9rem;
    }

    .social-links a:hover {
      text-decoration: underline;
    }

    .map-responsive {
      position: relative;
      overflow: hidden;
      padding-bottom: 56.25%;
      height: 0;
      margin-top: 20px;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .map-responsive iframe {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      border: 0;
    }

    /* ====== FOOTER ====== */
    footer {
      background: var(--primary-color);
      color: var(--on-primary-color);
      text-align: center;
      padding: 20px 15px;
      margin-top: 30px;
      font-size: 0.85rem;
    }

    /* ====== MEDIA QUERIES KHUSUS MOBILE ====== */
    @media (max-width: 768px) {
      header {
        padding: 40px 15px;
      }

      nav {
        text-align: left;
        padding: 8px 12px;
      }

      nav a {
        margin: 0 10px;
        font-size: 0.9rem;
      }

      section {
        padding: 30px 15px;
      }
    }
  </style>
</head>

<body>

  <!-- ====== HEADER ====== -->
  <header>
    <img src="<?= esc($logoUrl, 'attr') ?>" alt="Logo <?= esc($namaSekolah, 'attr') ?>" class="logo">
    <h1><?= esc($namaSekolah) ?></h1>
    <p><?= esc($tagline) ?></p>
  </header>

  <!-- ====== NAVBAR (Scrollable di Mobile) ====== -->
  <nav>
    <?php if ($showSection('landing_show_sejarah')) : ?><a href="#sejarah">Sejarah</a><?php endif; ?>
    <?php if ($showSection('landing_show_fasilitas')) : ?><a href="#fasilitas">Fasilitas</a><?php endif; ?>
    <?php if ($showSection('landing_show_program')) : ?><a href="#program">Program</a><?php endif; ?>
    <?php if ($showSection('landing_show_ekstrakurikuler')) : ?><a href="#ekstrakurikuler">Ekstrakurikuler</a><?php endif; ?>
    <?php if ($showSection('landing_show_galeri') && !empty($galeriSlides)) : ?><a href="#gallery">Galeri</a><?php endif; ?>
    <?php if ($showSection('landing_show_berita')) : ?><a href="#berita">Berita</a><?php endif; ?>
    <?php if ($showSection('landing_show_kontak')) : ?><a href="#kontak">Kontak</a><?php endif; ?>
    <a href="<?= base_url('auth'); ?>">Login</a>
  </nav>

  <!-- ====== SEJARAH ====== -->
  <?php if ($showSection('landing_show_sejarah')) : ?>
    <section id="sejarah">
      <h2>Sejarah</h2>
      <p><?= nl2br(esc($sejarahText)) ?></p>
    </section>
  <?php endif; ?>

  <!-- ====== FASILITAS ====== -->
  <?php if ($showSection('landing_show_fasilitas')) : ?>
    <section id="fasilitas">
      <h2>Fasilitas</h2>
      <div class="card-grid">
        <?php foreach ($fasilitasList as $item) : ?>
          <div class="card">
            <h3><?= esc($item->judul) ?></h3>
            <p><?= nl2br(esc($item->ringkasan ?? '')) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- ====== PROGRAM ====== -->
  <?php if ($showSection('landing_show_program')) : ?>
    <section id="program">
      <h2>Program Unggulan</h2>
      <div class="card-grid">
        <?php foreach ($programList as $item) : ?>
          <div class="card">
            <h3><?= esc($item->judul) ?></h3>
            <p><?= nl2br(esc($item->ringkasan ?? '')) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- ====== EKSTRAKURIKULER ====== -->
  <?php if ($showSection('landing_show_ekstrakurikuler')) : ?>
    <section id="ekstrakurikuler">
      <h2>Ekstrakurikuler</h2>
      <div class="card-grid">
        <?php foreach ($ekstrakurikulerList as $item) : ?>
          <div class="card">
            <h3><?= esc($item->judul) ?></h3>
            <p><?= nl2br(esc($item->ringkasan ?? '')) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- ====== GALERI (SLIDER) ====== -->
  <?php if ($showSection('landing_show_galeri') && !empty($galeriSlides)) : ?>
    <section id="gallery" class="gallery">
      <h2>Galeri Sekolah</h2>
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
    </section>
  <?php endif; ?>

  <!-- ====== BERITA ====== -->
  <?php if ($showSection('landing_show_berita')) : ?>
    <section id="berita">
      <h2>Berita Terbaru</h2>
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
        <p style="text-align:center; color:#666;">Belum ada berita terbaru yang dipublikasikan.</p>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <!-- ====== KONTAK ====== -->
  <?php if ($showSection('landing_show_kontak')) : ?>
    <section id="kontak">
      <h2>Kontak</h2>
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
    </section>
  <?php endif; ?>

  <!-- ====== FOOTER ====== -->
  <footer>
    <p>&copy; <?= date('Y') ?> <?= esc($namaSekolah) ?>. All rights reserved.</p>
  </footer>

  <!-- ====== SLIDER SCRIPT ====== -->
  <script>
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
