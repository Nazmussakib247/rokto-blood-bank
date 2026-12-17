<?php
// Dashboard tab: profile. Included by dashboard.php, which sets every variable used here.
?>
<h4 class="mb-4"><?= te('profile_title') ?></h4>

<!-- Profile photo -->
<div class="d-flex align-items-center gap-3 flex-wrap mb-4 pb-4 border-bottom">
    <?php $avUrl = avatar_url($user['avatar'] ?? null); ?>
    <?php if ($avUrl): ?>
        <img src="<?= e($avUrl) ?>" alt="" loading="lazy" decoding="async" class="rounded-circle"
             style="width:96px;height:96px;object-fit:cover;border:3px solid #dc3545;">
    <?php else: ?>
        <div class="rounded-circle d-flex align-items-center justify-content-center"
             style="width:96px;height:96px;background:#dc354520;color:#dc3545;font-size:2rem;font-weight:600;">
            <?= e(mb_strtoupper(mb_substr((string)$user['name'], 0, 1))) ?>
        </div>
    <?php endif; ?>
    <div class="flex-grow-1">
        <div class="fw-semibold mb-1"><?= te('avatar_title') ?></div>
        <div class="text-secondary small mb-2"><?= te('avatar_hint') ?></div>
        <form method="POST" action="dashboard.php?tab=profile" enctype="multipart/form-data"
              class="d-flex gap-2 flex-wrap align-items-center">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="avatar">
            <input type="file" name="avatar" class="form-control form-control-sm"
                   accept="image/jpeg,image/png,image/webp" style="max-width:280px;" required>
            <button class="btn btn-sm btn-danger"><i class="fas fa-upload me-1"></i><?= te('avatar_upload') ?></button>
        </form>
        <?php if ($avUrl): ?>
            <form method="POST" action="dashboard.php?tab=profile" class="mt-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="avatar_remove">
                <button class="btn btn-sm btn-outline-secondary"
                        data-confirm="<?= te('avatar_confirm_remove') ?>">
                    <i class="fas fa-trash me-1"></i><?= te('avatar_remove') ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<form method="POST" action="dashboard.php?tab=profile">
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="p_name"><?= te('reg_name') ?> <span class="req">*</span></label><input type="text" class="form-control" id="p_name" name="name" maxlength="120" value="<?= e($user['name']) ?>" required></div>
        <div class="col-md-6"><label class="form-label" for="p_email"><?= te('reg_email') ?> <span class="req">*</span></label><input type="email" class="form-control" id="p_email" name="email" maxlength="190" value="<?= e($user['email']) ?>" required></div>
        <div class="col-md-6"><label class="form-label" for="p_curpw"><?= te('profile_email_password') ?></label><input type="password" class="form-control" id="p_curpw" name="current_password" autocomplete="current-password"><div class="form-text"><?= te('profile_email_password_hint') ?></div></div>
        <div class="col-md-6"><label class="form-label" for="p_phone"><?= te('reg_phone') ?> <span class="req">*</span></label><input type="text" class="form-control" id="p_phone" name="phone" maxlength="11" pattern="01[3-9][0-9]{8}" value="<?= e($user['phone']) ?>" required></div>
        <div class="col-md-3"><label class="form-label" for="p_gender"><?= te('reg_gender') ?> <span class="req">*</span></label><select class="form-select" id="p_gender" name="gender" required><?php foreach (['male','female','other'] as $g): ?><option value="<?= $g ?>" <?= $user['gender']===$g?'selected':'' ?>><?= te('gender_'.$g) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label" for="p_dob"><?= te('reg_dob') ?> <span class="req">*</span></label><input type="date" class="form-control" id="p_dob" name="date_of_birth" value="<?= e($user['date_of_birth']) ?>" required></div>
        <div class="col-md-3"><label class="form-label" for="p_bg"><?= te('reg_blood_group') ?> <span class="req">*</span></label><select class="form-select" id="p_bg" name="blood_group" required><?php foreach ($bgList as $g): ?><option value="<?= e($g) ?>" <?= $user['blood_group']===$g?'selected':'' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label class="form-label" for="p_district"><?= te('reg_district') ?> <span class="req">*</span></label><select class="form-select" id="p_district" name="district" required><option value=""><?= te('opt_select') ?></option><?php foreach ($districts as $d): $lbl=$lang==='bn'?$d['bn_name']:$d['name']; ?><option value="<?= e($d['name']) ?>" data-id="<?= (int)$d['id'] ?>" <?= $user['district']===$d['name']?'selected':'' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label class="form-label" for="p_upazila"><?= te('reg_upazila') ?></label><select class="form-select" id="p_upazila" name="upazila" data-selected="<?= e($user['upazila']??'') ?>"><option value=""><?= te('opt_select') ?></option></select></div>
        <div class="col-md-6"><label class="form-label" for="p_union"><?= te('reg_union') ?></label><select class="form-select" id="p_union" name="union_name" data-selected="<?= e($user['union_name']??'') ?>"><option value=""><?= te('opt_select') ?></option></select></div>
        <div class="col-md-6"><label class="form-label" for="p_ward"><?= te('reg_ward') ?></label><select class="form-select" id="p_ward" name="ward_no" data-selected="<?= e($user['ward_no']??'') ?>"><option value=""><?= te('opt_select') ?></option></select></div>
        <div class="col-12"><label class="form-label" for="p_address"><?= te('reg_address') ?></label><input type="text" class="form-control" id="p_address" name="address" maxlength="255" value="<?= e($user['address']??'') ?>"></div>
    </div>
    <button class="btn btn-danger mt-4"><i class="fas fa-save me-1"></i><?= te('action_save') ?></button>
</form>
