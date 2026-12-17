<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/otp.php';
require_guest();
$active = 'donate';

$errors = [];
$old = [
    'name' => '', 'email' => '', 'phone' => '', 'gender' => '',
    'date_of_birth' => '', 'blood_group' => '', 'district' => '',
    'upazila' => '', 'union_name' => '', 'ward_no' => '', 'address' => '',
    'last_donation_date' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (!rate_limit('register', 3, 3600)) {
        $errors[] = t('reg_ratelimited');
    } else {
        foreach ($old as $k => $_) {
            $old[$k] = trim($_POST[$k] ?? '');
        }
        $password = (string)($_POST['password'] ?? '');
        $bloodGroups = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
        $today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');

        if ($old['name'] === '')                         $errors['name'] = t('err_name');
        if (!validate_email($old['email']))              $errors['email'] = t('err_email_invalid');
        if (!validate_bd_phone($old['phone']))           $errors['phone'] = t('err_phone_invalid');
        if (strlen($password) < 8)                       $errors['password'] = t('err_password_short');
        if (!in_array($old['gender'], ['male','female','other'], true)) $errors['gender'] = t('err_gender');
        if (!in_array($old['blood_group'], $bloodGroups, true)) $errors['blood_group'] = t('err_blood_group');
        if ($old['district'] === '' || !row('SELECT id FROM districts WHERE name = ?', [$old['district']]))
                                                         $errors['district'] = t('err_district');

        // DOB 18–60
        $dobValid = false;
        if ($old['date_of_birth'] !== '') {
            $dob = DateTime::createFromFormat('Y-m-d', $old['date_of_birth']);
            if ($dob && $dob->format('Y-m-d') === $old['date_of_birth']) {
                $age = (int)$dob->diff(new DateTime($today))->y;
                if ($age >= 18 && $age <= 60) { $dobValid = true; }
                else { $errors['date_of_birth'] = t('err_dob_range'); }
            } else { $errors['date_of_birth'] = t('err_dob'); }
        } else {
            $errors['date_of_birth'] = t('err_dob');
        }

        // Optional last donation date ≤ today
        if ($old['last_donation_date'] !== '') {
            $ld = DateTime::createFromFormat('Y-m-d', $old['last_donation_date']);
            if (!$ld || $ld->format('Y-m-d') !== $old['last_donation_date']) {
                $errors['last_donation_date'] = t('err_last_donation_future');
            } elseif ($old['last_donation_date'] > $today) {
                $errors['last_donation_date'] = t('err_last_donation_future');
            }
        }

        // Uniqueness
        if (!isset($errors['email']) && row('SELECT id FROM users WHERE email = ?', [$old['email']])) {
            $errors['email'] = t('err_email_taken');
        }
        if (!isset($errors['phone']) && row('SELECT id FROM users WHERE phone = ?', [$old['phone']])) {
            $errors['phone'] = t('err_phone_taken');
        }

        if (!$errors) {
            $wardNoVal = ($old['ward_no'] !== '' && ctype_digit($old['ward_no']))
                ? (int)$old['ward_no'] : null;
            $uid = (int)insert(
                'INSERT INTO users (role, name, email, phone, password_hash, gender, date_of_birth,
                    blood_group, district, upazila, union_name, ward_no, address, last_donation_date)
                 VALUES (\'donor\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $old['name'], $old['email'], $old['phone'],
                    password_hash($password, PASSWORD_BCRYPT),
                    $old['gender'], $old['date_of_birth'], $old['blood_group'],
                    $old['district'], ($old['upazila'] ?: null),
                    ($old['union_name'] ?: null), $wardNoVal,
                    ($old['address'] ?: null), ($old['last_donation_date'] ?: null),
                ]
            );
            login_user($uid);
            otp_issue($uid, $old['email'], 'verify');
            flash('success', t('reg_success'));
            redirect('verify_email.php');
        }
    }
}

$districts = all('SELECT id, name, bn_name FROM districts ORDER BY name ASC');
$lang = current_lang();
$bg = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
$todayStr = gmdate('Y-m-d');
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    $metaTitle       = t('register_title');
    $metaDescription = t('meta_desc_register');
    include __DIR__ . '/includes/page_head.php';
    ?>
