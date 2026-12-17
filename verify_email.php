<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/otp.php';
require_login();

$user = auth_user();
if (!empty($user['email_verified_at'])) {
    redirect('dashboard.php');
}
$active = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {
        if (!rate_limit('otp', 3, 600)) {
            flash('error', t('verify_ratelimited'));
        } else {
            otp_issue((int)$user['id'], $user['email'], 'verify');
            flash('info', t('verify_resent'));
        }
        redirect('verify_email.php');
    }

    // Verify submitted code
    $code = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
    [$ok, $key] = otp_verify((int)$user['id'], 'verify', $code);
    if ($ok) {
        q('UPDATE users SET email_verified_at = UTC_TIMESTAMP() WHERE id = ?', [(int)$user['id']]);
        flash('success', t('verify_success'));
        redirect('dashboard.php');
    }
    flash('error', t($key));
    redirect('verify_email.php');
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php include __DIR__ . '/includes/page_head.php'; ?>
    <title><?= te('verify_title') ?> - <?= te('brand') ?></title>
</head>
<body>
    <?php include 'head.php'; ?>
    <section class="auth-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="auth-card text-center">
                        <div class="mb-3"><i class="fas fa-envelope-open-text fa-3x text-danger"></i></div>
                        <h3><?= te('verify_title') ?></h3>
                        <p class="text-secondary"><?= te('verify_sub', ['email' => $user['email']]) ?></p>

                        <form method="POST" action="verify_email.php" class="mt-4">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="verify">
                            <input type="text" class="form-control code-input mb-3" name="code" inputmode="numeric"
                                   pattern="[0-9]{6}" maxlength="6" placeholder="------" required autofocus>
                            <button type="submit" class="btn btn-danger btn-lg w-100"><?= te('verify_submit') ?></button>
                        </form>

                        <form method="POST" action="verify_email.php" class="mt-3">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="resend">
                            <button type="submit" class="btn btn-link text-decoration-none"><?= te('verify_resend') ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
