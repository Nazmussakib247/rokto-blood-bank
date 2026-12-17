<?php
/**
 * POST: start (or find) a conversation with a target user.
 * Body: to=<user id>. Returns { conversation_id }.
 * Blocked pairs (either direction) or non-eligible users -> 403.
 */
require_once __DIR__ . '/_guard.php';
$me = chat_guard(true);

if (!rate_limit('chat_start', 30, 3600)) {
    json_out(['success' => false, 'error' => 'rate_limited'], 429);
}

$to = (int)($_POST['to'] ?? 0);
if ($to <= 0) {
    json_out(['success' => false, 'error' => 'bad_target'], 400);
}

$convId = find_or_create_conversation($me, $to);
if ($convId === null) {
    json_out(['success' => false, 'error' => 'unavailable'], 403);
}

json_out(['success' => true, 'conversation_id' => $convId]);
