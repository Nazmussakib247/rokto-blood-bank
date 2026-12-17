<?php
/**
 * POST: send a message.
 * Body: conversation_id, body (1..2000 chars). Rate limit 20/min.
 * Tags are stripped before storage; output is escaped on render.
 * Only participants may send; a block in either direction -> 403.
 */
require_once __DIR__ . '/_guard.php';
$me = chat_guard(true);

$convId = (int)($_POST['conversation_id'] ?? 0);
$raw    = (string)($_POST['body'] ?? '');

$conv = conversation_for($convId, $me);
if (!$conv) {
    json_out(['success' => false, 'error' => 'forbidden'], 403);
}

$other = counterpart_id($conv, $me);
if (is_blocked_between($me, $other)) {
    json_out(['success' => false, 'error' => 'blocked'], 403);
}

// Sanitise: strip tags, collapse, enforce length.
$body = trim(strip_tags($raw));
$len  = mb_strlen($body);
if ($len < 1 || $len > 2000) {
    json_out(['success' => false, 'error' => 'bad_length'], 422);
}

if (!rate_limit('message', 20, 60)) {
    json_out(['success' => false, 'error' => 'rate_limited'], 429);
}

$id = (int)insert(
    'INSERT INTO messages (conversation_id, sender_id, body, is_read) VALUES (?, ?, ?, 0)',
    [$convId, $me, $body]
);
// Touch the conversation ordering is derived from message ids; nothing else to update.

json_out([
    'success' => true,
    'message' => [
        'id'         => $id,
        'sender_id'  => $me,
        'mine'       => true,
        'body'       => $body,
        'created_at' => gmdate('c'),
    ],
]);
