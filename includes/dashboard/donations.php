<?php
// Dashboard tab: donations. Included by dashboard.php, which sets every variable used here.
?>
<h4 class="mb-4"><?= te('donations_title') ?></h4>
<form method="POST" action="dashboard.php?tab=donations" class="row g-3 align-items-end mb-4">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_donation">
    <input type="hidden" name="donation_id" value="<?= $editRow?(int)$editRow['id']:0 ?>">
    <div class="col-md-3"><label class="form-label" for="donation_date"><?= te('donation_date') ?> <span class="req">*</span></label>
        <input type="date" class="form-control" id="donation_date" name="donation_date" max="<?= e($today) ?>" value="<?= e($editRow['donation_date']??'') ?>" required></div>
    <div class="col-md-4"><label class="form-label" for="location"><?= te('donation_location') ?></label>
        <input type="text" class="form-control" id="location" name="location" maxlength="160" value="<?= e($editRow['location']??'') ?>"></div>
    <div class="col-md-3"><label class="form-label" for="note"><?= te('donation_note') ?></label>
        <input type="text" class="form-control" id="note" name="note" maxlength="255" value="<?= e($editRow['note']??'') ?>"></div>
    <div class="col-md-2"><button class="btn btn-danger w-100"><i class="fas fa-plus me-1"></i><?= $editRow?te('action_save'):te('donation_add') ?></button></div>
</form>
<?php if (!$donations): ?><p class="text-secondary"><?= te('donations_none') ?></p><?php else: ?>
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th><?= te('donation_col_date') ?></th><th><?= te('donation_col_location') ?></th><th><?= te('donation_col_note') ?></th><th></th></tr></thead>
        <tbody><?php foreach ($donations as $dn): ?>
            <tr><td><?= e($dn['donation_date']) ?></td><td><?= e($dn['location']??'') ?></td><td><?= e($dn['note']??'') ?></td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-secondary" href="?tab=donations&edit=<?= (int)$dn['id'] ?>"><i class="fas fa-pen"></i></a>
                    <form method="POST" action="dashboard.php?tab=donations" class="d-inline" data-confirm="<?= te('donation_confirm_delete') ?>">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete_donation"><input type="hidden" name="donation_id" value="<?= (int)$dn['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                    </form>
                </td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
<?php endif; ?>
