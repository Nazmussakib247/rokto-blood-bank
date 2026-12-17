<?php
/**
 * Shared admin panel header + sidebar.
 *
 * Pages using this must set $pageTitle (string) and $navActive (string key)
 * BEFORE including it, and must have already called require_admin().
 */
if (!function_exists('auth_user')) {
    require_once __DIR__ . '/../includes/bootstrap.php';
    require_once __DIR__ . '/../includes/auth.php';
}
require_once __DIR__ . '/../includes/admin.php';

$admin      = auth_user();
$pageTitle  = $pageTitle  ?? 'Dashboard';
$navActive  = $navActive  ?? 'dashboard';

// Live badge counts for the sidebar
$navOpenContacts = (int)(row("SELECT COUNT(*) AS c FROM contact_queries WHERE status='open'")['c'] ?? 0);
$navOpenReports  = (int)(row("SELECT COUNT(*) AS c FROM reports WHERE status='open'")['c'] ?? 0);

$navItems = [
    'dashboard' => ['dashboard.php', 'fa-gauge-high',            'Dashboard',      0],
    'donors'    => ['donors.php',    'fa-users',                 'Donors',         0],
    'requests'  => ['requests.php',  'fa-hand-holding-medical',  'Blood Requests', 0],
    'contacts'  => ['contacts.php',  'fa-envelope',              'Contact Queries', $navOpenContacts],
    'reports'   => ['reports.php',   'fa-flag',                  'Reports',        $navOpenReports],
    'settings'  => ['settings.php',  'fa-gear',                  'Settings',       0],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php $pageCss = 'admin'; $assetBase = '../'; $siteCss = false; include __DIR__ . '/../includes/page_head.php'; ?>
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> — রক্ত Admin</title>
</head>
<body>

<div class="sidebar" id="adminSidebar">
    <div class="brand"><i class="fas fa-tint me-2"></i>রক্ত Admin</div>
    <nav class="nav flex-column mt-3">
        <?php foreach ($navItems as $key => [$href, $icon, $label, $badge]): ?>
            <a class="nav-link <?= $navActive === $key ? 'active' : '' ?>" href="<?= e($href) ?>">
                <i class="fas <?= e($icon) ?>"></i> <?= e($label) ?>
                <?php if ($badge > 0): ?>
                    <span class="badge bg-light text-danger nav-badge"><?= (int)$badge ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
        <hr style="border-color:rgba(255,255,255,.2);margin:.5rem 1rem;">
        <a class="nav-link" href="../home.php" target="_blank"><i class="fas fa-globe"></i> View Site</a>
        <form method="post" action="logout.php" class="m-0"><?= csrf_field() ?><button type="submit" class="nav-link btn btn-link border-0 w-100 text-start"><i class="fas fa-right-from-bracket"></i> Log Out</button></form>
    </nav>
</div>

<div class="main">
    <div class="topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-sm btn-outline-danger sidebar-toggle" type="button" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <div>
                <h5 class="mb-0"><?= e($pageTitle) ?></h5>
                <small class="text-secondary"><?= gmdate('D, d M Y') ?></small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <i class="fas fa-user-shield text-danger"></i>
            <span class="fw-semibold"><?= e($admin['name']) ?></span>
        </div>
    </div>

    <?= render_flashes() ?>
