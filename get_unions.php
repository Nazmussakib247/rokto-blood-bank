<?php
/**
 * Return unions for a given upazila as JSON, from the unions table.
 *
 * Accepts: ?upazila_id=206
 * Response: { success: true, unions: [ {id, upazila_id, name, bn_name}, ... ] }
 */
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!rate_limit('geo', 60, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Too many requests'], JSON_UNESCAPED_UNICODE);
    return;
}

try {
    $upazilaId = (string)($_GET['upazila_id'] ?? '');

    if ($upazilaId !== '' && preg_match('/^\d+$/', $upazilaId)) {
        $rows = all(
            'SELECT id, upazila_id, name, bn_name FROM unions WHERE upazila_id = ? ORDER BY name ASC',
            [(int)$upazilaId]
        );
    } else {
        echo json_encode(['success' => true, 'unions' => []], JSON_UNESCAPED_UNICODE);
        return;
    }

    $unions = array_map(static function ($r) {
        return [
            'id'         => (int)$r['id'],
            'upazila_id' => (int)$r['upazila_id'],
            'name'       => $r['name'],
            'bn_name'    => $r['bn_name'],
        ];
    }, $rows);

    echo json_encode(['success' => true, 'unions' => $unions], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('get_unions: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to load unions'], JSON_UNESCAPED_UNICODE);
}
