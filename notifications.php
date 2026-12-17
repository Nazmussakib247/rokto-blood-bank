<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notifications.php';
require_login();
$active = '';
$uid = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (($_POST['action'] ?? '') === 'mark_read') {
        mark_all_read((int)$uid);
    }
    redirect('notifications.php');
}

$items = list_notifications((int)$uid);

/** Render a notification's message from its type + payload. */
function notif_message(array $n): string {
    $p = json_decode($n['payload'] ?? '[]', true) ?: [];
    switch ($n['type']) {
        case 'request_match':
            return t('notif_request_match', [
                'group'    => $p['blood_group'] ?? '',
                'district' => $p['district'] ?? '',
            ]);
        case 'request_response':
            return t('notif_request_response', ['patient' => $p['patient'] ?? '']);
        case 'response_status':
            return t('notif_response_status', [
                'patient' => $p['patient'] ?? '',
                'status'  => t('resp_status_' . ($p['status'] ?? '')),
            ]);
        case 'request_status':
            return t('notif_request_status', [
                'patient' => $p['patient'] ?? ($p['patient_name'] ?? ''), // older rows used patient_name
                'status'  => t('req_status_' . ($p['status'] ?? '')),
            ]);
        default:
            return t('notif_generic');
    }
}
function notif_link(array $n): ?string {
    $p = json_decode($n['payload'] ?? '[]', true) ?: [];
    // Every current type carries the request id, so open that request.
    if (!empty($p['request_id'])) {
        return 'request_view.php?id=' . (int)$p['request_id'];
    }
    return null;
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php $pageCss = 'notifications'; include __DIR__ . '/includes/page_head.php'; ?>
    <title><?= te('notif_title') ?> - <?= te('brand') ?></title>
</head>
<body>
    <?php include 'head.php'; ?>
    <section class="n-section">
        <div class="container">
            <div class="row justify-content-center"><div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="mb-0"><i class="fas fa-bell text-danger me-2"></i><?= te('notif_title') ?></h3>
                    <?php if ($items): ?>
                    <form method="POST" action="notifications.php"><?= csrf_field() ?>
                        <input type="hidden" name="action" value="mark_read">
                        <button class="btn btn-sm btn-outline-secondary"><?= te('notif_mark_read') ?></button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php if (!$items): ?>
                    <div class="alert alert-info"><?= te('notif_none') ?></div>
                <?php else: ?>
                    <div class="list-group n-card">
                        <?php foreach ($items as $n): $lnk = notif_link($n); ?>
                            <?php $tag = $lnk ? 'a' : 'div'; $href = $lnk ? ' href="'.e($lnk).'"' : ''; ?>
                            <<?= $tag ?><?= $href ?> class="list-group-item list-group-item-action d-flex justify-content-between align-items-start <?= (int)$n['is_read']===0?'list-group-item-warning':'' ?>">
                                <span><i class="fas fa-droplet me-2 text-danger"></i><?= e(notif_message($n)) ?></span>
                                <?php if ((int)$n['is_read']===0): ?><span class="badge bg-danger rounded-pill">&nbsp;</span><?php endif; ?>
                            </<?= $tag ?>>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div></div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
