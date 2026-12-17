<?php
/**
 * Admin — CSV export for donors and blood requests.
 * Honours the same filters as the corresponding list page.
 *
 *   export.php?type=donors[&q=&group=&district=&status=&role=]
 *   export.php?type=requests[&q=&group=&status=&urgency=&district=]
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/eligibility.php';
require_admin();

$type = $_GET['type'] ?? 'donors';
if (!in_array($type, ['donors', 'requests'], true)) {
    http_response_code(400);
    exit('Invalid export type.');
}

/**
 * Stream an array of rows as a CSV download (UTF-8 with BOM for Excel).
 */
function stream_csv(string $filename, array $header, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 (Bangla) correctly
    fputcsv($out, $header);
    foreach ($rows as $r) {
        fputcsv($out, array_map('csv_safe', $r));
    }
    fclose($out);
}

$stamp = gmdate('Y-m-d_His');

// ---------------------------------------------------------------------------
// Donors
// ---------------------------------------------------------------------------
if ($type === 'donors') {
    $search    = trim($_GET['q']        ?? '');
    $fGroup    = trim($_GET['group']    ?? '');
    $fDistrict = trim($_GET['district'] ?? '');
    $fStatus   = trim($_GET['status']   ?? '');
    $fRole     = trim($_GET['role']     ?? '');

    $where  = '1=1';
    $params = [];

    if ($search !== '') {
        $where .= ' AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like);
    }
    if (validate_blood_group($fGroup))                 { $where .= ' AND blood_group = ?'; $params[] = $fGroup; }
    if ($fDistrict !== '')                             { $where .= ' AND district = ?';    $params[] = $fDistrict; }
    if (in_array($fRole, ['donor', 'admin'], true))    { $where .= ' AND role = ?';        $params[] = $fRole; }
    switch ($fStatus) {
        case 'verified':   $where .= ' AND email_verified_at IS NOT NULL'; break;
        case 'unverified': $where .= ' AND email_verified_at IS NULL';     break;
        case 'blocked':    $where .= ' AND is_blocked = 1';                break;
        case 'available':  $where .= ' AND is_available = 1';              break;
    }

    $donors = all("SELECT * FROM users WHERE $where ORDER BY created_at DESC", $params);

    $rows = [];
    foreach ($donors as $d) {
        $elig = compute_eligibility($d['last_donation_date'], $d['gender']);
        $rows[] = [
            $d['id'],
            $d['role'],
            $d['name'],
            $d['email'],
            $d['phone'],
            $d['gender'],
            $d['date_of_birth'],
            $d['blood_group'],
            $d['district'],
            $d['upazila'],
            $d['union_name'] ?? '',
            $d['ward_no'] ?? '',
            $d['address'],
            $d['last_donation_date'],
            $elig['eligible'] ? 'eligible' : ('wait ' . $elig['days_remaining'] . 'd'),
            empty($d['email_verified_at']) ? 'no' : 'yes',
            (int)$d['is_available'] === 1 ? 'yes' : 'no',
            (int)$d['is_blocked'] === 1 ? 'yes' : 'no',
            $d['created_at'],
        ];
    }

    admin_log('export.donors', 'user', null, count($rows) . ' rows');
    stream_csv(
        "rokto_donors_{$stamp}.csv",
        ['ID','Role','Name','Email','Phone','Gender','Date of Birth','Blood Group',
         'District','Upazila','Union','Ward','Address','Last Donation','Eligibility',
         'Email Verified','Available','Blocked','Registered At'],
        $rows
    );
    exit;
}

// ---------------------------------------------------------------------------
// Requests
// ---------------------------------------------------------------------------
$search    = trim($_GET['q']        ?? '');
$fGroup    = trim($_GET['group']    ?? '');
$fStatus   = trim($_GET['status']   ?? '');
$fUrgency  = trim($_GET['urgency']  ?? '');
$fDistrict = trim($_GET['district'] ?? '');

$where  = '1=1';
$params = [];

if ($search !== '') {
    $where .= ' AND (br.patient_name LIKE ? OR br.hospital LIKE ? OR br.contact_name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if (validate_blood_group($fGroup))                                        { $where .= ' AND br.blood_group = ?'; $params[] = $fGroup; }
if (in_array($fStatus, ['open','fulfilled','expired','cancelled'], true)) { $where .= ' AND br.status = ?';      $params[] = $fStatus; }
if (in_array($fUrgency, ['normal','urgent','critical'], true))            { $where .= ' AND br.urgency = ?';     $params[] = $fUrgency; }
if ($fDistrict !== '')                                                    { $where .= ' AND br.district = ?';    $params[] = $fDistrict; }

$requests = all(
    "SELECT br.*, u.name AS requester_name,
            (SELECT COUNT(*) FROM request_responses rr WHERE rr.request_id = br.id) AS response_count
     FROM blood_requests br
     LEFT JOIN users u ON u.id = br.requester_id
     WHERE $where ORDER BY br.created_at DESC",
    $params
);

$rows = [];
foreach ($requests as $r) {
    $rows[] = [
        $r['id'],
        $r['patient_name'],
        $r['blood_group'],
        $r['units'],
        $r['hospital'],
        $r['district'],
        $r['upazila'],
        $r['needed_by'],
        $r['urgency'],
        $r['status'],
        $r['contact_name'] ?: ($r['requester_name'] ?: 'Guest'),
        $r['contact_phone'],
        (int)$r['response_count'],
        $r['created_at'],
    ];
}

admin_log('export.requests', 'request', null, count($rows) . ' rows');
stream_csv(
    "rokto_requests_{$stamp}.csv",
    ['ID','Patient','Blood Group','Units','Hospital','District','Upazila','Needed By',
     'Urgency','Status','Contact Name','Contact Phone','Donor Offers','Created At'],
    $rows
);
