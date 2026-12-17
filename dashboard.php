<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/otp.php';
require_once __DIR__ . '/includes/eligibility.php';
require_once __DIR__ . '/includes/upload.php';
require_once __DIR__ . '/includes/responses.php';
require_login();
$active = 'dashboard';

$user = auth_user();
$uid  = (int)$user['id'];
$today = gmdate('Y-m-d');

require __DIR__ . '/includes/dashboard/actions.php';

$user = row('SELECT * FROM users WHERE id=?', [$uid]);
$tab  = $_GET['tab'] ?? 'eligibility';
if (!in_array($tab, ['profile','privacy','donations','eligibility','requests','offers','security','more'], true)) $tab = 'eligibility';
$editId = (int)($_GET['edit'] ?? 0);
$donations = all('SELECT * FROM donations WHERE user_id=? ORDER BY donation_date DESC, id DESC', [$uid]);
$editRow = null;
foreach ($donations as $dn) { if ((int)$dn['id']===$editId) { $editRow=$dn; break; } }
$myRequests = all(
    'SELECT br.*, (SELECT COUNT(*) FROM request_responses rr WHERE rr.request_id = br.id) AS response_count
     FROM blood_requests br WHERE br.requester_id=? ORDER BY br.created_at DESC',
    [$uid]
);
$myOffers = list_my_responses($uid);
$elig = compute_eligibility($user['last_donation_date'], $user['gender']);
$districts = all('SELECT id, name, bn_name FROM districts ORDER BY name ASC');
$lang = current_lang();
$bgList = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
$urgClass = ['normal'=>'secondary','urgent'=>'warning','critical'=>'danger'];
$stClass = ['open'=>'success','fulfilled'=>'primary','expired'=>'secondary','cancelled'=>'dark'];
function tc(string $t, string $c): string { return $t===$c?'active':''; }
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php $pageCss = 'dashboard'; include __DIR__ . '/includes/page_head.php'; ?>
    <title><?= te('dash_title') ?> - <?= te('brand') ?></title>
