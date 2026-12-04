<?php
$cfg = $cfg ?? [];

$namaSekolah = !empty($sett_apps->nama_sekolah)
    ? (string) $sett_apps->nama_sekolah
    : (!empty($sett_apps->nama_aplikasi) ? (string) $sett_apps->nama_aplikasi : 'Sistem Absensi Sekolah');

$warnaUtama = (!empty($cfg['landing_warna_utama']) && preg_match('/^#[0-9a-fA-F]{6}$/', $cfg['landing_warna_utama']))
    ? $cfg['landing_warna_utama'] : '#003366';
$warnaAksen = (!empty($cfg['landing_warna_aksen']) && preg_match('/^#[0-9a-fA-F]{6}$/', $cfg['landing_warna_aksen']))
    ? $cfg['landing_warna_aksen'] : '#ffd700';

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

$thumbFile = !empty($berita->gambar) ? basename((string) $berita->gambar) : '';
$hasThumb = ($thumbFile !== '' && is_file(FCPATH . 'assets/img/landing/' . $thumbFile));
$kontenBerita = trim((string) ($berita->isi ?? ''));
if ($kontenBerita === '') {
    $kontenBerita = (string) ($berita->ringkasan ?? '');
}

$bannerFile = !empty($banner_landing) ? basename((string) $banner_landing) : '';
if ($hasThumb) {
    $ogImageUrl  = base_url('assets/img/landing/' . rawurlencode($thumbFile));
    $ogImagePath = FCPATH . 'assets/img/landing/' . $thumbFile;
} elseif ($bannerFile !== '' && is_file(FCPATH . 'assets/img/banner/' . $bannerFile)) {
    $ogImageUrl  = base_url('assets/img/banner/' . rawurlencode($bannerFile));
    $ogImagePath = FCPATH . 'assets/img/banner/' . $bannerFile;
} elseif (is_file(FCPATH . 'assets/img/web/background-web.png')) {
    $ogImageUrl  = base_url('assets/img/web/background-web.png');
    $ogImagePath = FCPATH . 'assets/img/web/background-web.png';
} else {
    $ogImageUrl  = $logoUrl;
    $ogImagePath = $logoPath;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($berita->judul) ?> - <?= esc($namaSekolah) ?></title>
  <?= view('partials/og_meta', [
      'ogTitle'       => $berita->judul . ' - ' . $namaSekolah,
      'ogDescription' => !empty($berita->ringkasan) ? $berita->ringkasan : $kontenBerita,
      'ogUrl'         => base_url('berita/' . (int) $berita->id),
      'ogType'        => 'article',
      'ogSiteName'    => $namaSekolah,
      'ogImageUrl'    => $ogImageUrl,
      'ogImagePath'   => $ogImagePath,
      'ogImageAlt'    => $berita->judul,
      'themeColor'    => $warnaUtama,
      'publishedTime' => !empty($berita->tanggal) ? date('c', strtotime($berita->tanggal)) : '',
  ]) ?>
  <link rel="icon" type="image/png" href="<?= esc($logoUrl, 'attr') ?>">
  <style>
    :root {
      --primary-color: <?= $warnaUtama ?>;
      --accent-color: <?= $warnaAksen ?>;
      --on-primary-color: <?= $onPrimaryText ?>;
      --nav-hover-color: <?= $navHoverColor ?>;
      --nav-hover-bg: <?= $navHoverBg ?>;
      --heading-color: <?= $headingColor ?>;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      line-height: 1.75;
      color: #333;
      background: #f8f9fa;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    nav {
      background: var(--primary-color);
      padding: 12px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    nav .brand {
      display: flex;
      align-items: center;
      gap: 10px;
      color: var(--on-primary-color);
      text-decoration: none;
      font-weight: 700;
      font-size: 1rem;
    }

    nav .brand img {
      width: 34px;
      height: 34px;
      object-fit: contain;
      border-radius: 4px;
    }

    nav .nav-links a {
      color: var(--on-primary-color);
      text-decoration: none;
      font-weight: 600;
      margin-left: 8px;
      padding: 6px 10px;
      border-radius: 6px;
      font-size: 0.95rem;
      transition: color 0.2s, background-color 0.2s;
    }

    nav .nav-links a:hover {
      color: var(--nav-hover-color);
      background: var(--nav-hover-bg);
    }

    main {
      flex: 1;
      max-width: 900px;
      width: 100%;
      margin: 30px auto;
      padding: 0 15px;
    }

    .article-card {
      background: #fff;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
    }

    .back-link {
      display: inline-block;
      margin-bottom: 16px;
      color: var(--heading-color);
      text-decoration: none;
      font-weight: 600;
      font-size: 0.92rem;
    }

    .back-link:hover {
      text-decoration: underline;
    }

    .article-title {
      color: var(--heading-color);
      font-size: clamp(1.5rem, 3.5vw, 2.1rem);
      line-height: 1.3;
      margin-bottom: 10px;
    }

    .article-meta {
      color: #6c757d;
      font-size: 0.9rem;
      margin-bottom: 20px;
    }

    .article-thumb {
      width: 100%;
      max-height: 440px;
      object-fit: cover;
      border-radius: 10px;
      margin-bottom: 22px;
    }

    .article-body {
      font-size: 1rem;
      color: #2c2c2c;
      text-align: justify;
    }

    .related-section {
      margin-top: 36px;
    }

    .related-section h2 {
      color: var(--heading-color);
      font-size: 1.35rem;
      margin-bottom: 14px;
    }

    .related-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 15px;
    }

    .related-card {
      background: #fff;
      padding: 16px;
      border-radius: 10px;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.07);
      text-decoration: none;
      color: inherit;
      display: block;
      transition: transform 0.2s;
    }

    .related-card:hover {
      transform: translateY(-3px);
    }

    .related-card img {
      width: 100%;
      aspect-ratio: 16 / 9;
      object-fit: cover;
      border-radius: 6px;
      margin-bottom: 10px;
    }

    .related-card h3 {
      color: var(--heading-color);
      font-size: 1.02rem;
      margin-bottom: 6px;
    }

    .related-card span {
      font-size: 0.8rem;
      color: #6c757d;
    }

    footer {
      background: var(--primary-color);
      color: var(--on-primary-color);
      text-align: center;
      padding: 18px 15px;
      margin-top: 40px;
      font-size: 0.85rem;
    }

    @media (max-width: 600px) {
      .article-card {
        padding: 20px;
      }
    }
  </style>
