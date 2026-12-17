<?php
// Dashboard tab: privacy. Included by dashboard.php, which sets every variable used here.
?>
<h4 class="mb-4"><?= te('privacy_title') ?></h4>
<form method="POST" action="dashboard.php?tab=privacy">
    <?= csrf_field() ?><input type="hidden" name="action" value="privacy">
    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="show_phone" name="show_phone" <?= (int)$user['show_phone']===1?'checked':'' ?>><label class="form-check-label fw-semibold" for="show_phone"><?= te('privacy_show_phone') ?></label><div class="form-text"><?= te('privacy_show_phone_help') ?></div></div>
    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="show_address" name="show_address" <?= (int)$user['show_address']===1?'checked':'' ?>><label class="form-check-label fw-semibold" for="show_address"><?= te('privacy_show_address') ?></label><div class="form-text"><?= te('privacy_show_address_help') ?></div></div>
    <hr>
    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="is_available" name="is_available" <?= (int)$user['is_available']===1?'checked':'' ?>><label class="form-check-label fw-semibold" for="is_available"><?= te('privacy_available') ?></label><div class="form-text"><?= te('privacy_available_help') ?></div></div>
    <button class="btn btn-danger mt-3"><i class="fas fa-save me-1"></i><?= te('action_save') ?></button>
</form>
