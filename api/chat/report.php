<?php
/**
 * POST: report a user. Body: to=<user id> (or conversation_id), reason.
 * Writes an admin-visible row to `reports`.
 */
require_once __DIR__ . '/_guard.php';
$me = chat_guard(true);

$to = (int)($_POST['to'] ?? 0);
if ($to <= 0 && ($cid = (int)($_POST['conversation_id'] ?? 0)) > 0) {
    $conv = conversation_for($cid, $me);
    if ($conv) { $to = counterpart_id($conv, $me); }
}
$reason = trim(strip_tags((string)($_POST['reason'] ?? '')));
if ($to <= 0 || $to === $me) {
    json_out(['success' => false, 'error' => 'bad_target'], 400);
}
if ($reason === '') {
    $reason = 'Reported from chat';
}
if (!rate_limit('report', 10, 3600)) {
    json_out(['success' => false, 'error' => 'rate_limited'], 429);
}

insert('INSERT INTO reports (reporter_id, reported_user_id, reason, status) VALUES (?, ?, ?, \'open\')',
    [$me, $to, mb_substr($reason, 0, 500)]);

json_out(['success' => true]);
