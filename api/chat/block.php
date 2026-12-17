<?php
/**
 * POST: block a user. Body: to=<user id> (or conversation_id).
 * A block stops new sends in BOTH directions.
 */
require_once __DIR__ . '/_guard.php';
$me = chat_guard(true);

$to = (int)($_POST['to'] ?? 0);
if ($to <= 0 && ($cid = (int)($_POST['conversation_id'] ?? 0)) > 0) {
    $conv = conversation_for($cid, $me);
    if ($conv) { $to = counterpart_id($conv, $me); }
}
if ($to <= 0 || $to === $me) {
    json_out(['success' => false, 'error' => 'bad_target'], 400);
}

q('INSERT INTO user_blocks (blocker_id, blocked_id) VALUES (?, ?)
   ON DUPLICATE KEY UPDATE blocker_id = blocker_id', [$me, $to]);

json_out(['success' => true]);
