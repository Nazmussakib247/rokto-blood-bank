<?php
/**
 * POST: remove a block YOU created. Body: to=<user id> (or conversation_id).
 * (Only your own block is removed; the other party's block, if any, stays.)
 */
require_once __DIR__ . '/_guard.php';
$me = chat_guard(true);

$to = (int)($_POST['to'] ?? 0);
if ($to <= 0 && ($cid = (int)($_POST['conversation_id'] ?? 0)) > 0) {
    $conv = conversation_for($cid, $me);
    if ($conv) { $to = counterpart_id($conv, $me); }
}
if ($to <= 0) {
    json_out(['success' => false, 'error' => 'bad_target'], 400);
}

q('DELETE FROM user_blocks WHERE blocker_id = ? AND blocked_id = ?', [$me, $to]);

json_out(['success' => true]);
