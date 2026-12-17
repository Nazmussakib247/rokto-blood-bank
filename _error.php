<?php
/**
 * Shared error page renderer.
 *
 * Included by 404.php / 403.php / 500.php, which set $errCode first.
 * Deliberately defensive: if the database or config is broken (the usual cause
 * of a 500) it must still render, so every dynamic call is guarded.
 */

$errCode = $errCode ?? 500;
$errCode = in_array($errCode, [403, 404, 500], true) ? $errCode : 500;

// Try the full app stack; fall back to plain English if it is unavailable.
$i18nReady = false;
if (!function_exists('te')) {
    try {
        require_once __DIR__ . '/includes/bootstrap.php';
        $i18nReady = function_exists('te');
    } catch (Throwable $e) {
        $i18nReady = false;
    }
} else {
    $i18nReady = true;
}

// Links work at the web root or in a subfolder (BASE_URL may be unset if config failed).
$errBase = htmlspecialchars(defined('BASE_URL') ? BASE_URL : '', ENT_QUOTES, 'UTF-8');

$fallback = [
    403 => ['Access denied',       'You do not have access to this page',        'If you believe this is a mistake, please contact us.'],
    404 => ['Page not found',      'We could not find that page',                'The page you are looking for may have been moved, renamed, or never existed.'],
    500 => ['Something went wrong','Something went wrong on our side',           'We have logged the problem and will look into it. Please try again in a moment.'],
];

if ($i18nReady) {
    $title   = te("err{$errCode}_title");
    $heading = te("err{$errCode}_heading");
    $text    = te("err{$errCode}_text");
    $btnHome = te('err_back_home');
    $btnFind = te('err_search_donors');
    $brand   = te('brand');
    $lang    = function_exists('current_lang') ? current_lang() : 'en';
} else {
    [$title, $heading, $text] = $fallback[$errCode];
    $title   = htmlspecialchars($title);
    $heading = htmlspecialchars($heading);
    $text    = htmlspecialchars($text);
    $btnHome = 'Back to home';
    $btnFind = 'Search donors';
    $brand   = 'রক্ত';
    $lang    = 'en';
}

$icon = [403 => 'fa-lock', 404 => 'fa-map-signs', 500 => 'fa-triangle-exclamation'][$errCode];

if (!headers_sent()) {
    http_response_code($errCode);
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php /* Kept standalone (no page_head.php) so it still renders when the app is broken. */ ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?= $errBase ?>/assets/css/pages/error.css" rel="stylesheet">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $title ?> — <?= $brand ?></title>
</head>
<body>
    <div class="err-card">
        <div class="err-icon"><i class="fas <?= $icon ?>"></i></div>
        <div class="err-code"><?= (int)$errCode ?></div>
        <h1 class="h4 fw-bold mt-3 mb-2"><?= $heading ?></h1>
        <p class="text-secondary mb-4"><?= $text ?></p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            <a href="<?= $errBase ?>/home.php" class="btn btn-danger"><i class="fas fa-house me-1"></i><?= $btnHome ?></a>
            <a href="<?= $errBase ?>/search.php" class="btn btn-outline-danger"><i class="fas fa-magnifying-glass me-1"></i><?= $btnFind ?></a>
        </div>
        <hr class="my-4">
        <p class="small text-secondary mb-0">
            <i class="fas fa-tint text-danger me-1"></i><?= $brand ?>
        </p>
    </div>
</body>
</html>
