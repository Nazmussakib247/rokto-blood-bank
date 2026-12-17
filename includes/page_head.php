<?php
/**
 * Shared <head> contents for every page: charset, viewport, the SEO tags
 * from includes/meta.php (only when the page sets $metaTitle), Bootstrap,
 * Font Awesome, the site stylesheet and an optional page stylesheet.
 *
 *   $pageCss   = 'search';   // also load assets/css/pages/search.css
 *   $assetBase = '../';      // for pages one folder down, like admin/
 *   $siteCss   = false;      // skip app.css (the admin panel has its own look)
 */
$assetBase = $assetBase ?? '';
$assetUrl  = static function (string $rel) use ($assetBase): string {
    $file = __DIR__ . '/../' . $rel;
    return $assetBase . $rel . (is_file($file) ? '?v=' . filemtime($file) : '');
};
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (isset($metaTitle)) { include __DIR__ . '/meta.php'; } ?>
<link rel="icon" type="image/png" sizes="192x192" href="<?= e($assetUrl('assets/image/rokto_icon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e($assetUrl('assets/image/rokto_icon.png')) ?>">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@fontsource/hind-siliguri@5/400.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@fontsource/hind-siliguri@5/500.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@fontsource/hind-siliguri@5/600.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@fontsource/hind-siliguri@5/700.css" rel="stylesheet">
<?php if ($siteCss ?? true): ?>
<link href="<?= e($assetUrl('assets/css/app.css')) ?>" rel="stylesheet">
<?php endif; ?>
<?php if (!empty($pageCss) && preg_match('/^[a-z_]+$/', $pageCss)): ?>
<link href="<?= e($assetUrl('assets/css/pages/' . $pageCss . '.css')) ?>" rel="stylesheet">
<?php endif; ?>
