<?php
/**
 * Komponen Widget Cloudflare Turnstile reusable untuk formulir publik.
 *
 * Parameter opsional:
 * - $sett_apps (object|null): data app_setting untuk menentukan tema default UI
 * - $turnstileTheme (string|null): paksa tema awal ('light'|'dark'|'auto')
 */

$siteKey = \App\Libraries\Turnstile::getSiteKey();
$temaApp = $sett_apps->tema_aplikasi ?? 'persis';

if (isset($turnstileTheme) && in_array($turnstileTheme, ['light', 'dark', 'auto'], true)) {
    $defaultTheme = $turnstileTheme;
} elseif ($temaApp === 'transparent') {
    $defaultTheme = 'dark';
} else {
    $defaultTheme = 'light';
}

$syncMiaTheme = ($temaApp === 'persis' || $temaApp === 'default' || $temaApp === '');
$shouldLoadAssets = empty($GLOBALS['__turnstile_assets_loaded']);
if ($shouldLoadAssets) {
    $GLOBALS['__turnstile_assets_loaded'] = true;
}
?>
<?php if ($shouldLoadAssets && $syncMiaTheme) : ?>
<script>
    (function () {
        try {
            var savedTheme = localStorage.getItem('mia_theme');
            if (savedTheme === 'dark' || savedTheme === 'light') {
                document.documentElement.setAttribute('data-theme', savedTheme);
            }
        } catch (e) {}
    })();
</script>
<?php endif; ?>

<div class="mb-20px turnstile-field"
     data-turnstile-wrapper="1"
     data-sitekey="<?= esc($siteKey, 'attr') ?>"
     data-default-theme="<?= esc($defaultTheme, 'attr') ?>">
    <div class="alert alert-danger py-2 px-3 fs-12px mb-2 turnstile-inline-error" role="alert" style="display: none;"></div>
    <div class="cf-turnstile-mount" style="min-height: 65px;"></div>
    <input type="hidden" name="turnstileToken" value="" />
    <div class="turnstile-status small mt-1 text-gray-400" style="font-size: 11px;"></div>
</div>

<?php if ($shouldLoadAssets) : ?>
<script src="<?= base_url('assets/js/turnstile-handler.js') ?>" defer></script>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onTurnstileApiLoad" async defer></script>
<?php endif; ?>
