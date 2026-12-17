<?php
// Dashboard tab: requests. Included by dashboard.php, which sets every variable used here.
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?= te('tab_requests') ?></h4>
    <a href="request_create.php" class="btn btn-sm btn-danger"><i class="fas fa-plus me-1"></i><?= te('req_create_btn') ?></a>
</div>
<?php if (!$myRequests): ?><p class="text-secondary"><?= te('myreq_none') ?></p><?php else: ?>
    <div class="table-responsive"><table class="table align-middle">
        <tbody><?php foreach ($myRequests as $rq): $sc=$stClass[$rq['status']]??'secondary'; ?>
            <tr>
                <td><span class="badge bg-danger"><?= e($rq['blood_group']) ?></span></td>
                <td><strong><?= e($rq['patient_name']) ?></strong><br><span class="small text-secondary"><?= e($rq['district']?:'') ?><?= $rq['needed_by']?' · '.e($rq['needed_by']):'' ?></span></td>
                <td><span class="badge bg-<?= $sc ?>"><?= te('req_status_'.$rq['status']) ?></span></td>
                <td>
                    <?php if ((int)$rq['response_count'] > 0): ?>
                        <a href="request_view.php?id=<?= (int)$rq['id'] ?>" class="badge bg-success text-decoration-none">
                            <i class="fas fa-hand-holding-heart me-1"></i><?= (int)$rq['response_count'] ?>
                        </a>
                    <?php endif; ?>
                </td>
                <td class="text-end">
                    <a href="request_view.php?id=<?= (int)$rq['id'] ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-eye"></i>
                    </a>
                    <?php if ($rq['status']==='open'): ?>
                        <form method="POST" action="dashboard.php?tab=requests" class="d-inline"><?= csrf_field() ?>
                            <input type="hidden" name="action" value="mark_fulfilled"><input type="hidden" name="request_id" value="<?= (int)$rq['id'] ?>">
                            <button class="btn btn-sm btn-outline-primary"><?= te('myreq_mark_fulfilled') ?></button>
                        </form>
                        <form method="POST" action="dashboard.php?tab=requests" class="d-inline" data-confirm="<?= te('myreq_confirm_cancel') ?>"><?= csrf_field() ?>
                            <input type="hidden" name="action" value="cancel_request"><input type="hidden" name="request_id" value="<?= (int)$rq['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><?= te('myreq_cancel') ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
<?php endif; ?>
