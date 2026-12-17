<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/eligibility.php';
require_once __DIR__ . '/includes/blood.php';
require_once __DIR__ . '/includes/search.php';
$active = 'need';

$id = (int)($_GET['id'] ?? 0);
$loggedIn = is_logged_in();

$row = $id > 0 ? row('SELECT * FROM users WHERE id = ? AND role = \'donor\' LIMIT 1', [$id]) : null;

$available = false;
if ($row) {
    $elig = compute_eligibility($row['last_donation_date'], $row['gender']);
    $available = !empty($row['email_verified_at'])
        && (int)$row['is_available'] === 1
        && (int)$row['is_blocked'] === 0
        && $elig['eligible'];
}

if (!$available) {
    http_response_code(404);
}
$view = $available ? donor_public_view($row, $loggedIn, is_verified()) : null;
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    $pageCss     = 'donor';
    $metaTitle   = $available ? t('donor_profile_title') : t('donor_na_title');
    $metaNoindex = true;
    if ($available) {
        $metaDescription = t('meta_desc_donor', ['bg' => (string)$row['blood_group'], 'district' => (string)$row['district']]);
    }
    include __DIR__ . '/includes/page_head.php';
    ?>
</head>
<body>
    <?php include 'head.php'; ?>
    <section class="profile-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7">
                    <?php if (!$available): ?>
                        <div class="profile-card text-center">
                            <div class="mb-3"><i class="fas fa-user-slash fa-3x text-secondary"></i></div>
                            <h3><?= te('donor_na_title') ?></h3>
                            <p class="text-secondary"><?= te('donor_na_text') ?></p>
                            <a href="search.php" class="btn btn-danger"><i class="fas fa-arrow-left me-1"></i><?= te('back_to_search') ?></a>
                        </div>
                    <?php else: ?>
                        <div class="profile-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="mb-0"><?= e($view['name']) ?></h2>
                                <span class="bg-pill"><?= e($view['blood_group']) ?></span>
                            </div>
                            <p class="text-secondary"><i class="fas fa-location-dot me-1"></i>
                                <?= e($view['area'] ? ($view['area'] . ', ' . $view['district']) : $view['district']) ?>
                            </p>
                            <p class="text-muted"><i class="fas fa-clock me-1"></i><?= e($view['last_donated']) ?></p>
                            <hr>
                            <div class="d-flex flex-wrap gap-2">
                                <?php if (array_key_exists('phone', $view)): ?>
                                    <a href="tel:<?= e($view['phone']) ?>" class="btn btn-danger"><i class="fas fa-phone me-1"></i><?= e($view['phone']) ?></a>
                                <?php elseif (!empty($view['phone_login_required'])): ?>
                                    <a href="login.php" class="btn btn-outline-danger"><?= te('card_login_to_view') ?></a>
                                <?php elseif (!empty($view['phone_verify_required'])): ?>
                                    <a href="verify_email.php" class="btn btn-outline-danger"><?= te('card_verify_to_view') ?></a>
                                <?php endif; ?>
                                <?php if (!empty($view['can_message'])): ?>
                                    <a href="messages.php?to=<?= (int)$view['id'] ?>" class="btn btn-danger"><i class="fas fa-comment me-1"></i><?= te('btn_message_donor') ?></a>
                                <?php endif; ?>
                                <a href="search.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i><?= te('back_to_search') ?></a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