</head>

<body>
  <nav>
    <a href="<?= base_url('/') ?>" class="brand">
      <img src="<?= esc($logoUrl, 'attr') ?>" alt="Logo">
      <span><?= esc($namaSekolah) ?></span>
    </a>
    <div class="nav-links">
      <a href="<?= base_url('/') ?>">&larr; Beranda</a>
      <a href="<?= base_url('auth') ?>">Login</a>
    </div>
  </nav>

  <main>
    <article class="article-card">
      <a href="<?= base_url('/#berita') ?>" class="back-link">&larr; Kembali ke Daftar Berita</a>
      <h1 class="article-title"><?= esc($berita->judul) ?></h1>
      <?php if (!empty($berita->tanggal)) : ?>
        <div class="article-meta">Dipublikasikan pada <?= esc(date('d M Y', strtotime($berita->tanggal))) ?></div>
      <?php endif; ?>

      <?php if ($hasThumb) : ?>
        <img src="<?= esc(base_url('assets/img/landing/' . rawurlencode($thumbFile)), 'attr') ?>" alt="<?= esc($berita->judul, 'attr') ?>" class="article-thumb">
      <?php endif; ?>

      <div class="article-body">
        <?= nl2br(esc($kontenBerita)) ?>
      </div>
    </article>

    <?php if (!empty($berita_lainnya)) : ?>
      <section class="related-section">
        <h2>Berita Lainnya</h2>
        <div class="related-grid">
          <?php foreach ($berita_lainnya as $item) : ?>
            <?php
            $relFile = !empty($item->gambar) ? basename((string) $item->gambar) : '';
            $hasRelThumb = ($relFile !== '' && is_file(FCPATH . 'assets/img/landing/' . $relFile));
            ?>
            <a href="<?= base_url('berita/' . (int) $item->id) ?>" class="related-card">
              <?php if ($hasRelThumb) : ?>
                <img src="<?= esc(base_url('assets/img/landing/' . rawurlencode($relFile)), 'attr') ?>" alt="<?= esc($item->judul, 'attr') ?>">
              <?php endif; ?>
              <h3><?= esc($item->judul) ?></h3>
              <?php if (!empty($item->tanggal)) : ?>
                <span><?= esc(date('d M Y', strtotime($item->tanggal))) ?></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <footer>
    <p>&copy; <?= date('Y') ?> <?= esc($namaSekolah) ?>. All rights reserved.</p>
  </footer>
</body>

</html>
