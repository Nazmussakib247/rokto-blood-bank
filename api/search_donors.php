<?php
/**
 * JSON donor search API. Privacy- and eligibility-aware.
 *
 *   GET api/search_donors.php?blood_group=B%2B&district=Dhaka&upazila=&page=1
 *
 * The `phone` key is present ONLY for donors with show_phone=1 AND when the
 * viewer is logged in with a verified email — it is never emitted otherwise (not merely hidden).
 * All inputs are bound parameters / whitelisted, so injection probes are inert.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/search.php';

header('Content-Type: application/json; charset=utf-8');

if (!rate_limit('search', 30, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many requests. Please slow down.'], JSON_UNESCAPED_UNICODE);
    return;
}

$bg       = trim($_GET['blood_group'] ?? '');
$district = trim($_GET['district'] ?? '');
$upazila  = trim($_GET['upazila'] ?? '');
$page     = (int)($_GET['page'] ?? 1);

if (!validate_blood_group($bg)) {
    echo json_encode(['success' => false, 'message' => t('search_bg_required'), 'donors' => [], 'total' => 0], JSON_UNESCAPED_UNICODE);
    return;
}

$loggedIn = is_logged_in();
$res = donor_search([$bg], $district, $upazila, $page);

$verified = is_verified();
$donors = array_map(static fn ($r) => donor_public_view($r, $loggedIn, $verified), $res['rows']);

echo json_encode([
    'success' => true,
    'total'   => $res['total'],
    'page'    => $res['page'],
    'pages'   => $res['pages'],
    'donors'  => $donors,
], JSON_UNESCAPED_UNICODE);
