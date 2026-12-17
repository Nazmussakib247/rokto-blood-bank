<?php
/**
 * GET: fetch new messages in a conversation.
 * Query: conversation_id, after_id (default 0).
 * Returns 204 when there is nothing new (saves bandwidth on 4s polling).
 * Only participants may read.
 */
require_once __DIR__ . '/_guard.php';
$me = chat_guard(false);

$convId  = (int)($_GET['conversation_id'] ?? 0);
$afterId = (int)($_GET['after_id'] ?? 0);

$conv = conversation_for($convId, $me);
if (!$conv) {
    json_out(['success' => false, 'error' => 'forbidden'], 403);
}

$rows = all(
    'SELECT id, sender_id, body, is_read, created_at
     FROM messages
     WHERE conversation_id = ? AND id > ?
     ORDER BY id ASC
     LIMIT 200',
    [$convId, $afterId]
);

if (!$rows) {
    http_response_code(204);
    exit;
}

$messages = array_map(static function ($m) use ($me) {
    return [
        'id'         => (int)$m['id'],
        'sender_id'  => (int)$m['sender_id'],
        'mine'       => (int)$m['sender_id'] === $me,
        'body'       => $m['body'],
        'created_at' => $m['created_at'],
    ];
}, $rows);

json_out(['success' => true, 'messages' => $messages]);