</head>
<body>
    <?php include 'head.php'; ?>
    <section class="auth-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="auth-card">
                        <h2 class="mb-1"><i class="fas fa-user-plus text-danger me-2"></i><?= te('register_title') ?></h2>
                        <p class="text-secondary mb-4"><?= te('register_sub') ?></p>

                        <?php if ($errors): ?>
                            <div class="alert alert-danger"><ul class="mb-0">
                                <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
                            </ul></div>
                        <?php endif; ?>

                        <form method="POST" action="register.php" novalidate>
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="name"><?= te('reg_name') ?> <span class="req">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" maxlength="120" value="<?= e($old['name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="email"><?= te('reg_email') ?> <span class="req">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" maxlength="190" value="<?= e($old['email']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="phone"><?= te('reg_phone') ?> <span class="req">*</span></label>
                                    <input type="text" class="form-control" id="phone" name="phone" maxlength="11" pattern="01[3-9][0-9]{8}" placeholder="01712345678" value="<?= e($old['phone']) ?>" required>
                                    <div class="form-text"><?= te('reg_phone_hint') ?></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="password"><?= te('reg_password') ?> <span class="req">*</span></label>
                                    <input type="password" class="form-control" id="password" name="password" minlength="8" required autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false">
                                    <div class="form-text"><?= te('reg_password_hint') ?></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="gender"><?= te('reg_gender') ?> <span class="req">*</span></label>
                                    <select class="form-select" id="gender" name="gender" required>
                                        <option value=""><?= te('opt_select') ?></option>
                                        <option value="male"   <?= $old['gender']==='male'?'selected':'' ?>><?= te('gender_male') ?></option>
                                        <option value="female" <?= $old['gender']==='female'?'selected':'' ?>><?= te('gender_female') ?></option>
                                        <option value="other"  <?= $old['gender']==='other'?'selected':'' ?>><?= te('gender_other') ?></option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="date_of_birth"><?= te('reg_dob') ?> <span class="req">*</span></label>
                                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="<?= e($old['date_of_birth']) ?>" required>
                                    <div class="form-text"><?= te('reg_dob_hint') ?></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="blood_group"><?= te('reg_blood_group') ?> <span class="req">*</span></label>
                                    <select class="form-select" id="blood_group" name="blood_group" required>
                                        <option value=""><?= te('opt_select') ?></option>
                                        <?php foreach ($bg as $g): ?>
                                            <option value="<?= e($g) ?>" <?= $old['blood_group']===$g?'selected':'' ?>><?= e($g) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="district"><?= te('reg_district') ?> <span class="req">*</span></label>
                                    <select class="form-select" id="district" name="district" required>
                                        <option value=""><?= te('opt_select') ?></option>
                                        <?php foreach ($districts as $d): $label = $lang==='bn' ? $d['bn_name'] : $d['name']; ?>
                                            <option value="<?= e($d['name']) ?>" data-id="<?= (int)$d['id'] ?>" <?= $old['district']===$d['name']?'selected':'' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="upazila"><?= te('reg_upazila') ?></label>
                                    <select class="form-select" id="upazila" name="upazila" data-selected="<?= e($old['upazila']) ?>">
                                        <option value=""><?= te('opt_select') ?></option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="union_name"><?= te('reg_union') ?></label>
                                    <select class="form-select" id="union_name" name="union_name" data-selected="<?= e($old['union_name']) ?>">
                                        <option value=""><?= te('opt_select') ?></option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="ward_no"><?= te('reg_ward') ?></label>
                                    <select class="form-select" id="ward_no" name="ward_no" data-selected="<?= e($old['ward_no']) ?>">
                                        <option value=""><?= te('opt_select') ?></option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="address"><?= te('reg_address') ?></label>
                                    <input type="text" class="form-control" id="address" name="address" maxlength="255" value="<?= e($old['address']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="last_donation_date"><?= te('reg_last_donation') ?> <span class="text-secondary small"><?= te('label_optional') ?></span></label>
                                    <input type="date" class="form-control" id="last_donation_date" name="last_donation_date" max="<?= e($todayStr) ?>" value="<?= e($old['last_donation_date']) ?>">
                                    <div class="form-text"><?= te('reg_last_donation_hint') ?></div>
                                </div>
                            </div>

                            <div class="mt-4 d-flex align-items-center gap-3">
                                <button type="submit" class="btn btn-danger btn-lg"><i class="fas fa-user-plus me-2"></i><?= te('reg_submit') ?></button>
                                <span class="text-secondary"><?= te('reg_have_account') ?> <a href="login.php"><?= te('nav_login') ?></a></span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script nonce="<?= e(csp_nonce()) ?>">
    (function () {
        var district   = document.getElementById('district');
        var upazila    = document.getElementById('upazila');
        var unionSel   = document.getElementById('union_name');
        var wardSel    = document.getElementById('ward_no');
        var preUpazila = upazila.getAttribute('data-selected') || '';
        var preUnion   = unionSel.getAttribute('data-selected') || '';
        var preWard    = wardSel.getAttribute('data-selected') || '';
        var isBn       = <?= $lang === 'bn' ? 'true' : 'false' ?>;

        function blank(el, keepFirst) {
            el.innerHTML = '<option value=""><?= te('opt_select') ?></option>';
        }

        function loadUpazilas() {
            var opt = district.options[district.selectedIndex];
            var id  = opt ? opt.getAttribute('data-id') : '';
            blank(upazila); blank(unionSel); blank(wardSel);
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
            var opt = upazila.options[upazila.selectedIndex];
            var id  = opt ? opt.getAttribute('data-id') : '';
            blank(unionSel); blank(wardSel);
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
            var opt = unionSel.options[unionSel.selectedIndex];
            var id  = opt ? opt.getAttribute('data-id') : '';
            blank(wardSel);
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
        unionSel.addEventListener('change', function () { preWard=''; loadWards(); });

        if (district.value) loadUpazilas();
    })();
    </script>
</body>
</html>
