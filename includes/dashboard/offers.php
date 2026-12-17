<?php
// Dashboard tab: offers. Included by dashboard.php, which sets every variable used here.
?>
<h4 class="mb-4"><?= te('tab_my_offers') ?></h4>
<?php if (!$myOffers): ?>
    <p class="text-secondary"><?= te('my_offers_none') ?></p>
    <a href="requests.php" class="btn btn-sm btn-danger"><i class="fas fa-search me-1"></i><?= te('requests_title') ?></a>
<?php else: ?>
    <?php $respCls = ['offered'=>'warning','accepted'=>'info','declined'=>'secondary','donated'=>'success']; ?>
    <div class="table-responsive"><table class="table align-middle">
        <tbody>
        <?php foreach ($myOffers as $o): ?>
            <tr>
                <td><span class="badge bg-danger"><?= e($o['blood_group']) ?></span></td>
                <td>
                    <strong><?= e($o['patient_name']) ?></strong><br>
                    <span class="small text-secondary">
                        <?= e(implode(' · ', array_filter([$o['hospital'], $o['district'], $o['needed_by']]))) ?>
                    </span>
                </td>
                <td><span class="badge bg-<?= $respCls[$o['status']] ?? 'secondary' ?>"><?= te('resp_status_'.$o['status']) ?></span></td>
                <td><span class="badge bg-<?= $stClass[$o['request_status']] ?? 'secondary' ?>"><?= te('req_status_'.$o['request_status']) ?></span></td>
                <td class="text-end">
                    <a href="request_view.php?id=<?= (int)$o['request_id'] ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-eye"></i>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
