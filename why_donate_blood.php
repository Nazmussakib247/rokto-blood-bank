<?php
require_once __DIR__ . '/includes/bootstrap.php';
$active = 'why';
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    $metaTitle       = t('why_page_title');
    $metaDescription = t('meta_desc_why');
    include __DIR__ . '/includes/page_head.php';
    ?>
</head>
<body>
    <?php include 'head.php'; ?>

    <section class="page-hero">
        <div class="container">
            <h1><i class="fas fa-heart-pulse"></i><?= te('why_page_title') ?></h1>
            <p><?= te('why_intro') ?></p>
        </div>
    </section>

    <section class="page-body pt-0">
        <div class="container">
            <div class="row g-4 lift-row">
                <div class="col-lg-7">
                    <div class="surface prose h-100">
                        <h2 class="mt-0"><i class="fas fa-circle-check text-danger me-2"></i><?= te('why_benefits_title') ?></h2>
                        <ul>
                            <li><?= te('why_benefit_1') ?></li>
                            <li><?= te('why_benefit_2') ?></li>
                            <li><?= te('why_benefit_3') ?></li>
                            <li><?= te('why_benefit_4') ?></li>
                            <li><?= te('why_benefit_5') ?></li>
                        </ul>

                        <h2><i class="fas fa-syringe text-danger me-2"></i><?= te('why_process_title') ?></h2>
                        <p><?= te('why_process_text') ?></p>

                        <h2><i class="fas fa-user-check text-danger me-2"></i><?= te('why_who_title') ?></h2>
                        <p><?= te('why_who_text') ?></p>

                        <div class="alert alert-danger mt-4 mb-0"><i class="fas fa-heart me-2"></i><?= te('why_closing') ?></div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="surface p-2 h-100">
                        <img class="img-fluid w-100 h-100" src="assets/image/08f2fccc45d2564f74ead4a6d5086871.png"
                             style="object-fit:cover; max-height:640px; border-radius:10px;" alt="<?= te('why_page_title') ?>" loading="lazy" decoding="async">
                    </div>
                    <a href="register.php" class="btn btn-danger btn-lg w-100 mt-3"><i class="fas fa-heart me-2"></i><?= te('btn_register_donor') ?></a>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
