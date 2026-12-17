<?php
/**
 * Admin dashboard — live statistics and recent activity.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';
require_admin();

$totalDonors    = (int)(row("SELECT COUNT(*) AS c FROM users WHERE role='donor'")['c'] ?? 0);
$verifiedDonors = (int)(row("SELECT COUNT(*) AS c FROM users WHERE role='donor' AND email_verified_at IS NOT NULL")['c'] ?? 0);
$blockedUsers   = (int)(row("SELECT COUNT(*) AS c FROM users WHERE is_blocked=1")['c'] ?? 0);
$openRequests   = (int)(row("SELECT COUNT(*) AS c FROM blood_requests WHERE status='open'")['c'] ?? 0);
$totalRequests  = (int)(row("SELECT COUNT(*) AS c FROM blood_requests")['c'] ?? 0);
$fulfilled      = (int)(row("SELECT COUNT(*) AS c FROM blood_requests WHERE status='fulfilled'")['c'] ?? 0);
$openContacts   = (int)(row("SELECT COUNT(*) AS c FROM contact_queries WHERE status='open'")['c'] ?? 0);
$openReports    = (int)(row("SELECT COUNT(*) AS c FROM reports WHERE status='open'")['c'] ?? 0);
$newThisMonth   = (int)(row("SELECT COUNT(*) AS c FROM users WHERE role='donor' AND created_at >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')")['c'] ?? 0);

$bloodGroups = all(
    "SELECT blood_group, COUNT(*) AS c FROM users
     WHERE role='donor' AND blood_group IS NOT NULL
     GROUP BY blood_group ORDER BY c DESC"
);

$topDistricts = all(
    "SELECT district, COUNT(*) AS c FROM users
     WHERE role='donor' AND district IS NOT NULL AND district <> ''
     GROUP BY district ORDER BY c DESC LIMIT 8"
);

$recentRequests = all(
    "SELECT br.*, u.name AS requester_name
     FROM blood_requests br LEFT JOIN users u ON u.id = br.requester_id
     ORDER BY br.created_at DESC LIMIT 8"
);

$recentContacts = all("SELECT * FROM contact_queries ORDER BY created_at DESC LIMIT 5");
$recentActivity = admin_recent_activity(8);

$pageTitle = 'Dashboard';
$navActive = 'dashboard';
include __DIR__ . '/_header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-users"></i></div>
            <div>
                <div class="fs-3 fw-bold"><?= number_format($totalDonors) ?></div>
                <div class="text-secondary small">Total Donors</div>
                <div class="text-success small"><?= number_format($verifiedDonors) ?> verified</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-hand-holding-medical"></i></div>
            <div>
                <div class="fs-3 fw-bold"><?= number_format($openRequests) ?></div>
                <div class="text-secondary small">Open Requests</div>
                <div class="text-secondary small"><?= number_format($totalRequests) ?> total</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fas fa-heart-pulse"></i></div>
            <div>
                <div class="fs-3 fw-bold"><?= number_format($fulfilled) ?></div>
                <div class="text-secondary small">Lives Helped</div>
                <div class="text-secondary small">+<?= number_format($newThisMonth) ?> donors this month</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="fas fa-inbox"></i></div>
            <div>
                <div class="fs-3 fw-bold"><?= number_format($openContacts + $openReports) ?></div>
                <div class="text-secondary small">Needs Attention</div>
                <div class="text-secondary small">
                    <?= number_format($openContacts) ?> queries · <?= number_format($openReports) ?> reports
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="section-card h-100">
            <div class="card-header"><i class="fas fa-droplet me-2 text-danger"></i>Donors by Blood Group</div>
            <div class="p-3">
                <?php if ($bloodGroups): foreach ($bloodGroups as $bg):
                    $pct = $totalDonors > 0 ? round(((int)$bg['c'] / $totalDonors) * 100) : 0; ?>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-semibold"><?= e($bg['blood_group']) ?></span>
                            <span class="text-secondary small"><?= number_format((int)$bg['c']) ?> (<?= $pct ?>%)</span>
                        </div>
                        <div class="progress" style="height:6px;">
                            <div class="progress-bar bg-danger" style="width:<?= $pct ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; else: ?>
                    <p class="text-secondary small mb-0">No donors yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="section-card h-100">
            <div class="card-header"><i class="fas fa-map-location-dot me-2 text-danger"></i>Top Districts</div>
            <div class="p-3">
                <?php if ($topDistricts): foreach ($topDistricts as $d): ?>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="small"><?= e($d['district']) ?></span>
                        <span class="badge bg-danger bg-opacity-10 text-danger badge-group"><?= number_format((int)$d['c']) ?></span>
                    </div>
                <?php endforeach; else: ?>
                    <p class="text-secondary small mb-0">No district data yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="section-card h-100">
            <div class="card-header"><i class="fas fa-clock-rotate-left me-2 text-secondary"></i>Recent Admin Activity</div>
            <div class="p-3">
                <?php if ($recentActivity): foreach ($recentActivity as $a): ?>
                    <div class="border-bottom py-2">
                        <div class="small fw-semibold"><?= e($a['action']) ?></div>
                        <div class="small text-secondary">
                            <?= e($a['admin_name'] ?? 'system') ?> ·
                            <?= e(substr((string)$a['created_at'], 0, 16)) ?>
                        </div>
                        <?php if (!empty($a['detail'])): ?>
                            <div class="small text-secondary"><?= e($a['detail']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; else: ?>
                    <p class="text-secondary small mb-0">No activity recorded yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="section-card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-hand-holding-medical me-2 text-warning"></i>Recent Blood Requests</span>
        <a href="requests.php" class="btn btn-sm btn-outline-danger">View all</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
            <thead class="table-light">
                <tr><th>Patient</th><th>Group</th><th>District</th><th>Urgency</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
            <?php
            $urgColor = ['normal'=>'secondary','urgent'=>'warning text-dark','critical'=>'danger'];
            $stColor  = ['open'=>'success','fulfilled'=>'primary','expired'=>'secondary','cancelled'=>'dark'];
            if ($recentRequests): foreach ($recentRequests as $r): ?>
                <tr>
                    <td><?= e($r['patient_name']) ?></td>
                    <td><span class="badge bg-danger badge-group"><?= e($r['blood_group']) ?></span></td>
                    <td class="small text-secondary"><?= e($r['district'] ?: '—') ?></td>
                    <td><span class="badge badge-group bg-<?= $urgColor[$r['urgency']] ?? 'secondary' ?>"><?= e($r['urgency']) ?></span></td>
                    <td><span class="badge badge-group bg-<?= $stColor[$r['status']] ?? 'secondary' ?>"><?= e($r['status']) ?></span></td>
                    <td class="small text-secondary"><?= e(substr((string)$r['created_at'], 0, 10)) ?></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6" class="text-secondary small py-3 text-center">No requests yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="section-card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-envelope me-2 text-info"></i>Recent Contact Queries</span>
        <a href="contacts.php" class="btn btn-sm btn-outline-danger">View all</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
            <thead class="table-light">
                <tr><th>Name</th><th>Email</th><th>Subject</th><th>Date</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php if ($recentContacts): foreach ($recentContacts as $c): ?>
                <tr>
                    <td><?= e($c['name']) ?></td>
                    <td class="small text-secondary"><?= e($c['email']) ?></td>
                    <td class="small"><?= e(mb_substr((string)($c['subject'] ?: '(no subject)'), 0, 40)) ?></td>
                    <td class="small text-secondary"><?= e(substr((string)$c['created_at'], 0, 10)) ?></td>
                    <td><span class="badge badge-group bg-<?= $c['status']==='open'?'warning text-dark':'success' ?>"><?= e($c['status']) ?></span></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="5" class="text-secondary small py-3 text-center">No queries yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/_footer.php'; ?>
