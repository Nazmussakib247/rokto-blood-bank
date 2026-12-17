<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/requests.php';
$active = 'requests';

expire_old_requests(); // lazy, at read time

$loggedIn = is_logged_in();
$lang = current_lang();
$bgList = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];

$fGroup   = trim($_GET['group'] ?? '');
$fDistrict= trim($_GET['district'] ?? '');
$fUrgency = trim($_GET['urgency'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20; $offset = ($page-1)*$perPage;

$where = "status='open'";
$params = [];
if (validate_blood_group($fGroup)) { $where .= ' AND blood_group = ?'; $params[] = $fGroup; }
if ($fDistrict !== '') { $where .= ' AND district = ?'; $params[] = $fDistrict; }
if (in_array($fUrgency, ['normal','urgent','critical'], true)) { $where .= ' AND urgency = ?'; $params[] = $fUrgency; }

$total = (int)(row("SELECT COUNT(*) c FROM blood_requests WHERE $where", $params)['c'] ?? 0);
$rows = all("SELECT * FROM blood_requests WHERE $where ORDER BY
             FIELD(urgency,'critical','urgent','normal'), created_at DESC
             LIMIT $perPage OFFSET $offset", $params);
$pages = (int)ceil($total / $perPage);

$districts = all('SELECT id, name, bn_name FROM districts ORDER BY name ASC');
$urgClass = ['normal'=>'secondary','urgent'=>'warning','critical'=>'danger'];
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    $metaTitle       = t('requests_title');
    $metaDescription = t('meta_desc_requests');
    $pageCss = 'requests';
    include __DIR__ . '/includes/page_head.php';
    ?>
</head>
<body>
    <?php include 'head.php'; ?>
    <section class="page-hero">
        <div class="container d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h1 class="mb-1"><i class="fas fa-hand-holding-droplet"></i><?= te('requests_title') ?></h1>
                <p class="mb-0 opacity-75"><?= te('requests_sub') ?></p>
            </div>
            <a href="request_create.php" class="btn btn-light mt-3 mt-md-0"><i class="fas fa-plus me-1"></i><?= te('req_create_btn') ?></a>
        </div>
    </section>

    <div class="container">
        <form method="GET" action="requests.php" class="filter-box lift-panel">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="group"><?= te('req_filter_group') ?></label>
                    <select class="form-select" id="group" name="group">
                        <option value=""><?= te('search_all') ?></option>
                        <?php foreach ($bgList as $g): ?><option value="<?= e($g) ?>" <?= $fGroup===$g?'selected':'' ?>><?= e($g) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="district"><?= te('req_filter_district') ?></label>
                    <select class="form-select" id="district" name="district">
                        <option value=""><?= te('search_all') ?></option>
                        <?php foreach ($districts as $d): $lbl=$lang==='bn'?$d['bn_name']:$d['name']; ?>
                            <option value="<?= e($d['name']) ?>" <?= $fDistrict===$d['name']?'selected':'' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="urgency"><?= te('req_filter_urgency') ?></label>
                    <select class="form-select" id="urgency" name="urgency">
                        <option value=""><?= te('search_all') ?></option>
                        <?php foreach (['normal','urgent','critical'] as $u): ?><option value="<?= $u ?>" <?= $fUrgency===$u?'selected':'' ?>><?= te('req_urgency_'.$u) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><button class="btn btn-danger w-100"><i class="fas fa-filter me-1"></i><?= te('search_btn') ?></button></div>
            </div>
        </form>
    </div>

    <section class="board">
        <div class="container">
            <?php if (!$rows): ?>
                <div class="alert alert-info"><?= te('req_none') ?></div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($rows as $r): $uc = $urgClass[$r['urgency']] ?? 'secondary'; ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="rq-card">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <span class="bg-chip"><?= e($r['blood_group']) ?></span>
                                    <span class="badge bg-<?= $uc ?>"><?= te('req_urgency_'.$r['urgency']) ?></span>
                                </div>
                                <h5 class="mb-1"><?= e($r['patient_name']) ?></h5>
                                <p class="small text-secondary mb-2"><?= te('req_units', ['n'=>(int)$r['units']]) ?></p>
                                <ul class="list-unstyled small mb-3">
                                    <?php if ($r['hospital']): ?><li><i class="fas fa-hospital me-2 text-danger"></i><?= e($r['hospital']) ?></li><?php endif; ?>
                                    <?php if ($r['district']): ?><li><i class="fas fa-location-dot me-2 text-danger"></i><?= e($r['upazila'] ? $r['upazila'].', '.$r['district'] : $r['district']) ?></li><?php endif; ?>
                                    <?php if ($r['needed_by']): ?><li><i class="fas fa-calendar me-2 text-danger"></i><?= te('req_card_needed_by') ?>: <?= e($r['needed_by']) ?></li><?php endif; ?>
                                </ul>
                                <?php if ($r['details']): ?><p class="small text-muted"><?= e($r['details']) ?></p><?php endif; ?>
                                <hr class="my-2">
                                <div class="small mb-3">
                                    <strong><?= te('req_card_contact') ?>:</strong>
                                    <?php if ($loggedIn): ?>
                                        <?= e($r['contact_name']) ?> — <a href="tel:<?= e($r['contact_phone']) ?>"><?= e($r['contact_phone']) ?></a>
                                    <?php else: ?>
                                        <a href="login.php"><?= te('req_card_login_contact') ?></a>
                                    <?php endif; ?>
                                </div>
                                <a href="request_view.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-danger w-100 mt-auto">
                                    <i class="fas fa-hand-holding-heart me-1"></i><?= te('resp_offer_help') ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($pages > 1): $q=function($p)use($fGroup,$fDistrict,$fUrgency){return 'requests.php?group='.urlencode($fGroup).'&district='.urlencode($fDistrict).'&urgency='.urlencode($fUrgency).'&page='.$p;}; ?>
                    <nav class="mt-4"><ul class="pagination justify-content-center">
                        <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= $page<=1?'#':e($q($page-1)) ?>"><?= te('pager_prev') ?></a></li>
                        <li class="page-item disabled"><span class="page-link"><?= te('pager_page',['page'=>$page,'pages'=>$pages]) ?></span></li>
                        <li class="page-item <?= $page>=$pages?'disabled':'' ?>"><a class="page-link" href="<?= $page>=$pages?'#':e($q($page+1)) ?>"><?= te('pager_next') ?></a></li>
                    </ul></nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
