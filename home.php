<?php
require_once __DIR__ . '/includes/bootstrap.php';
$active = 'home';

// Live stats from DB — not hardcoded.
$statDonors    = (int)(row("SELECT COUNT(*) AS c FROM users WHERE role='donor' AND email_verified_at IS NOT NULL")['c'] ?? 0);
$statFulfilled = (int)(row("SELECT COUNT(*) AS c FROM blood_requests WHERE status='fulfilled'")['c'] ?? 0);
$statOpen      = (int)(row("SELECT COUNT(*) AS c FROM blood_requests WHERE status='open'")['c'] ?? 0);
$districts     = all('SELECT name, bn_name FROM districts ORDER BY name ASC');
$isBn          = current_lang() === 'bn';
$bgList        = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    $metaTitle       = t('home_title');
    $metaDescription = t('meta_desc_home');
    $pageCss = 'home';
    include __DIR__ . '/includes/page_head.php';
    ?>
    <meta name="keywords" content="blood bank bangladesh, blood donor, rokto, blood donation, খুলনা, রক্তদাতা">

    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

</head>
<body>
    <?php include 'head.php'; ?>

    <!-- Hero -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6" data-aos="fade-up">
                    <span class="hero-eyebrow"><i class="fas fa-heart-pulse me-2"></i><?= te('hero_eyebrow') ?></span>
                    <h1><?= te('hero_title') ?></h1>
                    <p class="lead"><?= te('hero_subtitle') ?></p>
                    <div class="hero-buttons">
                        <a href="register.php" class="btn btn-light btn-lg"><i class="fas fa-heart me-2"></i><?= te('btn_become_donor') ?></a>
                        <a href="requests.php" class="btn btn-outline-light btn-lg"><i class="fas fa-hand-holding-droplet me-2"></i><?= te('nav_requests') ?></a>
                    </div>
                </div>
                <div class="col-lg-5 offset-lg-1" data-aos="fade-up" data-aos-delay="100">
                    <form method="GET" action="search.php" class="quick-search">
                        <h2 class="h5 mb-3"><i class="fas fa-magnifying-glass me-2 text-danger"></i><?= te('qs_title') ?></h2>
                        <label class="form-label"><?= te('search_bg') ?></label>
                        <div class="bg-picker mb-3" role="radiogroup" aria-label="<?= te('search_bg') ?>">
                            <?php foreach ($bgList as $i => $g): ?>
                                <input type="radio" class="btn-check" name="blood_group" id="qs-bg-<?= $i ?>" value="<?= e($g) ?>" <?= $i === 0 ? 'required' : '' ?>>
                                <label class="bg-option" for="qs-bg-<?= $i ?>"><?= e($g) ?></label>
                            <?php endforeach; ?>
                        </div>
                        <label class="form-label" for="qs-district"><?= te('search_district') ?></label>
                        <select class="form-select mb-3" id="qs-district" name="district">
                            <option value=""><?= te('qs_any_district') ?></option>
                            <?php foreach ($districts as $d): ?>
                                <option value="<?= e($d['name']) ?>"><?= e($isBn ? $d['bn_name'] : $d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-danger btn-lg w-100"><i class="fas fa-magnifying-glass me-2"></i><?= te('qs_btn') ?></button>
                        <p class="small text-muted mt-2 mb-0"><?= te('qs_hint') ?></p>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats: live numbers from the database -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-strip">
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-users"></i></div><div><div class="stat-number"<?= $statDonors > 0 ? ' data-count="' . $statDonors . '"' : '' ?>><?= $statDonors > 0 ? '0' : '—' ?></div><div class="stat-label"><?= te('stat_registered_donors') ?></div></div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-hand-holding-droplet"></i></div><div><div class="stat-number"<?= $statOpen > 0 ? ' data-count="' . $statOpen . '"' : '' ?>><?= $statOpen > 0 ? '0' : '—' ?></div><div class="stat-label"><?= te('stat_open_requests') ?></div></div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-circle-check"></i></div><div><div class="stat-number"<?= $statFulfilled > 0 ? ' data-count="' . $statFulfilled . '"' : '' ?>><?= $statFulfilled > 0 ? '0' : '—' ?></div><div class="stat-label"><?= te('stat_fulfilled') ?></div></div></div>
                <div class="stat-card"><div class="stat-icon"><i class="fas fa-map-location-dot"></i></div><div><div class="stat-number">64</div><div class="stat-label"><?= te('stat_districts_covered') ?></div></div></div>
            </div>
        </div>
    </section>

    <!-- How it works -->
    <section class="how-section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <span class="section-eyebrow"><?= te('how_eyebrow') ?></span>
                <h2><?= te('how_title') ?></h2>
            </div>
            <div class="row g-4">
                <?php foreach ([1 => 'fa-magnifying-glass', 2 => 'fa-phone', 3 => 'fa-bullhorn'] as $n => $icon): ?>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="<?= $n * 80 ?>">
                    <div class="step-card">
                        <div class="step-num"><?= $n ?></div>
                        <div class="step-icon"><i class="fas <?= $icon ?>"></i></div>
                        <h3><?= te('how_' . $n . '_title') ?></h3>
                        <p><?= te('how_' . $n . '_text') ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="features-section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <span class="section-eyebrow"><?= te('features_eyebrow') ?></span>
                <h2><?= te('why_choose_title') ?></h2>
                <p><?= te('why_choose_sub') ?></p>
            </div>
            <div class="row g-4">
                <?php foreach ([
                    ['safe', 'fa-user-check'], ['team', 'fa-location-dot'], ['online', 'fa-clipboard-list'],
                    ['emergency', 'fa-comments'], ['certified', 'fa-calendar-check'], ['community', 'fa-user-lock'],
                ] as $i => [$key, $icon]): ?>
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?= ($i % 3) * 80 ?>">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas <?= $icon ?>"></i></div>
                        <h3><?= te('feature_' . $key . '_title') ?></h3>
                        <p><?= te('feature_' . $key . '_text') ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Blood Groups Section -->
    <section class="blood-groups-section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <span class="section-eyebrow"><?= te('bg_eyebrow') ?></span>
                <h2><?= te('bg_info_title') ?></h2>
                <p><?= te('bg_info_sub') ?></p>
            </div>
            <div class="row g-3">
                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="150"><div class="blood-group-card"><div class="blood-type">A+</div><div class="compatibility"><?= te('bg_can_donate') ?> A+, AB+<br><?= te('bg_can_receive') ?> A+, A-, O+, O-</div></div></div>
                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="250"><div class="blood-group-card"><div class="blood-type">A-</div><div class="compatibility"><?= te('bg_can_donate') ?> A+, A-, AB+, AB-<br><?= te('bg_can_receive') ?> A-, O-</div></div></div>
                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="350"><div class="blood-group-card"><div class="blood-type">B+</div><div class="compatibility"><?= te('bg_can_donate') ?> B+, AB+<br><?= te('bg_can_receive') ?> B+, B-, O+, O-</div></div></div>
                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="450"><div class="blood-group-card"><div class="blood-type">B-</div><div class="compatibility"><?= te('bg_can_donate') ?> B+, B-, AB+, AB-<br><?= te('bg_can_receive') ?> B-, O-</div></div></div>
                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="550"><div class="blood-group-card"><div class="blood-type">AB+</div><div class="compatibility"><?= te('bg_universal_recipient') ?><br><?= te('bg_can_receive') ?> <?= te('bg_all_types') ?></div></div></div>
                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="650"><div class="blood-group-card"><div class="blood-type">AB-</div><div class="compatibility"><?= te('bg_can_donate') ?> AB+, AB-<br><?= te('bg_can_receive') ?> A-, B-, AB-, O-</div></div></div>
                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="750"><div class="blood-group-card"><div class="blood-type">O+</div><div class="compatibility"><?= te('bg_can_donate') ?> A+, B+, AB+, O+<br><?= te('bg_can_receive') ?> O+, O-</div></div></div>
                <div class="col-lg-3 col-6" data-aos="fade-up" data-aos-delay="850"><div class="blood-group-card"><div class="blood-type">O-</div><div class="compatibility"><?= te('bg_universal_donor') ?><br><?= te('bg_can_donate') ?> <?= te('bg_all_types') ?></div></div></div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-box" data-aos="fade-up">
                <div>
                    <h2><?= te('cta_title') ?></h2>
                    <p><?= te('cta_sub') ?></p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="register.php" class="btn btn-danger btn-lg"><i class="fas fa-heart me-2"></i><?= te('btn_register_donor') ?></a>
                    <a href="why_donate_blood.php" class="btn btn-light btn-lg"><?= te('nav_why') ?></a>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- AOS Animation -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script nonce="<?= e(csp_nonce()) ?>">
        AOS.init({ duration: 600, once: true, offset: 40 });
        function animateCounters() {
            document.querySelectorAll('.stat-number[data-count]').forEach(function (counter) {
                var target = parseInt(counter.getAttribute('data-count'));
                var step = Math.max(1, target / (1200 / 16));
                var current = 0;
                var timer = setInterval(function () {
                    current += step;
                    if (current >= target) { current = target; clearInterval(timer); }
                    counter.textContent = Math.floor(current).toLocaleString();
                }, 16);
            });
        }
        var statsEl = document.querySelector('.stats-section');
        if (statsEl) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) { animateCounters(); observer.unobserve(entry.target); }
                });
            });
            observer.observe(statsEl);
        }
    </script>
</body>
</html>
