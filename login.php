<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_guest();
$active = '';

$next = $_GET['next'] ?? ($_POST['next'] ?? 'dashboard.php');
$next = is_safe_next((string)$next) ? (string)$next : 'dashboard.php';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (!rate_limit('login', 5, 900)) {
        flash('error', t('login_ratelimited'));
        redirect('login.php');
    }

    $identifier = trim($_POST['identifier'] ?? '');
    $password   = (string)($_POST['password'] ?? '');

    $user = row(
        'SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1',
        [$identifier, $identifier]
    );

    if ($user && (int)$user['is_blocked'] === 0 && password_verify($password, $user['password_hash'])) {
        login_user((int)$user['id']);
        redirect($next);
    }
    flash('error', t('login_failed'));
    redirect('login.php?next=' . rawurlencode($next));
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    $metaTitle       = t('login_title');
    $metaNoindex     = true;
    include __DIR__ . '/includes/page_head.php';
    ?>
</head>
<body>
    <?php include 'head.php'; ?>
    <section class="auth-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="auth-card">
                        <h3 class="mb-1"><i class="fas fa-right-to-bracket text-danger me-2"></i><?= te('login_title') ?></h3>
                        <p class="text-secondary mb-4"><?= te('login_sub') ?></p>

                        <form method="POST" action="login.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="next" value="<?= e($next) ?>">
                            <div class="mb-3">
                                <label class="form-label" for="identifier"><?= te('login_identifier') ?></label>
                                <input type="text" class="form-control" id="identifier" name="identifier" value="<?= e($identifier) ?>" required autofocus>
                            </div>
                            <div class="mb-2">
                                <label class="form-label" for="password"><?= te('login_password') ?></label>
                                <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password" autocapitalize="off" autocorrect="off" spellcheck="false">
                            </div>
                            <div class="mb-3 text-end">
                                <a href="forgot_password.php" class="small text-decoration-none"><?= te('login_forgot') ?></a>
                            </div>
                            <button type="submit" class="btn btn-danger btn-lg w-100"><?= te('login_submit') ?></button>
                        </form>

                        <hr class="my-4">
                        <p class="text-center mb-0 text-secondary">
                            <?= te('login_no_account') ?> <a href="register.php" class="text-decoration-none"><?= te('login_register_link') ?></a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
