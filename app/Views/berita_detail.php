<?php
$cfg = $cfg ?? [];

$namaSekolah = !empty($sett_apps->nama_sekolah)
    ? (string) $sett_apps->nama_sekolah
    : (!empty($sett_apps->nama_aplikasi) ? (string) $sett_apps->nama_aplikasi : 'Sistem Absensi Sekolah');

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
  <link rel="icon" type="image/png" href="<?= esc($logoUrl, 'attr') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --mia-primary: <?= $warnaUtama ?>;
      --mia-primary-hover: #005A30;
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

    body {
      font-family: var(--mia-font-body);
      line-height: 1.75;
      color: var(--mia-text);
      background: var(--mia-bg);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    h1, h2, h3, .brand, .btn-cta {
      font-family: var(--mia-font-heading);
      letter-spacing: -0.015em;
    }

    .top-nav {
      background: var(--mia-surface);
      border-bottom: 1px solid var(--mia-border);
      position: sticky;
      top: 0;
      z-index: 1000;
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
    }

    .nav-inner {
      max-width: 1120px;
      margin: 0 auto;
      padding: 10px 18px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 10px;
      color: var(--mia-text);
      text-decoration: none;
      font-weight: 700;
      font-size: 0.98rem;
    }

    .brand img {
      width: 34px;
      height: 34px;
      object-fit: contain;
      border-radius: 8px;
    }

    .nav-actions {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .nav-link-home {
      color: var(--mia-text);
      text-decoration: none;
      font-weight: 600;
      padding: 7px 11px;
      border-radius: 8px;
      font-size: 0.88rem;
    }

    .nav-link-home:hover {
      background: var(--mia-primary-soft);
      color: var(--mia-primary);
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
    }

    .btn-cta {
      background: var(--mia-accent);
      color: #0F172A;
      text-decoration: none;
      font-weight: 700;
      font-size: 0.88rem;
      padding: 8px 16px;
      border-radius: 8px;
    }

    .btn-cta:hover {
      background: var(--mia-accent-hover);
    }

    main {
      flex: 1;
      max-width: 900px;
      width: 100%;
      margin: 28px auto;
      padding: 0 16px;
    }

    .article-card {
      background: var(--mia-surface);
      border: 1px solid var(--mia-border);
      border-top: 4px solid var(--mia-primary);
      padding: 28px;
      border-radius: 12px;
      box-shadow: var(--mia-shadow);
    }

    .back-link {
      display: inline-block;
      margin-bottom: 14px;
      color: var(--mia-primary);
      text-decoration: none;
      font-weight: 600;
      font-size: 0.9rem;
    }

    .back-link:hover {
      text-decoration: underline;
    }

    .article-badge {
      display: inline-block;
      padding: 3px 10px;
      border-radius: 999px;
      background: var(--mia-accent-soft);
      color: var(--mia-accent-text);
      font-size: 0.75rem;
      font-weight: 700;
      margin-bottom: 10px;
    }

    .article-title {
      color: var(--mia-text);
      font-size: clamp(1.45rem, 3.5vw, 2.05rem);
      font-weight: 800;
      line-height: 1.3;
      margin-bottom: 8px;
    }

    .article-meta {
      color: var(--mia-text-muted);
      font-size: 0.88rem;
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
      font-size: 0.98rem;
      color: var(--mia-text);
      text-align: justify;
    }

    .related-section {
      margin-top: 32px;
    }

    .related-section h2 {
      color: var(--mia-text);
      font-size: 1.3rem;
      margin-bottom: 14px;
    }

    .related-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 15px;
    }

    .related-card {
      background: var(--mia-surface);
      border: 1px solid var(--mia-border);
      border-top: 3px solid var(--mia-primary);
      padding: 16px;
      border-radius: 12px;
      box-shadow: var(--mia-shadow);
      text-decoration: none;
      color: inherit;
      display: block;
      transition: transform 0.2s ease;
    }

    .related-card:hover {
      transform: translateY(-3px);
    }

    .related-card img {
      width: 100%;
      aspect-ratio: 16 / 9;
      object-fit: cover;
      border-radius: 8px;
      margin-bottom: 10px;
    }

    .related-card h3 {
      color: var(--mia-text);
      font-size: 1rem;
      margin-bottom: 6px;
    }

    .related-card span {
      font-size: 0.8rem;
      color: var(--mia-text-muted);
    }

    footer {
      background: var(--mia-footer-bg);
      color: #E2E8F0;
      border-top: 4px solid var(--mia-accent);
      text-align: center;
      padding: 20px 16px;
      margin-top: 40px;
      font-size: 0.86rem;
    }

    @media (max-width: 600px) {
      .article-card {
        padding: 18px;
      }
    }
  </style>
  <?= view('partials/custom_typography') ?>
</head>

<body>
  <nav class="top-nav">
    <div class="nav-inner">
      <a href="<?= base_url('/') ?>" class="brand">
        <img src="<?= esc($logoUrl, 'attr') ?>" alt="Logo">
        <span><?= esc($namaSekolah) ?></span>
      </a>
      <div class="nav-actions">
        <a href="<?= base_url('/') ?>" class="nav-link-home">&larr; Beranda</a>
        <button type="button" id="publicThemeToggle" class="theme-toggle-btn" title="Mode Terang / Gelap">&#9790;</button>
        <a href="<?= base_url('auth') ?>" class="btn-cta">Login</a>
      </div>
    </div>
  </nav>

  <main>
    <article class="article-card">
      <a href="<?= base_url('/#berita') ?>" class="back-link">&larr; Kembali ke Daftar Berita</a><br>
      <span class="article-badge">Berita Sekolah</span>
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
    <p>&copy; <?= date('Y') ?> <strong><?= esc($namaSekolah) ?></strong>. All rights reserved.</p>
  </footer>

  <script>
    (function() {
      var toggleBtn = document.getElementById('publicThemeToggle');
      if (!toggleBtn) return;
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
    })();
  </script>
</body>

</html>
