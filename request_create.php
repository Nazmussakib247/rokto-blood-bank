<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/requests.php';
require_once __DIR__ . '/includes/notifications.php';
require_once __DIR__ . '/includes/search.php';
require_once __DIR__ . '/includes/mailer.php';
$active = 'requests';

$user = auth_user();
$loggedIn = $user !== null;
$today = gmdate('Y-m-d');
$bgList = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
$lang = current_lang();

$errors = [];
$old = ['patient_name'=>'','blood_group'=>'','units'=>'1','hospital'=>'','district'=>'','upazila'=>'','needed_by'=>'','urgency'=>'normal','details'=>'','contact_name'=>'','contact_phone'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    // Guests get a stricter limit than logged-in requesters.
    $ok = $loggedIn ? rate_limit('request', 5, 3600) : rate_limit('request_guest', 2, 3600);
    if (!$ok) {
        $errors[] = t('reqc_ratelimited');
    } else {
        foreach ($old as $k => $_) $old[$k] = trim($_POST[$k] ?? '');
        $units = max(1, min(10, (int)($old['units'] ?: 1)));
        $urgency = in_array($old['urgency'], ['normal','urgent','critical'], true) ? $old['urgency'] : 'normal';

        if ($old['patient_name'] === '') $errors['patient_name'] = t('err_req_patient');
        if (!validate_blood_group($old['blood_group'])) $errors['blood_group'] = t('err_req_group');
        if ($old['needed_by'] !== '') {
            $nb = DateTime::createFromFormat('Y-m-d', $old['needed_by']);
            if (!$nb || $nb->format('Y-m-d') !== $old['needed_by'] || $old['needed_by'] < $today) {
                $errors['needed_by'] = t('err_req_needed_by');
            }
        }

        // District/upazila must be real values from our tables.
        if ($old['district'] !== '') {
            $dRow = row('SELECT id FROM districts WHERE name = ?', [$old['district']]);
            if (!$dRow) {
                $errors['district'] = t('err_req_district');
            } elseif ($old['upazila'] !== ''
                && !row('SELECT id FROM upazilas WHERE district_id = ? AND name = ?', [(int)$dRow['id'], $old['upazila']])) {
                $errors['district'] = t('err_req_district');
            }
        } elseif ($old['upazila'] !== '') {
            $old['upazila'] = '';
        }

        // Contact: required for guests; default to profile for logged-in.
        $contactName = $old['contact_name'];
        $contactPhone = $old['contact_phone'];
        if ($loggedIn) {
            if ($contactName === '')  $contactName = $user['name'];
            if ($contactPhone === '') $contactPhone = $user['phone'];
        } else {
            if ($contactName === '' || !validate_bd_phone($contactPhone)) {
                $errors['contact'] = t('err_req_contact');
            }
        }

        if (!$errors) {
            $rid = (int)insert(
                'INSERT INTO blood_requests
                    (requester_id, patient_name, blood_group, units, hospital, district, upazila, needed_by, urgency, contact_name, contact_phone, details, status)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?, \'open\')',
                [
                    $loggedIn ? (int)$user['id'] : null,
                    mb_substr($old['patient_name'],0,120),
                    $old['blood_group'], $units,
                    ($old['hospital'] ?: null),
                    ($old['district'] ?: null), ($old['upazila'] ?: null),
                    ($old['needed_by'] ?: null), $urgency,
                    mb_substr($contactName,0,120), mb_substr($contactPhone,0,11),
                    ($old['details'] ?: null),
                ]
            );

            // Notify matching eligible donors (skip the requester themselves).
            $matches   = match_donors($old['blood_group'], $old['district'] ?? '');
            // Only email donors when a verified account made the request.
            // Guests and unverified users still get in-app notifications sent,
            // but can't use the site to mass-mail donors.
            $mailOn    = setting('notify_donors_email', '1') === '1' && $loggedIn && is_verified();
            $siteName  = setting('site_name', 'রক্ত');
            $baseUrl   = rtrim(BASE_URL, '/');
            $viewUrl   = $baseUrl !== '' ? $baseUrl . '/request_view.php?id=' . $rid : 'request_view.php?id=' . $rid;
            $mailCount = 0;

            foreach ($matches as $m) {
                if ($loggedIn && (int)$m['id'] === (int)$user['id']) continue;

                notify((int)$m['id'], 'request_match', [
                    'request_id'  => $rid,
                    'blood_group' => $old['blood_group'],
                    'district'    => $old['district'],
                ]);

                // Email the first 50 matches only — keeps a single request from
                // turning into a mail storm on a large donor base.
                if ($mailOn && $mailCount < 50 && !empty($m['email'])) {
                    $body = "Hello " . $m['name'] . ",\n\n"
                          . "A patient near you needs " . $old['blood_group'] . " blood.\n\n"
                          . "Patient:   " . $old['patient_name'] . "\n"
                          . "Group:     " . $old['blood_group'] . " (" . $units . " unit" . ($units === 1 ? '' : 's') . ")\n"
                          . ($old['hospital'] ? "Hospital:  " . $old['hospital'] . "\n" : '')
                          . ($old['district'] ? "Location:  " . trim(($old['upazila'] ? $old['upazila'] . ', ' : '') . $old['district']) . "\n" : '')
                          . ($old['needed_by'] ? "Needed by: " . $old['needed_by'] . "\n" : '')
                          . "Urgency:   " . ucfirst($urgency) . "\n\n"
                          . "If you can help, open the request here:\n" . $viewUrl . "\n\n"
                          . "You are receiving this because your blood group and district match this request "
                          . "and you are currently marked available. You can pause notifications any time from "
                          . "your dashboard privacy settings.\n\n"
                          . "Thank you,\n" . $siteName;

                    send_mail(
                        $m['email'],
                        t('email_match_subject', [
                            'group'    => $old['blood_group'],
                            'district' => $old['district'] ?: 'your area',
                        ]),
                        $body
                    );
                    $mailCount++;
                }
            }
            redirect('request_create.php?created=' . $rid);
        }
    }
}

