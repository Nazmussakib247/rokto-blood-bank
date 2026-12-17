<?php
/**
 * Admin — blood request management. List, filter, change status, delete.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/requests.php';
require_admin();

expire_old_requests();

// ---------------------------------------------------------------------------
// Actions
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $rid    = (int)($_POST['request_id'] ?? 0);
    $req    = $rid > 0 ? row('SELECT * FROM blood_requests WHERE id = ?', [$rid]) : null;

    if (!$req) {
        flash('error', 'Request not found.');
        redirect('requests.php' . admin_qs());
    }

    if ($action === 'status') {
        $new = $_POST['status'] ?? '';
        if (!in_array($new, ['open', 'fulfilled', 'expired', 'cancelled'], true)) {
            flash('error', 'Invalid status.');
        } else {
            q('UPDATE blood_requests SET status = ? WHERE id = ?', [$new, $rid]);
            admin_log('request.status', 'request', $rid, $req['patient_name'] . ' → ' . $new);

            // Let the requester know their request was updated.
            if (!empty($req['requester_id'])) {
                notify((int)$req['requester_id'], 'request_status', [
                    'request_id'   => $rid,
                    'patient'      => $req['patient_name'],
                    'status'       => $new,
                ]);
            }
            flash('success', 'Request status updated to "' . $new . '".');
        }
    } elseif ($action === 'delete') {
        q('DELETE FROM blood_requests WHERE id = ?', [$rid]);
        admin_log('request.delete', 'request', $rid, $req['patient_name']);
        flash('success', 'Request deleted.');
    }
    redirect('requests.php' . admin_qs());
}

// ---------------------------------------------------------------------------
// Filters
// ---------------------------------------------------------------------------
$search    = trim($_GET['q']        ?? '');
$fGroup    = trim($_GET['group']    ?? '');
$fStatus   = trim($_GET['status']   ?? '');
$fUrgency  = trim($_GET['urgency']  ?? '');
$fDistrict = trim($_GET['district'] ?? '');
$page      = max(1, (int)($_GET['p'] ?? 1));
$perPage   = 25;
$offset    = ($page - 1) * $perPage;

$where  = '1=1';
$params = [];

if ($search !== '') {
    $where .= ' AND (br.patient_name LIKE ? OR br.hospital LIKE ? OR br.contact_name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if (validate_blood_group($fGroup))                                   { $where .= ' AND br.blood_group = ?'; $params[] = $fGroup; }
if (in_array($fStatus, ['open','fulfilled','expired','cancelled'], true)) { $where .= ' AND br.status = ?';  $params[] = $fStatus; }
if (in_array($fUrgency, ['normal','urgent','critical'], true))       { $where .= ' AND br.urgency = ?';     $params[] = $fUrgency; }
if ($fDistrict !== '')                                               { $where .= ' AND br.district = ?';    $params[] = $fDistrict; }

$total = (int)(row("SELECT COUNT(*) AS c FROM blood_requests br WHERE $where", $params)['c'] ?? 0);
$pages = (int)ceil($total / $perPage);

$requests = all(
    "SELECT br.*, u.name AS requester_name,
            (SELECT COUNT(*) FROM request_responses rr WHERE rr.request_id = br.id) AS response_count
     FROM blood_requests br
     LEFT JOIN users u ON u.id = br.requester_id
     WHERE $where
     ORDER BY FIELD(br.status,'open','fulfilled','expired','cancelled'), br.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

$districts   = all('SELECT DISTINCT district FROM blood_requests WHERE district IS NOT NULL AND district <> "" ORDER BY district ASC');
$bloodGroups = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];

$pageTitle = 'Blood Requests';
$navActive = 'requests';
include __DIR__ . '/_header.php';

$urgColor = ['normal'=>'secondary','urgent'=>'warning text-dark','critical'=>'danger'];
$stColor  = ['open'=>'success','fulfilled'=>'primary','expired'=>'secondary','cancelled'=>'dark'];
?>

<div class="filter-bar">
    <form method="GET" action="requests.php" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Search</label>
            <input type="text" name="q" class="form-control form-control-sm"
                   placeholder="Patient, hospital, contact" value="<?= e($search) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Blood Group</label>
            <select name="group" class="form-select form-select-sm">
                <option value="">All</option>
                <?php foreach ($bloodGroups as $g): ?>
                    <option value="<?= e($g) ?>" <?= $fGroup === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                <?php foreach (['open','fulfilled','expired','cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Urgency</label>
            <select name="urgency" class="form-select form-select-sm">
                <option value="">All</option>
                <?php foreach (['normal','urgent','critical'] as $u): ?>
                    <option value="<?= $u ?>" <?= $fUrgency === $u ? 'selected' : '' ?>><?= ucfirst($u) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1">
            <label class="form-label small mb-1">District</label>
            <select name="district" class="form-select form-select-sm">
                <option value="">All</option>
                <?php foreach ($districts as $d): ?>
                    <option value="<?= e($d['district']) ?>" <?= $fDistrict === $d['district'] ? 'selected' : '' ?>><?= e($d['district']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-sm btn-danger flex-grow-1"><i class="fas fa-filter me-1"></i>Filter</button>
            <a href="requests.php" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="section-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="fas fa-hand-holding-medical me-2 text-warning"></i><?= number_format($total) ?> request<?= $total === 1 ? '' : 's' ?></span>
        <a href="export.php?type=requests&<?= e(http_build_query(array_filter($_GET))) ?>" class="btn btn-sm btn-outline-success">
            <i class="fas fa-file-csv me-1"></i>Export CSV
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Patient</th><th>Group</th><th>Location</th><th>Contact</th>
                    <th>Needed</th><th>Urgency</th><th>Status</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($requests): foreach ($requests as $r): ?>
                <tr>
                    <td>
                        <div class="fw-semibold small"><?= e($r['patient_name']) ?></div>
                        <div class="text-secondary" style="font-size:.75rem;">
                            <?= (int)$r['units'] ?> unit<?= (int)$r['units'] === 1 ? '' : 's' ?>
                            <?php if ((int)$r['response_count'] > 0): ?>
                                · <span class="text-success"><?= (int)$r['response_count'] ?> offer<?= (int)$r['response_count'] === 1 ? '' : 's' ?></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><span class="badge bg-danger badge-group"><?= e($r['blood_group']) ?></span></td>
                    <td class="small text-secondary">
                        <?= e($r['district'] ?: '—') ?>
                        <?php if (!empty($r['hospital'])): ?><br><span style="font-size:.75rem;"><?= e($r['hospital']) ?></span><?php endif; ?>
                    </td>
                    <td class="small text-secondary">
                        <?= e($r['contact_name'] ?: ($r['requester_name'] ?: 'Guest')) ?><br>
                        <span style="font-size:.75rem;"><?= e($r['contact_phone'] ?: '—') ?></span>
                    </td>
                    <td class="small text-secondary"><?= e($r['needed_by'] ?: '—') ?></td>
                    <td><span class="badge badge-group bg-<?= $urgColor[$r['urgency']] ?? 'secondary' ?>"><?= e($r['urgency']) ?></span></td>
                    <td><span class="badge badge-group bg-<?= $stColor[$r['status']] ?? 'secondary' ?>"><?= e($r['status']) ?></span></td>
                    <td class="text-end" style="min-width:190px;">
                        <form method="POST" action="requests.php<?= e(admin_qs()) ?>" class="d-inline-flex gap-1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="action" value="status">
                            <select name="status" class="form-select form-select-sm py-0" style="width:105px;font-size:.75rem;"
                                    data-autosubmit>
                                <?php foreach (['open','fulfilled','expired','cancelled'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        <form method="POST" action="requests.php<?= e(admin_qs()) ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                            <button name="action" value="delete" class="btn btn-sm btn-outline-danger py-0 px-1"
                                    title="Delete"
                                    data-confirm="Delete the request for <?= e($r['patient_name']) ?>?"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8" class="text-center text-secondary py-4">No requests match these filters.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <div class="p-3 d-flex justify-content-between align-items-center">
            <span class="text-secondary small">Page <?= $page ?> of <?= $pages ?></span>
            <?= admin_pagination($page, $pages) ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>
