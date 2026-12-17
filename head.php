<?php
/**
 * Shared site header partial: navbar + language toggle +
 * auth-aware links + notification bell + messages badge + verify banner.
 * Includes a site-wide 30s poll of api/ping.php for logged-in users.
 */
if (!function_exists('t')) {
    require_once __DIR__ . '/includes/bootstrap.php';
}
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notifications.php';
require_once __DIR__ . '/includes/chat.php';

$active   = $active ?? '';
$curLang  = current_lang();
$here     = basename($_SERVER['PHP_SELF'] ?? 'home.php')
          . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
$authUser = auth_user();
$unread   = $authUser ? unread_count((int)$authUser['id']) : 0;
$unreadMsg= $authUser ? unread_messages_count((int)$authUser['id']) : 0;
?>

<header class="main-header">
    <nav class="navbar navbar-expand-xl" aria-label="Main">
        <div class="container">
            <a class="navbar-brand" href="home.php">
                <span class="brand-mark"><i class="fas fa-droplet"></i></span>
                <span class="brand-name"><?= te('brand') ?></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-lg-auto align-items-lg-center">
                    <li class="nav-item"><a class="nav-link <?= $active==='home'?'active':'' ?>" href="home.php"><?= te('nav_home') ?></a></li>
                    <li class="nav-item"><a class="nav-link <?= $active==='need'?'active':'' ?>" href="search.php"><?= te('nav_need') ?></a></li>
                    <li class="nav-item"><a class="nav-link <?= $active==='requests'?'active':'' ?>" href="requests.php"><?= te('nav_requests') ?></a></li>
                    <li class="nav-item"><a class="nav-link <?= $active==='why'?'active':'' ?>" href="why_donate_blood.php"><?= te('nav_why') ?></a></li>
                    <li class="nav-item"><a class="nav-link <?= $active==='about'?'active':'' ?>" href="about_us.php"><?= te('nav_about') ?></a></li>
                    <li class="nav-item"><a class="nav-link <?= $active==='contact'?'active':'' ?>" href="contact_us.php"><?= te('nav_contact') ?></a></li>
                </ul>
                <div class="nav-actions">
                    <div class="lang-toggle" role="group" aria-label="<?= te('lang_switch') ?>">
                        <a class="<?= $curLang==='bn'?'on':'' ?>" href="set_lang.php?l=bn&amp;to=<?= e(rawurlencode($here)) ?>"><?= te('lang_bn') ?></a>
                        <a class="<?= $curLang==='en'?'on':'' ?>" href="set_lang.php?l=en&amp;to=<?= e(rawurlencode($here)) ?>"><?= te('lang_en') ?></a>
                    </div>
                    <?php if ($authUser): ?>
                        <a class="nav-link nav-icon" href="messages.php" aria-label="<?= te('nav_messages') ?>" title="<?= te('nav_messages') ?>">
                            <i class="fas fa-comments"></i>
                            <span id="msgBadge" class="badge rounded-pill icon-badge" style="<?= $unreadMsg>0?'':'display:none' ?>"><?= $unreadMsg>9?'9+':(int)$unreadMsg ?></span>
                        </a>
                        <a class="nav-link nav-icon" href="notifications.php" aria-label="<?= te('notif_bell_label') ?>" title="<?= te('notif_bell_label') ?>">
                            <i class="fas fa-bell"></i>
                            <span id="bellBadge" class="badge rounded-pill icon-badge" style="<?= $unread>0?'':'display:none' ?>"><?= $unread>9?'9+':(int)$unread ?></span>
                        </a>
                        <div class="dropdown">
                            <a class="nav-link user-chip dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="avatar-dot"><?= e(mb_strtoupper(mb_substr((string)($authUser['name'] ?? '?'), 0, 1))) ?></span>
                                <span><?= e(mb_strimwidth((string)($authUser['name'] ?? ''), 0, 16, '…')) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="dashboard.php"><i class="fas fa-gauge-high me-2"></i><?= te('nav_dashboard') ?></a></li>
                                <?php if ($authUser['role'] === 'admin'): ?>
                                <li><a class="dropdown-item" href="admin/dashboard.php"><i class="fas fa-user-shield me-2"></i><?= te('nav_admin') ?></a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><form method="post" action="logout.php" class="m-0"><?= csrf_field() ?><button type="submit" class="dropdown-item"><i class="fas fa-right-from-bracket me-2"></i><?= te('nav_logout') ?></button></form></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a class="btn btn-light btn-sm <?= $active==='login'?'active':'' ?>" href="login.php"><?= te('nav_login') ?></a>
                        <a class="btn btn-danger btn-sm" href="register.php"><i class="fas fa-heart me-1"></i><?= te('nav_donate') ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>

<?php if ($authUser && empty($authUser['email_verified_at'])): ?>
<div class="verify-banner">
    <div class="container">
        <i class="fas fa-triangle-exclamation me-1"></i>
        <?= te('verify_banner') ?> <a href="verify_email.php"><?= te('verify_banner_link') ?></a>
    </div>
</div>
<?php endif; ?>

<?php $__flash = render_flashes(); if ($__flash !== ''): ?>
<div class="container mt-3"><?= $__flash ?></div>
<?php endif; ?>

<?php if ($authUser): ?>
<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    function setBadge(el, n){ if(!el) return; if(n>0){ el.textContent = n>9?'9+':n; el.style.display=''; } else { el.style.display='none'; } }
    async function ping(){
        try {
            const r = await fetch('api/ping.php', {headers:{'X-Requested-With':'fetch'}});
            if (!r.ok) return;
            const d = await r.json();
            setBadge(document.getElementById('msgBadge'), d.unread_messages|0);
            setBadge(document.getElementById('bellBadge'), d.unread_notifications|0);
        } catch(e){}
    }
    setInterval(ping, 30000);
})();
</script>
<?php endif; ?>
