<?php
/**
 * Dynamic XML sitemap. Served at /sitemap.xml via .htaccess rewrite.
 *
 * Lists public, indexable pages only. Donor profiles are deliberately excluded:
 * they contain personal data and must not be indexed by search engines.
 */
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');

$base = rtrim(BASE_URL, '/');
if ($base === '') {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $base   = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

/** @var array<string, array{0:string,1:string}> path => [changefreq, priority] */
$pages = [
    'home.php'            => ['daily',   '1.0'],
    'search.php'          => ['daily',   '0.9'],
    'requests.php'        => ['hourly',  '0.9'],
    'why_donate_blood.php'=> ['monthly', '0.7'],
    'about_us.php'        => ['monthly', '0.6'],
    'contact_us.php'      => ['monthly', '0.6'],
    'register.php'        => ['monthly', '0.7'],
    'login.php'           => ['yearly',  '0.3'],
    'privacy_policy.php'  => ['yearly',  '0.3'],
    'terms.php'           => ['yearly',  '0.3'],
];

// Most recent public activity gives the board a meaningful lastmod.
try {
    $latest = row("SELECT MAX(created_at) AS m FROM blood_requests WHERE status='open'");
    $boardMod = !empty($latest['m']) ? substr((string)$latest['m'], 0, 10) : gmdate('Y-m-d');
} catch (Throwable $e) {
    $boardMod = gmdate('Y-m-d');
}
$today = gmdate('Y-m-d');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">
<?php foreach ($pages as $path => [$freq, $prio]):
    $loc     = $base . '/' . $path;
    $lastmod = ($path === 'requests.php' || $path === 'home.php') ? $boardMod : $today;
?>
    <url>
        <loc><?= htmlspecialchars($loc, ENT_XML1) ?></loc>
        <lastmod><?= $lastmod ?></lastmod>
        <changefreq><?= $freq ?></changefreq>
        <priority><?= $prio ?></priority>
        <xhtml:link rel="alternate" hreflang="bn" href="<?= htmlspecialchars($loc . '?lang=bn', ENT_XML1) ?>"/>
        <xhtml:link rel="alternate" hreflang="en" href="<?= htmlspecialchars($loc . '?lang=en', ENT_XML1) ?>"/>
    </url>
<?php endforeach; ?>
</urlset>
