<?php
/**
 * In-app notifications (bell icon). Backed by the notifications table.
 */
require_once __DIR__ . '/db.php';

/**
 * Create a notification for a user.
 *
 * @param int    $userId  recipient
 * @param string $type    short type key, e.g. 'request_match'
 * @param array  $payload arbitrary JSON-serialisable data
 */
function notify(int $userId, string $type, array $payload = []): void
{
    q(
        'INSERT INTO notifications (user_id, type, payload) VALUES (?, ?, ?)',
        [$userId, $type, json_encode($payload, JSON_UNESCAPED_UNICODE)]
    );
}

/**
 * Count unread notifications for a user.
 */
function unread_count(int $userId): int
{
    $r = row('SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    return (int)($r['c'] ?? 0);
}

/**
 * List a user's notifications (most recent first).
 */
function list_notifications(int $userId, int $limit = 50): array
{
    $limit = max(1, min(100, $limit));
    return all(
        "SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT {$limit}",
        [$userId]
    );
}

/**
 * Mark all of a user's notifications read.
 */
function mark_all_read(int $userId): void
{
    q('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
}
