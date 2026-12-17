<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/otp.php';
require_guest();
$active = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (!rate_limit('otp', 3, 600)) {
        flash('error', t('verify_ratelimited'));
        redirect('forgot_password.php');
    }
    $email = trim($_POST['email'] ?? '');
    if (validate_email($email)) {
        $user = row('SELECT id, email FROM users WHERE email = ? LIMIT 1', [$email]);
        if ($user) {
            otp_issue((int)$user['id'], $user['email'], 'reset');
        }
        // Carry the email forward without exposing whether it exists.
        $_SESSION['reset_email'] = $email;
    }
    // Always the same message — no account enumeration.
    flash('info', t('forgot_sent'));
    redirect('reset_password.php');
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php include __DIR__ . '/includes/page_head.php'; ?>
    <title><?= te('forgot_title') ?> - <?= te('brand') ?></title>
</head>
<body>
    <?php include 'head.php'; ?>
    <section class="auth-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="auth-card">
                        <h3 class="mb-1"><i class="fas fa-key text-danger me-2"></i><?= te('forgot_title') ?></h3>
                        <p class="text-secondary mb-4"><?= te('forgot_sub') ?></p>
                        <form method="POST" action="forgot_password.php">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="email"><?= te('forgot_email') ?></label>
                                <input type="email" class="form-control" id="email" name="email" required autofocus>
                            </div>
                            <button type="submit" class="btn btn-danger btn-lg w-100"><?= te('forgot_submit') ?></button>
                        </form>
                        <hr class="my-4">
                        <p class="text-center mb-0"><a href="login.php" class="text-decoration-none"><i class="fas fa-arrow-left me-1"></i><?= te('nav_login') ?></a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
