<?php
/**
 * Admin login page.
 *
 * Uses the same auth stack as the main site (bootstrap → auth → csrf).
 * Admins are ordinary users with role='admin' in the users table.
 * If already logged in as admin, redirect straight to dashboard.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

// Language switch on this page (set_lang.php only returns to top-level pages).
if (isset($_GET['l']) && in_array($_GET['l'], ['bn', 'en'], true)) {
    $_SESSION['lang'] = $_GET['l'];
    redirect('login.php');
}

// Already authenticated admin → go to dashboard.
if (is_logged_in() && is_admin()) {
    redirect('../admin/dashboard.php');
}

// Logged in but not admin → 403.
if (is_logged_in() && !is_admin()) {
    http_response_code(403);
    exit('403 — Admins only.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (!rate_limit('admin_login', 5, 900)) {
        $error = t('adm_login_too_many');
    } else {
        $identifier = trim($_POST['identifier'] ?? '');
        $password   = (string)($_POST['password'] ?? '');

        $user = row(
            "SELECT * FROM users WHERE (email = ? OR phone = ?) AND role = 'admin' LIMIT 1",
            [$identifier, $identifier]
        );

        if ($user && (int)$user['is_blocked'] === 0 && password_verify($password, $user['password_hash'])) {
            login_user((int)$user['id']);
            redirect('../admin/dashboard.php');
        }

        $error = t('adm_login_invalid');
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    $metaTitle   = t('adm_login_title');
    $metaNoindex = true;
    $pageCss = 'admin_login'; $assetBase = '../'; $siteCss = false;
    include __DIR__ . '/../includes/page_head.php';
    ?>
</head>
<body>
<main class="auth-shell">
    <section class="auth-brand" aria-hidden="true">
        <a href="../home.php" class="auth-logo"><span class="auth-mark"><i class="fas fa-droplet"></i></span><?= te('brand') ?></a>
        <div class="auth-brand-body">
            <span class="auth-pill"><i class="fas fa-shield-halved me-1"></i><?= te('adm_login_badge') ?></span>
            <h2><?= te('adm_login_hero') ?></h2>
            <p><?= te('adm_login_hero_sub') ?></p>
            <ul class="auth-points">
                <li><i class="fas fa-user-check"></i><?= te('adm_login_point_1') ?></li>
                <li><i class="fas fa-hand-holding-medical"></i><?= te('adm_login_point_2') ?></li>
                <li><i class="fas fa-envelope-open-text"></i><?= te('adm_login_point_3') ?></li>
            </ul>
        </div>
        <div class="auth-brand-foot"><i class="fas fa-lock me-1"></i><?= te('adm_login_secure') ?></div>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <div class="auth-top">
                <a href="../home.php" class="auth-logo auth-logo-sm"><span class="auth-mark"><i class="fas fa-droplet"></i></span><?= te('brand') ?></a>
                <div class="lang-toggle">
                    <a href="login.php?l=bn" class="<?= current_lang() === 'bn' ? 'on' : '' ?>">বাং</a>
                    <a href="login.php?l=en" class="<?= current_lang() === 'en' ? 'on' : '' ?>">EN</a>
                </div>
            </div>

            <h1 class="auth-title"><?= te('adm_login_title') ?></h1>
            <p class="auth-sub"><?= te('adm_login_sub') ?></p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2" role="alert"><i class="fas fa-circle-exclamation"></i><span><?= e($error) ?></span></div>
            <?php endif; ?>

            <form method="POST" action="login.php" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="identifier" class="form-label"><?= te('adm_login_id') ?></label>
                    <div class="input-icon">
                        <i class="fas fa-envelope"></i>
                        <input type="text" class="form-control form-control-lg" id="identifier" name="identifier"
                               value="<?= e($_POST['identifier'] ?? '') ?>" autocomplete="username" autofocus required>
                    </div>
                </div>
                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-baseline">
                        <label for="password" class="form-label"><?= te('adm_login_password') ?></label>
                        <a href="../forgot_password.php" class="auth-link small"><?= te('adm_login_forgot') ?></a>
                    </div>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control form-control-lg" id="password" name="password" autocomplete="current-password" autocapitalize="off" autocorrect="off" spellcheck="false" required>
                        <button type="button" class="pass-toggle" id="passToggle" aria-label="<?= te('adm_login_show') ?>"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
                <button type="submit" class="btn btn-danger btn-lg w-100 mt-4">
                    <i class="fas fa-right-to-bracket me-2"></i><?= te('adm_login_submit') ?>
                </button>
            </form>

            <div class="auth-foot">
                <a href="../home.php" class="auth-link"><i class="fas fa-arrow-left me-1"></i><?= te('adm_login_back') ?></a>
            </div>
        </div>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script nonce="<?= e(csp_nonce()) ?>">
document.getElementById('passToggle').addEventListener('click', function () {
    var f = document.getElementById('password');
    var show = f.type === 'password';
    f.type = show ? 'text' : 'password';
    this.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
});
</script>
</body>
</html>
