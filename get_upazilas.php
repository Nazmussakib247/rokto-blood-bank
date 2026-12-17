<?php
/**
 * Return upazilas for a given district as JSON, from the upazilas table.
 *
 * Accepts either:
 *   ?district_id=47      (numeric id, preferred)
 *   ?district=Dhaka      (English or Bangla district name, fallback)
 *
 * Response: { success: true, upazilas: [ {id, district_id, name, bn_name}, ... ] }
 */
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!rate_limit('geo', 60, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Too many requests'], JSON_UNESCAPED_UNICODE);
    return;
}

try {
    $districtId = (string)($_GET['district_id'] ?? '');
    $districtNm = trim($_GET['district'] ?? '');

    if ($districtId !== '' && preg_match('/^\d+$/', $districtId)) {
        $rows = all(
            'SELECT id, district_id, name, bn_name FROM upazilas WHERE district_id = ? ORDER BY name ASC',
            [(int)$districtId]
        );
    } elseif ($districtNm !== '') {
        $rows = all(
            'SELECT u.id, u.district_id, u.name, u.bn_name
             FROM upazilas u JOIN districts d ON d.id = u.district_id
             WHERE d.name = ? OR d.bn_name = ? ORDER BY u.name ASC',
            [$districtNm, $districtNm]
        );
    } else {
        echo json_encode(['success' => true, 'upazilas' => []], JSON_UNESCAPED_UNICODE);
        return;
    }

    $upazilas = array_map(static function ($r) {
        return [
            'id'          => (int)$r['id'],
            'district_id' => (int)$r['district_id'],
            'name'        => $r['name'],
            'bn_name'     => $r['bn_name'],
        ];
    }, $rows);

    echo json_encode(['success' => true, 'upazilas' => $upazilas], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('get_upazilas: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to load upazilas'], JSON_UNESCAPED_UNICODE);
}
