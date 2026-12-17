<?php
/**
 * GET: the current user's conversations with counterpart name, blood group,
 * unread count and a short last-message preview.
 */
require_once __DIR__ . '/_guard.php';
$me = chat_guard(false);

$rows = conversation_list($me);
$out = array_map(static function ($c) {
    $preview = (string)($c['last_body'] ?? '');
    if (mb_strlen($preview) > 60) {
        $preview = mb_substr($preview, 0, 60) . '…';
    }
    return [
        'conversation_id' => (int)$c['conversation_id'],
        'other_id'        => (int)$c['other_id'],
        'other_name'      => $c['other_name'],
        'other_bg'        => $c['other_bg'],
        'unread'          => (int)$c['unread'],
        'preview'         => $preview,
    ];
}, $rows);

json_out(['success' => true, 'conversations' => $out]);
