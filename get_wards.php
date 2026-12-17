<?php
/**
 * Return wards for a given union as JSON, from the wards table.
 *
 * Accepts: ?union_id=5001
 * Response: { success: true, wards: [ {id, union_id, ward_no, name, bn_name}, ... ] }
 */
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!rate_limit('geo', 60, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Too many requests'], JSON_UNESCAPED_UNICODE);
    return;
}

try {
    $unionId = (string)($_GET['union_id'] ?? '');

    if ($unionId !== '' && preg_match('/^\d+$/', $unionId)) {
        $rows = all(
            'SELECT id, union_id, ward_no, name, bn_name FROM wards WHERE union_id = ? ORDER BY ward_no ASC',
            [(int)$unionId]
        );
    } else {
        echo json_encode(['success' => true, 'wards' => []], JSON_UNESCAPED_UNICODE);
        return;
    }

    $wards = array_map(static function ($r) {
        return [
            'id'       => (int)$r['id'],
            'union_id' => (int)$r['union_id'],
            'ward_no'  => (int)$r['ward_no'],
            'name'     => $r['name'],
            'bn_name'  => $r['bn_name'],
        ];
    }, $rows);

    echo json_encode(['success' => true, 'wards' => $wards], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('get_wards: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to load wards'], JSON_UNESCAPED_UNICODE);
}
