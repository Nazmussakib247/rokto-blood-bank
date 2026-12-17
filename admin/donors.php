<?php
/**
 * Admin — donor management. List, search, filter, block/unblock, verify, delete.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/eligibility.php';
require_admin();

// ---------------------------------------------------------------------------
// Actions
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);
    $target = $userId > 0 ? row('SELECT * FROM users WHERE id = ?', [$userId]) : null;

    if (!$target) {
        flash('error', 'User not found.');
        redirect('donors.php' . admin_qs());
    }
    if ((int)$target['id'] === (int)current_user_id()) {
        flash('error', 'You cannot perform this action on your own account.');
        redirect('donors.php' . admin_qs());
    }
    // One admin can't lock out or delete another admin from this page.
    if ($target['role'] === 'admin' && in_array($action, ['block', 'delete'], true)) {
        flash('error', 'Admin accounts cannot be blocked or deleted here.');
        redirect('donors.php' . admin_qs());
    }

    switch ($action) {
        case 'block':
            q('UPDATE users SET is_blocked = 1 WHERE id = ?', [$userId]);
            admin_log('user.block', 'user', $userId, $target['name']);
            flash('success', 'User blocked: ' . $target['name']);
            break;

        case 'unblock':
            q('UPDATE users SET is_blocked = 0 WHERE id = ?', [$userId]);
            admin_log('user.unblock', 'user', $userId, $target['name']);
            flash('success', 'User unblocked: ' . $target['name']);
            break;

        case 'verify':
            q('UPDATE users SET email_verified_at = UTC_TIMESTAMP() WHERE id = ? AND email_verified_at IS NULL', [$userId]);
            admin_log('user.verify', 'user', $userId, $target['name']);
            flash('success', 'User marked as verified: ' . $target['name']);
            break;

        case 'delete':
            q('DELETE FROM users WHERE id = ?', [$userId]);
            admin_log('user.delete', 'user', $userId, $target['name'] . ' <' . $target['email'] . '>');
            flash('success', 'User deleted: ' . $target['name']);
            break;

        default:
            flash('error', 'Unknown action.');
    }
    redirect('donors.php' . admin_qs());
}

// ---------------------------------------------------------------------------
// Filters
// ---------------------------------------------------------------------------
$search   = trim($_GET['q']        ?? '');
$fGroup   = trim($_GET['group']    ?? '');
$fDistrict= trim($_GET['district'] ?? '');
$fStatus  = trim($_GET['status']   ?? '');
$fRole    = trim($_GET['role']     ?? '');
$page     = max(1, (int)($_GET['p'] ?? 1));
$perPage  = 25;
$offset   = ($page - 1) * $perPage;

$where  = '1=1';
$params = [];

if ($search !== '') {
    $where .= ' AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if (validate_blood_group($fGroup)) {
    $where .= ' AND blood_group = ?';
    $params[] = $fGroup;
}
if ($fDistrict !== '') {
    $where .= ' AND district = ?';
    $params[] = $fDistrict;
}
if (in_array($fRole, ['donor', 'admin'], true)) {
    $where .= ' AND role = ?';
    $params[] = $fRole;
}
switch ($fStatus) {
    case 'verified':   $where .= ' AND email_verified_at IS NOT NULL'; break;
    case 'unverified': $where .= ' AND email_verified_at IS NULL';     break;
    case 'blocked':    $where .= ' AND is_blocked = 1';                break;
    case 'available':  $where .= ' AND is_available = 1';              break;
}

$total = (int)(row("SELECT COUNT(*) AS c FROM users WHERE $where", $params)['c'] ?? 0);
$pages = (int)ceil($total / $perPage);

$donors = all(
    "SELECT * FROM users WHERE $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset",
    $params
);

$districts   = all('SELECT DISTINCT district FROM users WHERE district IS NOT NULL AND district <> "" ORDER BY district ASC');
$bloodGroups = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];

$pageTitle = 'Donors';
$navActive = 'donors';
include __DIR__ . '/_header.php';
?>

<div class="filter-bar">
    <form method="GET" action="donors.php" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Search</label>
            <input type="text" name="q" class="form-control form-control-sm"
                   placeholder="Name, email, or phone" value="<?= e($search) ?>">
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
            <label class="form-label small mb-1">District</label>
            <select name="district" class="form-select form-select-sm">
                <option value="">All</option>
                <?php foreach ($districts as $d): ?>
                    <option value="<?= e($d['district']) ?>" <?= $fDistrict === $d['district'] ? 'selected' : '' ?>><?= e($d['district']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="verified"   <?= $fStatus==='verified'?'selected':'' ?>>Verified</option>
                <option value="unverified" <?= $fStatus==='unverified'?'selected':'' ?>>Unverified</option>
                <option value="blocked"    <?= $fStatus==='blocked'?'selected':'' ?>>Blocked</option>
                <option value="available"  <?= $fStatus==='available'?'selected':'' ?>>Available</option>
            </select>
        </div>
        <div class="col-md-1">
            <label class="form-label small mb-1">Role</label>
            <select name="role" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="donor" <?= $fRole==='donor'?'selected':'' ?>>Donor</option>
                <option value="admin" <?= $fRole==='admin'?'selected':'' ?>>Admin</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-sm btn-danger flex-grow-1"><i class="fas fa-filter me-1"></i>Filter</button>
            <a href="donors.php" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="section-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="fas fa-users me-2 text-danger"></i><?= number_format($total) ?> user<?= $total === 1 ? '' : 's' ?> found</span>
        <a href="export.php?type=donors&<?= e(http_build_query(array_filter($_GET))) ?>" class="btn btn-sm btn-outline-success">
            <i class="fas fa-file-csv me-1"></i>Export CSV
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Donor</th><th>Group</th><th>Location</th><th>Contact</th>
                    <th>Eligibility</th><th>Status</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($donors): foreach ($donors as $d):
                $elig = compute_eligibility($d['last_donation_date'], $d['gender']);
                $initial = mb_strtoupper(mb_substr((string)$d['name'], 0, 1));
            ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if (!empty($d['avatar'])): ?>
                                <img src="../uploads/avatars/<?= e($d['avatar']) ?>" class="avatar-sm" alt="" loading="lazy" decoding="async">
                            <?php else: ?>
                                <span class="avatar-fallback"><?= e($initial) ?></span>
                            <?php endif; ?>
                            <div>
                                <div class="fw-semibold small"><?= e($d['name']) ?></div>
                                <div class="text-secondary" style="font-size:.75rem;">
                                    <?= e($d['gender']) ?>
                                    <?php if ($d['role'] === 'admin'): ?>
                                        <span class="badge bg-dark badge-group ms-1">admin</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge bg-danger badge-group"><?= e($d['blood_group'] ?: '—') ?></span></td>
                    <td class="small text-secondary">
                        <?= e($d['district'] ?: '—') ?>
                        <?php if (!empty($d['upazila'])): ?><br><span style="font-size:.75rem;"><?= e($d['upazila']) ?></span><?php endif; ?>
                    </td>
                    <td class="small text-secondary">
                        <?= e($d['email']) ?><br>
                        <span style="font-size:.75rem;"><?= e($d['phone']) ?></span>
                    </td>
                    <td>
                        <?php if ($elig['eligible']): ?>
                            <span class="badge bg-success badge-group">Eligible</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark badge-group"><?= (int)$elig['days_remaining'] ?>d left</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)$d['is_blocked'] === 1): ?>
                            <span class="badge bg-dark badge-group">Blocked</span>
                        <?php elseif (empty($d['email_verified_at'])): ?>
                            <span class="badge bg-secondary badge-group">Unverified</span>
                        <?php elseif ((int)$d['is_available'] === 1): ?>
                            <span class="badge bg-success badge-group">Active</span>
                        <?php else: ?>
                            <span class="badge bg-info badge-group">Paused</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <?php if ((int)$d['id'] !== (int)current_user_id()): ?>
                        <form method="POST" action="donors.php<?= e(admin_qs()) ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int)$d['id'] ?>">
                            <?php if (empty($d['email_verified_at'])): ?>
                                <button name="action" value="verify" class="btn btn-sm btn-outline-success py-0 px-1"
                                        title="Mark verified"><i class="fas fa-check"></i></button>
                            <?php endif; ?>
                            <?php if ($d['role'] === 'admin'): ?>
                                <!-- admins can't be blocked or deleted from here -->
                            <?php elseif ((int)$d['is_blocked'] === 1): ?>
                                <button name="action" value="unblock" class="btn btn-sm btn-outline-primary py-0 px-1"
                                        title="Unblock"><i class="fas fa-unlock"></i></button>
                            <?php else: ?>
                                <button name="action" value="block" class="btn btn-sm btn-outline-warning py-0 px-1"
                                        title="Block" data-confirm="Block <?= e($d['name']) ?>?"><i class="fas fa-ban"></i></button>
                            <?php endif; ?>
                            <?php if ($d['role'] !== 'admin'): ?>
                            <button name="action" value="delete" class="btn btn-sm btn-outline-danger py-0 px-1"
                                    title="Delete"
                                    data-confirm="Permanently delete <?= e($d['name']) ?>? This cannot be undone."><i class="fas fa-trash"></i></button>
                            <?php endif; ?>
                        </form>
                        <?php else: ?>
                            <span class="text-secondary small">You</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7" class="text-center text-secondary py-4">No users match these filters.</td></tr>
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
