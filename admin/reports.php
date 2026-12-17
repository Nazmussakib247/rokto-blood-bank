<?php
/**
 * Admin — user reports. Review, block the accused, resolve, delete.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $rid    = (int)($_POST['report_id'] ?? 0);
    $rep    = $rid > 0 ? row('SELECT * FROM reports WHERE id = ?', [$rid]) : null;

    if (!$rep) {
        flash('error', 'Report not found.');
        redirect('reports.php' . admin_qs());
    }

    switch ($action) {
        case 'block_user':
            $target = (int)$rep['reported_user_id'];
            if ($target === (int)current_user_id()) {
                flash('error', 'You cannot block your own account.');
                break;
            }
            q('UPDATE users SET is_blocked = 1 WHERE id = ?', [$target]);
            q('UPDATE reports SET status = \'resolved\' WHERE id = ?', [$rid]);
            admin_log('report.block_user', 'user', $target, 'via report #' . $rid);
            flash('success', 'Reported user blocked and report resolved.');
            break;

        case 'resolve':
            q('UPDATE reports SET status = \'resolved\' WHERE id = ?', [$rid]);
            admin_log('report.resolve', 'report', $rid);
            flash('success', 'Report marked resolved.');
            break;

        case 'reopen':
            q('UPDATE reports SET status = \'open\' WHERE id = ?', [$rid]);
            admin_log('report.reopen', 'report', $rid);
            flash('success', 'Report reopened.');
            break;

        case 'delete':
            q('DELETE FROM reports WHERE id = ?', [$rid]);
            admin_log('report.delete', 'report', $rid);
            flash('success', 'Report deleted.');
            break;
    }
    redirect('reports.php' . admin_qs());
}

$fStatus = trim($_GET['status'] ?? '');
$page    = max(1, (int)($_GET['p'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

$where  = '1=1';
$params = [];
if (in_array($fStatus, ['open', 'resolved'], true)) {
    $where .= ' AND r.status = ?';
    $params[] = $fStatus;
}

$total = (int)(row("SELECT COUNT(*) AS c FROM reports r WHERE $where", $params)['c'] ?? 0);
$pages = (int)ceil($total / $perPage);

$reports = all(
    "SELECT r.*,
            reporter.name  AS reporter_name,  reporter.email AS reporter_email,
            accused.name   AS accused_name,   accused.email  AS accused_email,
            accused.is_blocked AS accused_blocked,
            (SELECT COUNT(*) FROM reports r2 WHERE r2.reported_user_id = r.reported_user_id) AS total_reports
     FROM reports r
     LEFT JOIN users reporter ON reporter.id = r.reporter_id
     LEFT JOIN users accused  ON accused.id  = r.reported_user_id
     WHERE $where
     ORDER BY FIELD(r.status,'open','resolved'), r.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

$pageTitle = 'Reports';
$navActive = 'reports';
include __DIR__ . '/_header.php';
?>

<div class="filter-bar">
    <form method="GET" action="reports.php" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="open"     <?= $fStatus==='open'?'selected':'' ?>>Open</option>
                <option value="resolved" <?= $fStatus==='resolved'?'selected':'' ?>>Resolved</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-sm btn-danger"><i class="fas fa-filter me-1"></i>Filter</button>
            <a href="reports.php" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="section-card">
    <div class="card-header">
        <i class="fas fa-flag me-2 text-danger"></i><?= number_format($total) ?> report<?= $total === 1 ? '' : 's' ?>
    </div>
    <div class="p-3">
        <?php if ($reports): foreach ($reports as $r): ?>
            <div class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                    <div>
                        <div class="fw-semibold">
                            Report against <?= e($r['accused_name'] ?? 'deleted user') ?>
                            <span class="badge badge-group bg-<?= $r['status']==='open'?'warning text-dark':'success' ?> ms-1">
                                <?= e($r['status']) ?>
                            </span>
                            <?php if ((int)$r['accused_blocked'] === 1): ?>
                                <span class="badge badge-group bg-dark ms-1">already blocked</span>
                            <?php endif; ?>
                            <?php if ((int)$r['total_reports'] > 1): ?>
                                <span class="badge badge-group bg-danger ms-1"><?= (int)$r['total_reports'] ?> total reports</span>
                            <?php endif; ?>
                        </div>
                        <div class="small text-secondary">
                            Accused: <?= e($r['accused_email'] ?? '—') ?> ·
                            Reported by: <?= e($r['reporter_name'] ?? 'anonymous') ?> ·
                            <?= e(substr((string)$r['created_at'], 0, 16)) ?>
                        </div>
                    </div>
                    <div class="d-flex gap-1">
                        <form method="POST" action="reports.php<?= e(admin_qs()) ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
                            <?php if ((int)$r['accused_blocked'] !== 1 && !empty($r['accused_name'])): ?>
                                <button name="action" value="block_user" class="btn btn-sm btn-outline-warning py-0 px-2"
                                        title="Block the reported user"
                                        data-confirm="Block <?= e($r['accused_name']) ?> and resolve this report?">
                                    <i class="fas fa-ban"></i> Block
                                </button>
                            <?php endif; ?>
                            <?php if ($r['status'] === 'open'): ?>
                                <button name="action" value="resolve" class="btn btn-sm btn-outline-success py-0 px-2"
                                        title="Dismiss / resolve"><i class="fas fa-check"></i></button>
                            <?php else: ?>
                                <button name="action" value="reopen" class="btn btn-sm btn-outline-warning py-0 px-2"
                                        title="Reopen"><i class="fas fa-rotate-left"></i></button>
                            <?php endif; ?>
                            <button name="action" value="delete" class="btn btn-sm btn-outline-danger py-0 px-2"
                                    title="Delete" data-confirm="Delete this report?"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </div>
                <div class="bg-light rounded p-2">
                    <div class="small text-secondary mb-1">Reason given:</div>
                    <div class="small" style="white-space:pre-wrap;"><?= e($r['reason']) ?></div>
                </div>
            </div>
        <?php endforeach; else: ?>
            <p class="text-secondary text-center py-4 mb-0">No reports match these filters.</p>
        <?php endif; ?>
    </div>
    <?php if ($pages > 1): ?>
        <div class="p-3 d-flex justify-content-between align-items-center border-top">
            <span class="text-secondary small">Page <?= $page ?> of <?= $pages ?></span>
            <?= admin_pagination($page, $pages) ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>
