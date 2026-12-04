<?php
/**
 * Partial Open Graph, Twitter/X Card & SEO Meta Tags.
 * Menggunakan htmlspecialchars() agar URL https:// tetap utuh bagi crawler WhatsApp/Facebook/LinkedIn/X.
 */
$h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

$title       = trim((string) ($ogTitle ?? ''));
$rawDesc     = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($ogDescription ?? ''))));
$description = function_exists('mb_strimwidth')
    ? mb_strimwidth($rawDesc, 0, 160, '...')
    : (strlen($rawDesc) > 160 ? substr($rawDesc, 0, 157) . '...' : $rawDesc);

$url      = trim((string) ($ogUrl ?? current_url()));
$type     = trim((string) ($ogType ?? 'website')) ?: 'website';
$siteName = trim((string) ($ogSiteName ?? $title));
$imageUrl = trim((string) ($ogImageUrl ?? ''));
$imageAlt = trim((string) ($ogImageAlt ?? $title));
$theme    = trim((string) ($themeColor ?? ''));
$pubTime  = trim((string) ($publishedTime ?? ''));

$imgWidth  = null;
$imgHeight = null;
$imgMime   = null;
if (!empty($ogImagePath) && is_file((string) $ogImagePath)) {
    $imgInfo = @getimagesize((string) $ogImagePath);
    if ($imgInfo !== false) {
        $imgWidth  = (int) $imgInfo[0];
        $imgHeight = (int) $imgInfo[1];
        $imgMime   = !empty($imgInfo['mime']) ? (string) $imgInfo['mime'] : null;
    }
}
?>
<?php if ($description !== '') : ?>
  <meta name="description" content="<?= $h($description) ?>">
<?php endif; ?>
  <meta name="robots" content="index, follow">
<?php if (preg_match('/^#[0-9a-fA-F]{6}$/', $theme)) : ?>
  <meta name="theme-color" content="<?= $h($theme) ?>">
<?php endif; ?>
  <link rel="canonical" href="<?= $h($url) ?>">

  <!-- Open Graph / Facebook / WhatsApp / LinkedIn -->
  <meta property="og:locale" content="id_ID">
  <meta property="og:type" content="<?= $h($type) ?>">
<?php if ($siteName !== '') : ?>
  <meta property="og:site_name" content="<?= $h($siteName) ?>">
<?php endif; ?>
  <meta property="og:title" content="<?= $h($title) ?>">
<?php if ($description !== '') : ?>
  <meta property="og:description" content="<?= $h($description) ?>">
<?php endif; ?>
  <meta property="og:url" content="<?= $h($url) ?>">
<?php if ($imageUrl !== '') : ?>
  <meta property="og:image" content="<?= $h($imageUrl) ?>">
<?php if (stripos($imageUrl, 'https://') === 0) : ?>
  <meta property="og:image:secure_url" content="<?= $h($imageUrl) ?>">
<?php endif; ?>
<?php if ($imgMime !== null) : ?>
  <meta property="og:image:type" content="<?= $h($imgMime) ?>">
<?php endif; ?>
<?php if ($imgWidth !== null && $imgHeight !== null) : ?>
  <meta property="og:image:width" content="<?= $imgWidth ?>">
  <meta property="og:image:height" content="<?= $imgHeight ?>">
<?php endif; ?>
  <meta property="og:image:alt" content="<?= $h($imageAlt) ?>">
<?php endif; ?>
<?php if ($type === 'article' && $pubTime !== '') : ?>
  <meta property="article:published_time" content="<?= $h($pubTime) ?>">
<?php endif; ?>

  <!-- X / Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= $h($title) ?>">
<?php if ($description !== '') : ?>
  <meta name="twitter:description" content="<?= $h($description) ?>">
<?php endif; ?>
<?php if ($imageUrl !== '') : ?>
  <meta name="twitter:image" content="<?= $h($imageUrl) ?>">
  <meta name="twitter:image:alt" content="<?= $h($imageAlt) ?>">
<?php endif; ?>
