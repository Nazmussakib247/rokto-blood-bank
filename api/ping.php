<?php
/**
 * GET: lightweight site-wide badge poll for logged-in users.
 * Returns { unread_messages, unread_notifications }.
 * Polled every ~30s by the header script.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/chat.php';
require_once __DIR__ . '/../includes/notifications.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'auth_required']);
    return;
}

$uid = (int)current_user_id();
echo json_encode([
    'success'              => true,
    'unread_messages'      => unread_messages_count($uid),
    'unread_notifications' => unread_count($uid),
], JSON_UNESCAPED_UNICODE);
