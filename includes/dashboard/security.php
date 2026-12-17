<?php
// Dashboard tab: security. Included by dashboard.php, which sets every variable used here.
?>
<h4 class="mb-4"><?= te('tab_security') ?></h4>

<!-- Change password -->
<div class="mb-5">
    <h6 class="fw-semibold mb-1"><i class="fas fa-key me-2 text-danger"></i><?= te('pw_change_title') ?></h6>
    <p class="text-secondary small mb-3"><?= te('pw_change_sub') ?></p>
    <form method="POST" action="dashboard.php?tab=security" class="row g-3" style="max-width:520px;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="col-12">
            <label class="form-label" for="s_current"><?= te('pw_current') ?> <span class="req">*</span></label>
            <input type="password" class="form-control" id="s_current" name="current_password" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="s_new"><?= te('pw_new') ?> <span class="req">*</span></label>
            <input type="password" class="form-control" id="s_new" name="new_password" minlength="8" required>
            <div class="form-text"><?= te('reg_password_hint') ?></div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="s_confirm"><?= te('pw_confirm') ?> <span class="req">*</span></label>
            <input type="password" class="form-control" id="s_confirm" name="confirm_password" minlength="8" required>
        </div>
        <div class="col-12">
            <button class="btn btn-danger"><i class="fas fa-key me-1"></i><?= te('pw_submit') ?></button>
        </div>
    </form>
</div>

<!-- Danger zone -->
<div class="border border-danger rounded p-3" style="max-width:520px;">
    <h6 class="fw-semibold text-danger mb-1">
        <i class="fas fa-triangle-exclamation me-2"></i><?= te('danger_zone') ?>
    </h6>
    <p class="text-secondary small mb-3"><?= te('delete_account_warning') ?></p>
    <?php if ($user['role'] === 'admin'): ?>
        <div class="alert alert-warning small mb-0"><?= te('err_delete_admin') ?></div>
    <?php else: ?>
        <details>
            <summary class="text-danger small fw-semibold" style="cursor:pointer;">
                <?= te('delete_account_reveal') ?>
            </summary>
            <form method="POST" action="dashboard.php?tab=security" class="mt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_account">
                <div class="mb-2">
                    <label class="form-label small" for="d_pw"><?= te('pw_current') ?> <span class="req">*</span></label>
                    <input type="password" class="form-control form-control-sm" id="d_pw" name="delete_password" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small" for="d_confirm"><?= te('delete_type_delete') ?></label>
                    <input type="text" class="form-control form-control-sm" id="d_confirm"
                           name="delete_confirm" placeholder="DELETE" required>
                </div>
                <button class="btn btn-danger btn-sm"
                        data-confirm="<?= te('delete_account_confirm') ?>">
                    <i class="fas fa-trash me-1"></i><?= te('delete_account_submit') ?>
                </button>
            </form>
        </details>
    <?php endif; ?>
</div>
