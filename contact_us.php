<?php
require_once __DIR__ . '/includes/bootstrap.php';
$active = 'contact';

// Live stats & configurable contact info from the settings table.
$statDonors    = (int)(row("SELECT COUNT(*) AS c FROM users WHERE role='donor' AND email_verified_at IS NOT NULL")['c'] ?? 0);
$statFulfilled = (int)(row("SELECT COUNT(*) AS c FROM blood_requests WHERE status='fulfilled'")['c'] ?? 0);
$contactPhone  = setting('contact_phone', '');
$contactEmail  = setting('contact_email', '');

// ---------------------------------------------------------------------------
// Handle contact form submission (CSRF + rate limit + PDO insert)
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(); // 419 on failure

    if (!rate_limit('contact', 5, 3600)) {
        flash('error', t('contact_error_ratelimited'));
        redirect('contact_us.php');
    }

    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || !validate_email($email) || $message === '') {
        flash('error', t('contact_error_required'));
        redirect('contact_us.php');
    }

    insert(
        'INSERT INTO contact_queries (name, email, phone, subject, message)
         VALUES (?, ?, ?, ?, ?)',
        [
            mb_substr($name, 0, 120),
            mb_substr($email, 0, 190),
            mb_substr($phone, 0, 20),
            mb_substr($subject, 0, 200),
            mb_substr($message, 0, 5000),
        ]
    );

    flash('success', t('contact_success'));
    redirect('contact_us.php');
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    $metaTitle       = t('contact_title');
    $metaDescription = t('meta_desc_contact');
    $pageCss = 'contact_us';
    include __DIR__ . '/includes/page_head.php';
    ?>
</head>
<body>
    <?php include 'head.php'; ?>

    <!-- Hero Section -->
    <section class="page-hero">
        <div class="container">
            <h1><i class="fas fa-phone"></i><?= te('contact_title') ?></h1>
            <p><?= te('contact_sub') ?></p>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section page-body pt-0">
        <div class="container">
            <!-- Emergency Banner -->
            <div class="emergency-banner-box">
                <h4><i class="fas fa-exclamation-triangle me-2"></i><?= te('contact_emergency_q') ?></h4>
                <p class="mb-3"><?= te('contact_emergency_text') ?></p>
                <?php $emergPhone = (string)setting('emergency_phone', ''); ?>
                <a href="search.php" class="btn btn-light btn-lg"><i class="fas fa-search me-2"></i><?= te('search_title') ?></a>
                <?php if ($emergPhone !== ''): ?>
                    <a href="tel:<?= e($emergPhone) ?>" class="btn btn-outline-light btn-lg ms-sm-2 mt-2 mt-sm-0"><i class="fas fa-phone me-2"></i><?= e($emergPhone) ?></a>
                <?php endif; ?>
            </div>

            <?php $contactAddr = (string)((current_lang() === 'en' ? setting('contact_address_en', '') : '') ?: setting('contact_address', '')); $hasInfo = ($contactAddr !== '' || $contactPhone !== '' || $contactEmail !== ''); ?>
            <div class="row g-4 justify-content-center">
                <?php if ($hasInfo): ?>
                <!-- Contact Information -->
                <div class="col-lg-6">
                    <div class="contact-card">
                        <h3 class="mb-4"><?= te('contact_info_title') ?></h3>

                        <?php if ($contactAddr !== ''): ?>
                        <div class="contact-info-item">
                            <div class="contact-icon"><i class="fas fa-location-dot"></i></div>
                            <div>
                                <h5><?= te('contact_address_label') ?></h5>
                                <p class="mb-0"><?= e($contactAddr) ?></p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($contactPhone !== ''): ?>
                        <div class="contact-info-item">
                            <div class="contact-icon"><i class="fas fa-phone"></i></div>
                            <div>
                                <h5><?= te('contact_phone_label') ?></h5>
                                <p class="mb-0"><a href="tel:<?= e($contactPhone) ?>" class="text-decoration-none"><?= e($contactPhone) ?></a></p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($contactEmail !== ''): ?>
                        <div class="contact-info-item">
                            <div class="contact-icon"><i class="fas fa-envelope"></i></div>
                            <div>
                                <h5><?= te('contact_email_label') ?></h5>
                                <p class="mb-0"><a href="mailto:<?= e($contactEmail) ?>" class="text-decoration-none"><?= e($contactEmail) ?></a></p>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>
                </div>
                <?php endif; ?>

                <!-- Contact Form -->
                <div class="<?= $hasInfo ? 'col-lg-6' : 'col-lg-8' ?>">
                    <div class="contact-card">
                        <h3 class="mb-4"><?= te('contact_form_title') ?></h3>
                        <form method="POST" action="contact_us.php" novalidate>
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="name" class="form-label"><?= te('form_name') ?></label>
                                <input type="text" class="form-control" id="name" name="name" maxlength="120" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label"><?= te('form_email') ?></label>
                                <input type="email" class="form-control" id="email" name="email" maxlength="190" required>
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label"><?= te('form_phone') ?></label>
                                <input type="text" class="form-control" id="phone" name="phone" maxlength="20">
                            </div>
                            <div class="mb-3">
                                <label for="subject" class="form-label"><?= te('form_subject') ?></label>
                                <input type="text" class="form-control" id="subject" name="subject" maxlength="200">
                            </div>
                            <div class="mb-3">
                                <label for="message" class="form-label"><?= te('form_message') ?></label>
                                <textarea class="form-control" id="message" name="message" rows="5" maxlength="5000" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger btn-lg"><i class="fas fa-paper-plane me-2"></i><?= te('form_send') ?></button>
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
