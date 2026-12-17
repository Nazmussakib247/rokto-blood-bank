<?php
/**
 * POST: mark all messages in a conversation (from the other participant) read.
 * Only participants may do this.
 */
require_once __DIR__ . '/_guard.php';
$me = chat_guard(true);

$convId = (int)($_POST['conversation_id'] ?? 0);
$conv = conversation_for($convId, $me);
if (!$conv) {
    json_out(['success' => false, 'error' => 'forbidden'], 403);
}

q('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id <> ? AND is_read = 0',
  [$convId, $me]);

json_out(['success' => true, 'unread_messages' => unread_messages_count($me)]);