</head>
<body>
    <?php include 'head.php'; ?>
    <section class="dash-section">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                <h2 class="mb-0"><i class="fas fa-gauge-high text-danger me-2"></i><?= te('dash_welcome', ['name' => $user['name']]) ?></h2>
                <form method="post" action="logout.php" class="m-0"><?= csrf_field() ?><button type="submit" class="btn btn-outline-secondary btn-sm"><i class="fas fa-right-from-bracket me-1"></i><?= te('nav_logout') ?></button></form>
            </div>
            <div class="row g-4">
                <div class="col-lg-3">
                    <div class="list-group side-nav">
                        <a class="list-group-item list-group-item-action <?= tc('eligibility',$tab) ?>" href="?tab=eligibility"><i class="fas fa-heart-pulse me-2"></i><?= te('tab_eligibility') ?></a>
                        <a class="list-group-item list-group-item-action <?= tc('donations',$tab) ?>" href="?tab=donations"><i class="fas fa-droplet me-2"></i><?= te('tab_donations') ?></a>
                        <a class="list-group-item list-group-item-action <?= tc('requests',$tab) ?>" href="?tab=requests"><i class="fas fa-hand-holding-medical me-2"></i><?= te('tab_requests') ?></a>
                        <a class="list-group-item list-group-item-action <?= tc('offers',$tab) ?>" href="?tab=offers"><i class="fas fa-hand-holding-heart me-2"></i><?= te('tab_my_offers') ?><?php if ($myOffers): ?> <span class="badge bg-danger rounded-pill"><?= count($myOffers) ?></span><?php endif; ?></a>
                        <a class="list-group-item list-group-item-action <?= tc('profile',$tab) ?>" href="?tab=profile"><i class="fas fa-user me-2"></i><?= te('tab_profile') ?></a>
                        <a class="list-group-item list-group-item-action <?= tc('privacy',$tab) ?>" href="?tab=privacy"><i class="fas fa-user-shield me-2"></i><?= te('tab_privacy') ?></a>
                        <a class="list-group-item list-group-item-action <?= tc('security',$tab) ?>" href="?tab=security"><i class="fas fa-lock me-2"></i><?= te('tab_security') ?></a>
                        <a class="list-group-item list-group-item-action <?= tc('more',$tab) ?>" href="?tab=more"><i class="fas fa-ellipsis me-2"></i><?= te('tab_more') ?></a>
                    </div>
                </div>
                <div class="col-lg-9">
                    <div class="dash-card">
                    <?php include __DIR__ . '/includes/dashboard/' . $tab . '.php'; // $tab is whitelisted above ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script nonce="<?= e(csp_nonce()) ?>">
    (function () {
        var district = document.getElementById('p_district');
        var upazila  = document.getElementById('p_upazila');
        var unionSel = document.getElementById('p_union');
        var wardSel  = document.getElementById('p_ward');
        if (!district || !upazila) return;
        var preUpazila = upazila.getAttribute('data-selected') || '';
        var preUnion   = unionSel ? unionSel.getAttribute('data-selected') || '' : '';
        var preWard    = wardSel  ? wardSel.getAttribute('data-selected')  || '' : '';
        var isBn       = <?= $lang === 'bn' ? 'true' : 'false' ?>;
        var blank      = function (el) { el.innerHTML = '<option value=""><?= te('opt_select') ?></option>'; };

        function loadUpazilas() {
            var opt = district.options[district.selectedIndex];
            var id  = opt ? opt.getAttribute('data-id') : '';
            blank(upazila);
            if (unionSel) blank(unionSel);
            if (wardSel)  blank(wardSel);
            if (!id) return;
            fetch('get_upazilas.php?district_id=' + encodeURIComponent(id))
                .then(function(r){return r.json();})
                .then(function(d){
                    (d.upazilas||[]).forEach(function(u){
                        var o=document.createElement('option');
                        o.value=u.name; o.setAttribute('data-id',u.id);
                        o.textContent=isBn?u.bn_name:u.name;
                        if(u.name===preUpazila)o.selected=true;
                        upazila.appendChild(o);
                    });
                    if(preUpazila)loadUnions();
                });
        }

        function loadUnions() {
            if (!unionSel) return;
            var opt=upazila.options[upazila.selectedIndex];
            var id=opt?opt.getAttribute('data-id'):'';
            blank(unionSel);
            if(wardSel)blank(wardSel);
            if(!id)return;
            fetch('get_unions.php?upazila_id='+encodeURIComponent(id))
                .then(function(r){return r.json();})
                .then(function(d){
                    (d.unions||[]).forEach(function(u){
                        var o=document.createElement('option');
                        o.value=u.name; o.setAttribute('data-id',u.id);
                        o.textContent=isBn?u.bn_name:u.name;
                        if(u.name===preUnion)o.selected=true;
                        unionSel.appendChild(o);
                    });
                    if(preUnion)loadWards();
                });
        }

        function loadWards() {
            if (!wardSel) return;
            var opt=unionSel.options[unionSel.selectedIndex];
            var id=opt?opt.getAttribute('data-id'):'';
            blank(wardSel);
            if(!id)return;
            fetch('get_wards.php?union_id='+encodeURIComponent(id))
                .then(function(r){return r.json();})
                .then(function(d){
                    (d.wards||[]).forEach(function(w){
                        var o=document.createElement('option');
                        o.value=w.ward_no;
                        o.textContent=isBn?w.bn_name:w.name;
                        if(String(w.ward_no)===preWard)o.selected=true;
                        wardSel.appendChild(o);
                    });
                });
        }

        district.addEventListener('change',function(){preUpazila='';preUnion='';preWard='';loadUpazilas();});
        upazila.addEventListener('change', function(){preUnion='';preWard='';loadUnions();});
        if(unionSel)unionSel.addEventListener('change',function(){preWard='';loadWards();});
        if(district.value)loadUpazilas();
    })();
    </script>
</body>
</html>