// ---- Success view (?created=ID) ----
$created = null; $matches = [];
if (isset($_GET['created'])) {
    $created = row('SELECT * FROM blood_requests WHERE id = ?', [(int)$_GET['created']]);
    if ($created) {
        $matches = match_donors($created['blood_group'], $created['district'] ?? '', 12);
    }
}

$districts = all('SELECT id, name, bn_name FROM districts ORDER BY name ASC');
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php $pageCss = 'request_create'; include __DIR__ . '/includes/page_head.php'; ?>
    <title><?= te('reqc_title') ?> - <?= te('brand') ?></title>
</head>
<body>
    <?php include 'head.php'; ?>
    <section class="req-section">
        <div class="container">
            <div class="row justify-content-center"><div class="col-lg-9">

            <?php if ($created): ?>
                <div class="req-card">
                    <div class="text-center mb-4">
                        <i class="fas fa-circle-check fa-3x text-success"></i>
                        <h3 class="mt-2"><?= te('reqc_success') ?></h3>
                    </div>
                    <?php $n = count($matches); ?>
                    <div class="alert <?= $n?'alert-success':'alert-info' ?>">
                        <?= $n ? te('reqc_matches', ['n'=>$n]) : te('reqc_no_matches') ?>
                    </div>
                    <?php if ($matches): ?>
                        <h5 class="mb-3"><?= te('reqc_matches_title') ?></h5>
                        <div class="row g-3">
                            <?php foreach ($matches as $m): $v = donor_public_view($m, $loggedIn, is_verified()); ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="match-card h-100">
                                        <div class="d-flex justify-content-between">
                                            <strong><?= e($v['name']) ?></strong>
                                            <span class="badge bg-danger"><?= e($v['blood_group']) ?></span>
                                        </div>
                                        <div class="small text-secondary mb-2"><?= e($v['area'] ? $v['area'].', '.$v['district'] : $v['district']) ?></div>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <a href="donor.php?id=<?= (int)$v['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= te('btn_view_profile') ?></a>
                                            <?php if (array_key_exists('phone',$v)): ?>
                                                <a href="tel:<?= e($v['phone']) ?>" class="btn btn-sm btn-danger"><?= e($v['phone']) ?></a>
                                            <?php elseif (!empty($v['phone_login_required'])): ?>
                                                <a href="login.php" class="btn btn-sm btn-outline-danger"><?= te('card_login_to_view') ?></a>
                                            <?php elseif (!empty($v['phone_verify_required'])): ?>
                                                <a href="verify_email.php" class="btn btn-sm btn-outline-danger"><?= te('card_verify_to_view') ?></a>
                                            <?php endif; ?>
                                            <?php if (!empty($v['can_message'])): ?>
                                                <a href="messages.php?to=<?= (int)$v['id'] ?>" class="btn btn-sm btn-outline-danger"><?= te('btn_message_donor') ?></a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="mt-4"><a href="requests.php" class="btn btn-outline-secondary"><?= te('requests_title') ?></a></div>
                </div>

            <?php else: ?>
                <div class="req-card">
                    <h3 class="mb-1"><i class="fas fa-hand-holding-medical text-danger me-2"></i><?= te('reqc_title') ?></h3>
                    <p class="text-secondary mb-4"><?= te('reqc_sub') ?></p>
                    <?php if ($errors): ?>
                        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
                    <?php endif; ?>
                    <form method="POST" action="request_create.php">
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="patient_name"><?= te('reqc_patient') ?> <span class="req">*</span></label>
                                <input type="text" class="form-control" id="patient_name" name="patient_name" maxlength="120" value="<?= e($old['patient_name']) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="blood_group"><?= te('reqc_group') ?> <span class="req">*</span></label>
                                <select class="form-select" id="blood_group" name="blood_group" required>
                                    <option value=""><?= te('opt_select') ?></option>
                                    <?php foreach ($bgList as $g): ?><option value="<?= e($g) ?>" <?= $old['blood_group']===$g?'selected':'' ?>><?= e($g) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="units"><?= te('reqc_units') ?></label>
                                <input type="number" class="form-control" id="units" name="units" min="1" max="10" value="<?= e($old['units'] ?: '1') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="hospital"><?= te('reqc_hospital') ?></label>
                                <input type="text" class="form-control" id="hospital" name="hospital" maxlength="160" value="<?= e($old['hospital']) ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="district"><?= te('reqc_district') ?></label>
                                <select class="form-select" id="district" name="district">
                                    <option value=""><?= te('opt_select') ?></option>
                                    <?php foreach ($districts as $d): $lbl=$lang==='bn'?$d['bn_name']:$d['name']; ?>
                                        <option value="<?= e($d['name']) ?>" data-id="<?= (int)$d['id'] ?>" <?= $old['district']===$d['name']?'selected':'' ?>><?= e($lbl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="upazila"><?= te('reqc_upazila') ?></label>
                                <select class="form-select" id="upazila" name="upazila" data-selected="<?= e($old['upazila']) ?>"><option value=""><?= te('opt_select') ?></option></select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="needed_by"><?= te('reqc_needed_by') ?></label>
                                <input type="date" class="form-control" id="needed_by" name="needed_by" min="<?= e($today) ?>" value="<?= e($old['needed_by']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="urgency"><?= te('reqc_urgency') ?></label>
                                <select class="form-select" id="urgency" name="urgency">
                                    <?php foreach (['normal','urgent','critical'] as $u): ?><option value="<?= $u ?>" <?= $old['urgency']===$u?'selected':'' ?>><?= te('req_urgency_'.$u) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="details"><?= te('reqc_details') ?></label>
                                <textarea class="form-control" id="details" name="details" rows="2" maxlength="1000"><?= e($old['details']) ?></textarea>
                            </div>

                            <?php if (!$loggedIn): ?>
                                <div class="col-12"><div class="alert alert-warning mb-0 py-2"><?= te('reqc_contact_note') ?></div></div>
                                <div class="col-md-6">
                                    <label class="form-label" for="contact_name"><?= te('reqc_contact_name') ?> <span class="req">*</span></label>
                                    <input type="text" class="form-control" id="contact_name" name="contact_name" maxlength="120" value="<?= e($old['contact_name']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="contact_phone"><?= te('reqc_contact_phone') ?> <span class="req">*</span></label>
                                    <input type="text" class="form-control" id="contact_phone" name="contact_phone" maxlength="11" pattern="01[3-9][0-9]{8}" value="<?= e($old['contact_phone']) ?>">
                                </div>
                            <?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-danger btn-lg mt-4"><i class="fas fa-paper-plane me-1"></i><?= te('reqc_submit') ?></button>
                    </form>
                </div>
            <?php endif; ?>

            </div></div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script nonce="<?= e(csp_nonce()) ?>">
    (function () {
        var district = document.getElementById('district');
        var upazila  = document.getElementById('upazila');
        if (!district || !upazila) return;

        var selected = upazila.getAttribute('data-selected') || '';
        var useBangla = <?= $lang === 'bn' ? 'true' : 'false' ?>;

        function loadUpazilas() {
            var opt = district.options[district.selectedIndex];
            var id  = opt ? opt.getAttribute('data-id') : '';

            upazila.innerHTML = '<option value=""><?= te('opt_select') ?></option>';
            if (!id) return;

            fetch('get_upazilas.php?district_id=' + encodeURIComponent(id))
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    (data.upazilas || []).forEach(function (u) {
                        var op = document.createElement('option');
                        op.value = u.name;
                        op.textContent = useBangla ? u.bn_name : u.name;
                        if (u.name === selected) op.selected = true;
                        upazila.appendChild(op);
                    });
                });
        }

        district.addEventListener('change', function () {
            selected = '';
            loadUpazilas();
        });
        if (district.value) loadUpazilas();
    })();
    </script>
</body>
</html>
