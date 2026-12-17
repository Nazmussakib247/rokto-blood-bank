<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/otp.php';
require_guest();
$active = '';

// After a successful reset, show a clear success screen once.
$done = $_SESSION['reset_done'] ?? null;
if ($done !== null) {
    unset($_SESSION['reset_done']);
}

$email = $_SESSION['reset_email'] ?? '';
if ($done === null && $email === '') {
    redirect('forgot_password.php');
}

$formError = $_SESSION['reset_error'] ?? '';
unset($_SESSION['reset_error']);

if ($done === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $code = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
    $pw   = (string)($_POST['password'] ?? '');
    $pw2  = (string)($_POST['password_confirm'] ?? '');

    if (strlen($pw) < 8) {
        $_SESSION['reset_error'] = t('err_password_short');
        redirect('reset_password.php');
    }
    if (!hash_equals($pw, $pw2)) {
        $_SESSION['reset_error'] = t('reset_mismatch');
        redirect('reset_password.php');
    }

    $user = row('SELECT id, role FROM users WHERE email = ? LIMIT 1', [$email]);
    if (!$user) {
        // Should not normally happen; avoid enumeration.
        $_SESSION['reset_error'] = t('otp_none');
        redirect('reset_password.php');
    }

    [$ok, $key] = otp_verify((int)$user['id'], 'reset', $code);
    if ($ok) {
        q('UPDATE users SET password_hash = ? WHERE id = ?',
            [password_hash($pw, PASSWORD_BCRYPT), (int)$user['id']]);
        unset($_SESSION['reset_email']);
        if ($user['role'] === 'admin') {
            // The admin just chose their own password, so the install-time
            // "temporary password" lock is no longer needed.
            q("INSERT INTO settings (`key`, `value`) VALUES ('admin_must_change_password', '0')
               ON DUPLICATE KEY UPDATE `value` = '0'");
        }
        $_SESSION['reset_done'] = ($user['role'] === 'admin') ? 'admin' : 'user';
        redirect('reset_password.php');
    }
    $_SESSION['reset_error'] = t($key) . ($key === 'otp_wrong' ? ' ' . t('reset_newest_hint') : '');
    redirect('reset_password.php');
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php include __DIR__ . '/includes/page_head.php'; ?>
    <title><?= te('reset_title') ?> - <?= te('brand') ?></title>
</head>
<body>
    <?php include 'head.php'; ?>
    <section class="auth-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="auth-card">
                    <?php if ($done !== null): ?>
                        <div class="text-center py-2">
                            <div class="mb-3"><i class="fas fa-circle-check text-success" style="font-size:3.5rem"></i></div>
                            <h3 class="mb-2"><?= te('reset_done_title') ?></h3>
                            <p class="text-secondary mb-4"><?= te('reset_done_text') ?></p>
                            <?php if ($done === 'admin'): ?>
                                <a href="admin/login.php" class="btn btn-danger btn-lg w-100 mb-2"><i class="fas fa-user-shield me-2"></i><?= te('reset_done_admin') ?></a>
                            <?php endif; ?>
                            <a href="login.php" class="btn <?= $done === 'admin' ? 'btn-outline-secondary' : 'btn-danger btn-lg' ?> w-100"><?= te('reset_done_login') ?></a>
                        </div>
                    <?php else: ?>
                        <h3 class="mb-1"><i class="fas fa-lock text-danger me-2"></i><?= te('reset_title') ?></h3>
                        <p class="text-secondary mb-3"><?= te('reset_sub') ?></p>
                        <?php if ($formError !== ''): ?>
                            <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert"><i class="fas fa-circle-exclamation mt-1"></i><div><?= e($formError) ?></div></div>
                        <?php endif; ?>
                        <div class="alert alert-light border small py-2 mb-3"><i class="fas fa-envelope me-1 text-danger"></i><?= te('reset_newest_hint') ?></div>
                        <form method="POST" action="reset_password.php">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="code"><?= te('reset_code') ?></label>
                                <input type="text" class="form-control" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password"><?= te('reset_new_password') ?></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" minlength="8" required autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false">
                                    <button type="button" class="btn btn-outline-secondary pw-toggle" data-target="password" aria-label="<?= te('reset_show') ?>"><i class="fas fa-eye"></i></button>
                                </div>
                                <div class="form-text"><?= te('reg_password_hint') ?></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password_confirm"><?= te('reset_confirm_password') ?></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="8" required autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false">
                                    <button type="button" class="btn btn-outline-secondary pw-toggle" data-target="password_confirm" aria-label="<?= te('reset_show') ?>"><i class="fas fa-eye"></i></button>
                                </div>
                                <div class="form-text text-danger d-none" id="pwMismatch"><?= te('reset_mismatch') ?></div>
                            </div>
                            <button type="submit" class="btn btn-danger btn-lg w-100"><?= te('reset_submit') ?></button>
                        </form>
                        <hr class="my-4">
                        <p class="text-center mb-0"><a href="forgot_password.php" class="text-decoration-none small"><?= te('verify_resend') ?></a></p>
                    <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script nonce="<?= e(csp_nonce()) ?>">
    document.querySelectorAll('.pw-toggle').forEach(function (b) {
        b.addEventListener('click', function () {
            var f = document.getElementById(b.dataset.target);
            var show = f.type === 'password';
            f.type = show ? 'text' : 'password';
            b.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
        });
    });
    (function () {
        var a = document.getElementById('password'), c = document.getElementById('password_confirm'), m = document.getElementById('pwMismatch');
        if (!a || !c) return;
        function check() { var bad = c.value !== '' && a.value !== c.value; m.classList.toggle('d-none', !bad); c.setCustomValidity(bad ? m.textContent : ''); }
        a.addEventListener('input', check); c.addEventListener('input', check);
    })();
    </script>
</body>
</html>
