<?php
require_once __DIR__ . '/includes/bootstrap.php';
$active = 'about';
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    $metaTitle       = t('about_title');
    $metaDescription = t('meta_desc_about');
    $pageCss = 'about_us';
    include __DIR__ . '/includes/page_head.php';
    ?>

</head>
<body>
    <?php include 'head.php'; ?>

    <!-- Hero Section -->
    <section class="page-hero">
        <div class="container">
            <h1><i class="fas fa-info-circle"></i><?= te('about_title') ?></h1>
            <p><?= te('about_sub') ?></p>
        </div>
    </section>

    <!-- Content Section -->
    <section class="content-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="card">
                        <div class="card-header"><?= te('about_mission') ?></div>
                        <div class="card-body"><p><?= te('about_mission_text') ?></p></div>
                    </div>
                    <div class="card">
                        <div class="card-header"><?= te('about_vision') ?></div>
                        <div class="card-body"><p><?= te('about_vision_text') ?></p></div>
                    </div>
                    <div class="card">
                        <div class="card-header"><?= te('about_values') ?></div>
                        <div class="card-body">
                            <ul>
                                <li><?= te('about_value_compassion') ?></li>
                                <li><?= te('about_value_integrity') ?></li>
                                <li><?= te('about_value_excellence') ?></li>
                                <li><?= te('about_value_community') ?></li>
                                <li><?= te('about_value_innovation') ?></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="section-title mt-5">
                <h2><?= te('about_team_title') ?></h2>
                <p><?= te('about_team_sub') ?></p>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-4 col-md-6">
                    <div class="team-member">
                        <img src="assets/image/founder.jpg" alt="Nazmus Sakib" width="140" height="140" loading="lazy" decoding="async">
                        <h5>Nazmus Sakib</h5>
                        <p><?= te('about_role_dev') ?></p>
                        <p class="team-loc"><i class="fas fa-location-dot me-1"></i><?= te('about_location') ?></p>
                        <div class="team-links">
                            <a href="https://www.linkedin.com/in/nazmussakib247/" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="fab fa-linkedin me-1"></i>LinkedIn</a>
                            <a href="https://github.com/Nazmussakib247" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="fab fa-github me-1"></i>GitHub</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
