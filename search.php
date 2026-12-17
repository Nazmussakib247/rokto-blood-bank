<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/search.php';
$active = 'need';

$bg       = trim($_GET['blood_group'] ?? '');
$district = trim($_GET['district'] ?? '');
$upazila  = trim($_GET['upazila'] ?? '');
$union    = trim($_GET['union'] ?? '');
$ward     = trim($_GET['ward'] ?? '');
$donated  = trim($_GET['donated'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$loggedIn = is_logged_in();
$lang     = current_lang();

if (!in_array($donated, ['', 'never', '6m', '1y'], true)) { $donated = ''; }
if ($ward !== '' && !ctype_digit($ward))                  { $ward    = ''; }

$hasSearch  = $bg !== '';
$bgValid    = validate_blood_group($bg);
$hasAdvanced = ($union !== '' || $ward !== '' || $donated !== '');

$result = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 0];
$compat = ['rows' => [], 'total' => 0];
if ($hasSearch && $bgValid) {
    $result = donor_search([$bg], $district, $upazila, $page, $union, $ward, $donated);
    $others = compatible_other_groups($bg);
    if ($others) {
        $compat = donor_search($others, $district, $upazila, 1, $union, $ward, $donated);
    }
}

$bgList = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
// Before any search, show a first page of all available donors so the page is never empty.
$recent = ['rows' => [], 'total' => 0];
if (!$hasSearch) {
    $recent = donor_search($bgList, $district, $upazila, 1, $union, $ward, $donated);
}
$districts = all('SELECT id, name, bn_name FROM districts ORDER BY name ASC');

/** Render one donor card (returns HTML). */
function donor_card(array $r, bool $loggedIn): string {
    $v = donor_public_view($r, $loggedIn, is_verified());
    ob_start(); ?>
    <div class="col-md-6 col-lg-4">
        <div class="donor-card h-100">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="d-flex align-items-center gap-2">
                    <?php if (!empty($v['avatar'])): ?>
                        <img src="<?= e($v['avatar']) ?>" alt="" loading="lazy" decoding="async" class="donor-avatar">
                    <?php else: ?>
                        <span class="donor-avatar">
                            <?= e(mb_strtoupper(mb_substr((string)$v['name'], 0, 1))) ?>
                        </span>
                    <?php endif; ?>
                    <h5 class="mb-0"><?= e($v['name']) ?></h5>
                </div>
                <span class="bg-chip"><?= e($v['blood_group']) ?></span>
            </div>
            <p class="donor-meta mb-1 mt-3"><i class="fas fa-location-dot me-2"></i>
                <?php
                $parts = array_filter([
                    $v['ward'] ? te('filter_ward') . ' ' . (int)$v['ward'] : null,
                    $v['union'] ?: null,
                    $v['area']  ?: null,
                    $v['district'],
                ]);
                echo e(implode(', ', $parts));
                ?>
            </p>
            <p class="donor-meta mb-3"><i class="fas fa-clock me-2"></i><?= e($v['last_donated']) ?></p>
            <div class="mt-auto pt-3 border-top d-flex flex-wrap gap-2">
                <a href="donor.php?id=<?= (int)$v['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= te('btn_view_profile') ?></a>
                <?php if (array_key_exists('phone', $v)): ?>
                    <a href="tel:<?= e($v['phone']) ?>" class="btn btn-sm btn-danger"><i class="fas fa-phone me-1"></i><?= e($v['phone']) ?></a>
                <?php elseif (!empty($v['phone_login_required'])): ?>
                    <a href="login.php" class="btn btn-sm btn-outline-danger"><?= te('card_login_to_view') ?></a>
                <?php elseif (!empty($v['phone_verify_required'])): ?>
                    <a href="verify_email.php" class="btn btn-sm btn-outline-danger"><?= te('card_verify_to_view') ?></a>
                <?php endif; ?>
                <?php if (!empty($v['can_message'])): ?>
                    <a href="messages.php?to=<?= (int)$v['id'] ?>" class="btn btn-sm btn-outline-danger"><i class="fas fa-comment me-1"></i><?= te('btn_message_donor') ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php return ob_get_clean();
}

function bg_options(array $list, string $sel): string {
    $h = '';
    foreach ($list as $g) {
        $h .= '<option value="' . e($g) . '"' . ($sel === $g ? ' selected' : '') . '>' . e($g) . '</option>';
    }
    return $h;
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    $metaTitle       = t('search_title');
    $metaDescription = t('meta_desc_search');
    $pageCss = 'search';
    include __DIR__ . '/includes/page_head.php';
    ?>
</head>
<body>
    <?php include 'head.php'; ?>
    <section class="page-hero">
        <div class="container">
            <h1 class="mb-1"><i class="fas fa-magnifying-glass"></i><?= te('search_title') ?></h1>
            <p class="mb-0 opacity-75"><?= te('search_sub') ?></p>
        </div>
    </section>

    <div class="container">
        <form method="GET" action="search.php" class="search-box lift-panel">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="blood_group"><?= te('search_bg') ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="blood_group" name="blood_group" required>
                        <option value=""><?= te('opt_select') ?></option>
                        <?= bg_options($bgList, $bg) ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="district"><?= te('search_district') ?></label>
                    <select class="form-select" id="district" name="district">
                        <option value=""><?= te('search_all') ?></option>
                        <?php foreach ($districts as $d): $lbl=$lang==='bn'?$d['bn_name']:$d['name']; ?>
                            <option value="<?= e($d['name']) ?>" data-id="<?= (int)$d['id'] ?>" <?= $district===$d['name']?'selected':'' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="upazila"><?= te('search_upazila') ?></label>
                    <select class="form-select" id="upazila" name="upazila" data-selected="<?= e($upazila) ?>">
                        <option value=""><?= te('search_all') ?></option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-danger w-100"><i class="fas fa-search me-1"></i><?= te('search_btn') ?></button>
                </div>
            </div>

            <div class="mt-3">
                <a class="small text-danger text-decoration-none" data-bs-toggle="collapse"
                   href="#advancedFilters" role="button" aria-expanded="<?= $hasAdvanced ? 'true' : 'false' ?>">
                    <i class="fas fa-sliders me-1"></i><?= te('filter_advanced') ?>
                </a>
                <div class="collapse <?= $hasAdvanced ? 'show' : '' ?>" id="advancedFilters">
                    <div class="row g-3 mt-2">
                        <div class="col-md-4">
                            <label class="form-label" for="union"><?= te('filter_union') ?></label>
                            <select class="form-select" id="union" name="union" data-selected="<?= e($union) ?>">
                                <option value=""><?= te('search_all') ?></option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="ward"><?= te('filter_ward') ?></label>
                            <select class="form-select" id="ward" name="ward" data-selected="<?= e($ward) ?>">
                                <option value=""><?= te('search_all') ?></option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="donated"><?= te('filter_donated_within') ?></label>
                            <select class="form-select" id="donated" name="donated">
                                <option value=""      <?= $donated===''      ?'selected':'' ?>><?= te('filter_any_time') ?></option>
                                <option value="never" <?= $donated==='never' ?'selected':'' ?>><?= te('filter_never_donated') ?></option>
                                <option value="6m"    <?= $donated==='6m'    ?'selected':'' ?>><?= te('filter_last_6m') ?></option>
                                <option value="1y"    <?= $donated==='1y'    ?'selected':'' ?>><?= te('filter_last_1y') ?></option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-text mt-2"><i class="fas fa-shield-heart me-1"></i><?= te('search_note_eligibility') ?></div>
        </form>
    </div>

    <section class="results-section">
        <div class="container">
            <?php if (!$hasSearch): ?>
                <div class="results-head">
                    <div>
                        <h2 class="h4 mb-1"><?= te('search_recent_title') ?> <span class="count-pill"><?= (int)$recent['total'] ?></span></h2>
                        <p class="text-muted mb-0"><?= te('search_recent_sub') ?></p>
                    </div>
                </div>
                <?php if (!$recent['rows']): ?>
                    <div class="alert alert-info"><?= te('search_none') ?></div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($recent['rows'] as $r) echo donor_card($r, $loggedIn); ?>
                    </div>
                <?php endif; ?>
                <?php if (row("SELECT 1 AS x FROM users WHERE email LIKE 'demo%@example.com' LIMIT 1")): ?>
                    <p class="small text-muted mt-4 mb-0"><i class="fas fa-circle-info me-1"></i><?= te('demo_notice') ?></p>
                <?php endif; ?>
            <?php elseif ($hasSearch && !$bgValid): ?>
                <div class="alert alert-warning"><?= te('search_bg_required') ?></div>
            <?php elseif ($hasSearch): ?>
                <div class="results-head"><h2 class="h4 mb-0"><?= te('search_count', ['n' => (int)$result['total']]) ?></h2></div>
                <?php if (!$result['rows']): ?>
                    <div class="alert alert-info"><?= te('search_none') ?></div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($result['rows'] as $r) echo donor_card($r, $loggedIn); ?>
                    </div>
                    <?php if ($result['pages'] > 1): ?>
                        <nav class="mt-4"><ul class="pagination justify-content-center">
                            <?php $q = function ($p) use ($bg,$district,$upazila,$union,$ward,$donated) {
                                return 'search.php?' . http_build_query(array_filter([
                                    'blood_group' => $bg,
                                    'district'    => $district,
                                    'upazila'     => $upazila,
                                    'union'       => $union,
                                    'ward'        => $ward,
                                    'donated'     => $donated,
                                    'page'        => $p,
                                ], static fn($v) => $v !== '' && $v !== null));
                            }; ?>
                            <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= $page<=1?'#':e($q($page-1)) ?>"><?= te('pager_prev') ?></a></li>
                            <li class="page-item disabled"><span class="page-link"><?= te('pager_page', ['page'=>$page,'pages'=>$result['pages']]) ?></span></li>
                            <li class="page-item <?= $page>=$result['pages']?'disabled':'' ?>"><a class="page-link" href="<?= $page>=$result['pages']?'#':e($q($page+1)) ?>"><?= te('pager_next') ?></a></li>
                        </ul></nav>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (compatible_other_groups($bg)): ?>
                    <div class="mt-4">
                        <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#compatBox">
                            <i class="fas fa-people-group me-1"></i><?= te('compat_show') ?> (<?= (int)$compat['total'] ?>)
                        </button>
                        <div class="collapse mt-3" id="compatBox">
                            <div class="card card-body">
                                <h5><?= te('compat_title', ['group' => $bg]) ?></h5>
                                <p class="text-secondary"><?= te('compat_hint', ['group' => $bg]) ?></p>
                                <?php if (!$compat['rows']): ?>
                                    <p class="mb-0 text-muted"><?= te('compat_none') ?></p>
                                <?php else: ?>
                                    <div class="row g-4">
                                        <?php foreach ($compat['rows'] as $r) echo donor_card($r, $loggedIn); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script nonce="<?= e(csp_nonce()) ?>">
    (function () {
        var district = document.getElementById('district');
        var upazila  = document.getElementById('upazila');
        var unionSel = document.getElementById('union');
        var wardSel  = document.getElementById('ward');
        if (!district || !upazila) return;

        var preUpazila = upazila.getAttribute('data-selected') || '';
        var preUnion   = unionSel ? unionSel.getAttribute('data-selected') || '' : '';
        var preWard    = wardSel  ? wardSel.getAttribute('data-selected')  || '' : '';
        var isBn       = <?= $lang === 'bn' ? 'true' : 'false' ?>;
        var ALL        = '<option value=""><?= te('search_all') ?></option>';

        function loadUpazilas() {
            var opt = district.options[district.selectedIndex];
            var id  = opt ? opt.getAttribute('data-id') : '';
            upazila.innerHTML = ALL;
            if (unionSel) unionSel.innerHTML = ALL;
            if (wardSel)  wardSel.innerHTML  = ALL;
            if (!id) return;
            fetch('get_upazilas.php?district_id=' + encodeURIComponent(id))
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    (d.upazilas || []).forEach(function (u) {
                        var o = document.createElement('option');
                        o.value = u.name;
                        o.setAttribute('data-id', u.id);
                        o.textContent = isBn ? u.bn_name : u.name;
                        if (u.name === preUpazila) o.selected = true;
                        upazila.appendChild(o);
                    });
                    if (preUpazila) loadUnions();
                });
        }

        function loadUnions() {
            if (!unionSel) return;
            var opt = upazila.options[upazila.selectedIndex];
            var id  = opt ? opt.getAttribute('data-id') : '';
            unionSel.innerHTML = ALL;
            if (wardSel) wardSel.innerHTML = ALL;
            if (!id) return;
            fetch('get_unions.php?upazila_id=' + encodeURIComponent(id))
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    (d.unions || []).forEach(function (u) {
                        var o = document.createElement('option');
                        o.value = u.name;
                        o.setAttribute('data-id', u.id);
                        o.textContent = isBn ? u.bn_name : u.name;
                        if (u.name === preUnion) o.selected = true;
                        unionSel.appendChild(o);
                    });
                    if (preUnion) loadWards();
                });
        }

        function loadWards() {
            if (!wardSel || !unionSel) return;
            var opt = unionSel.options[unionSel.selectedIndex];
            var id  = opt ? opt.getAttribute('data-id') : '';
            wardSel.innerHTML = ALL;
            if (!id) return;
            fetch('get_wards.php?union_id=' + encodeURIComponent(id))
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    (d.wards || []).forEach(function (w) {
                        var o = document.createElement('option');
                        o.value = w.ward_no;
                        o.textContent = isBn ? w.bn_name : w.name;
                        if (String(w.ward_no) === preWard) o.selected = true;
                        wardSel.appendChild(o);
                    });
                });
        }

        district.addEventListener('change', function () { preUpazila=''; preUnion=''; preWard=''; loadUpazilas(); });
        upazila.addEventListener('change',  function () { preUnion=''; preWard=''; loadUnions(); });
        if (unionSel) unionSel.addEventListener('change', function () { preWard=''; loadWards(); });
        if (district.value) loadUpazilas();
    })();
    </script>
</body>
</html>
