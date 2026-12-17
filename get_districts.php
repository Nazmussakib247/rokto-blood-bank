<?php
/**
 * Return the list of Bangladesh districts as JSON, from the districts table.
 * Response: { success: true, districts: [ {id, name, bn_name}, ... ] }
 */
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!rate_limit('geo', 60, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Too many requests'], JSON_UNESCAPED_UNICODE);
    return;
}

try {
    $rows = all('SELECT id, name, bn_name FROM districts ORDER BY name ASC');
    $districts = array_map(static function ($r) {
        return [
            'id'      => (int)$r['id'],
            'name'    => $r['name'],
            'bn_name' => $r['bn_name'],
        ];
    }, $rows);

    echo json_encode(['success' => true, 'districts' => $districts], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('get_districts: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to load districts'], JSON_UNESCAPED_UNICODE);
}
