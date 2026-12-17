<?php
/**
 * Reusable SEO / Open Graph / Twitter Card meta tags.
 *
 * Usage — set any of these before including, all optional:
 *   $metaTitle, $metaDescription, $metaImage, $metaType, $metaNoindex
 *
 *   <?php
 *   $metaTitle = 'Search Donors';
 *   $metaDescription = 'Find verified blood donors near you.';
 *   include __DIR__ . '/includes/meta.php';
 *   ?>
 */
if (!function_exists('t')) {
    require_once __DIR__ . '/bootstrap.php';
}

$siteName = setting('site_name', 'রক্ত');

// Absolute base URL, falling back to the current host.
$metaBase  = rtrim(BASE_URL, '/');
$metaHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
    || (string)($_SERVER['SERVER_PORT'] ?? '') === '443'
    || str_contains((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), 'https');
if ($metaBase === '') {
    $metaBase = ($metaHttps ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
} elseif ($metaHttps && str_starts_with($metaBase, 'http://')) {
    // Page was opened over https: share https links so previews load everywhere.
    $metaBase = 'https://' . substr($metaBase, 7);
}
$metaUrl = $metaBase . ($_SERVER['REQUEST_URI'] ?? '/');
$metaUrl = strtok($metaUrl, '?');   // canonical: drop the query string

$metaTitle       = $metaTitle       ?? $siteName;
$metaDescription = $metaDescription ?? t('meta_desc_home');
$metaImage       = $metaImage       ?? ($metaBase . '/assets/image/rokto_share.png');
$metaType        = $metaType        ?? 'website';
$metaNoindex     = $metaNoindex     ?? false;
$metaLocale      = current_lang() === 'bn' ? 'bn_BD' : 'en_US';

$fullTitle = ($metaTitle === $siteName) ? $siteName : ($metaTitle . ' — ' . $siteName);
?>
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($metaDescription) ?>">
<link rel="canonical" href="<?= e($metaUrl) ?>">

<?php if ($metaNoindex): ?>
<meta name="robots" content="noindex, nofollow">
<?php else: ?>
<meta name="robots" content="index, follow, max-image-preview:large">
<?php endif; ?>

<!-- Open Graph (Facebook, WhatsApp, LinkedIn) -->
<meta property="og:type"        content="<?= e($metaType) ?>">
<meta property="og:site_name"   content="<?= e($siteName) ?>">
<meta property="og:title"       content="<?= e($metaTitle) ?>">
<meta property="og:description" content="<?= e($metaDescription) ?>">
<meta property="og:url"         content="<?= e($metaUrl) ?>">
<meta property="og:image"       content="<?= e($metaImage) ?>">
<meta property="og:image:secure_url" content="<?= e($metaImage) ?>">
<meta property="og:image:type"  content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt"   content="<?= e($siteName . ' — ' . t('home_title')) ?>">
<meta property="og:locale"      content="<?= e($metaLocale) ?>">
<meta property="og:locale:alternate" content="<?= current_lang() === 'bn' ? 'en_US' : 'bn_BD' ?>">

<!-- Twitter Card -->
<meta name="twitter:card"        content="summary_large_image">
<meta name="twitter:title"       content="<?= e($metaTitle) ?>">
<meta name="twitter:description" content="<?= e($metaDescription) ?>">
<meta name="twitter:image"       content="<?= e($metaImage) ?>">
<meta name="twitter:image:alt"   content="<?= e($siteName . ' — ' . t('home_title')) ?>">

<!-- Misc -->
<meta name="theme-color" content="#c8102e">
<meta name="author" content="Nazmus Sakib">
<link rel="alternate" hreflang="bn" href="<?= e($metaUrl) ?>?lang=bn">
<link rel="alternate" hreflang="en" href="<?= e($metaUrl) ?>?lang=en">

<?php if (!$metaNoindex && basename($_SERVER['PHP_SELF'] ?? '') === 'home.php'): ?>
<!-- Structured data: helps search engines understand what this site is -->
<script type="application/ld+json" nonce="<?= e(csp_nonce()) ?>">
<?= json_encode([
    '@context'    => 'https://schema.org',
    '@type'       => 'NGO',
    'name'        => $siteName,
    'url'         => $metaBase . '/home.php',
    'logo'        => $metaImage,
    'description' => $metaDescription,
    'areaServed'  => ['@type' => 'Country', 'name' => 'Bangladesh'],
    'contactPoint' => array_filter([
        '@type'       => 'ContactPoint',
        'contactType' => 'blood donation enquiries',
        'telephone'   => setting('contact_phone', '') ?: null,
        'email'       => setting('contact_email', '') ?: null,
        'areaServed'  => 'BD',
    ]),
    'potentialAction' => [
        '@type'  => 'SearchAction',
        'target' => $metaBase . '/search.php?blood_group={blood_group}',
        'query-input' => 'required name=blood_group',
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>
</script>
<?php endif; ?>
