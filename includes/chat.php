<?php
/**
 * Chat helpers shared by api/chat/* and messages.php.
 *
 * Conversations store the lower user id first (ordered pair, unique). Blocks
 * are honoured in either direction. Only verified, non-blocked donors may chat.
 */
require_once __DIR__ . '/db.php';

/**
 * Return [lowId, highId] for a user pair.
 */
function ordered_pair(int $a, int $b): array
{
    return $a <= $b ? [$a, $b] : [$b, $a];
}

/**
 * Is there a block between the two users in EITHER direction?
 */
function is_blocked_between(int $a, int $b): bool
{
    $r = row(
        'SELECT 1 FROM user_blocks
         WHERE (blocker_id = ? AND blocked_id = ?) OR (blocker_id = ? AND blocked_id = ?)
         LIMIT 1',
        [$a, $b, $b, $a]
    );
    return $r !== null;
}

/**
 * Has $a blocked $b (one direction)?
 */
function has_blocked(int $a, int $b): bool
{
    return row('SELECT 1 FROM user_blocks WHERE blocker_id = ? AND blocked_id = ? LIMIT 1', [$a, $b]) !== null;
}

/**
 * A chat-eligible user: exists, is a donor-or-admin account, verified, not blocked.
 */
function chat_user(int $id): ?array
{
    $u = row('SELECT id, role, name, email, blood_group, email_verified_at, is_blocked FROM users WHERE id = ?', [$id]);
    if (!$u || (int)$u['is_blocked'] === 1 || empty($u['email_verified_at'])) {
        return null;
    }
    // Demo donors (sql/demo_donors.sql) are sample data with no one behind them.
    if (preg_match('/^demo\d+@example\.com$/i', (string)$u['email']) === 1) {
        return null;
    }
    return $u;
}

/**
 * May $me open a NEW conversation with $other?
 * Allowed when the other person is a donor (that is what the "Message donor"
 * buttons are for), or when the two are linked by an offer on a blood request
 * (so a donor can reply to the requester). Admin accounts can't be cold-messaged.
 */
function can_start_conversation(int $me, int $other): bool
{
    $o = chat_user($other);
    if (!$o) {
        return false;
    }
    if ($o['role'] === 'donor') {
        return true;
    }
    $link = row(
        'SELECT rr.id FROM request_responses rr
         JOIN blood_requests br ON br.id = rr.request_id
         WHERE (rr.donor_id = ? AND br.requester_id = ?)
            OR (rr.donor_id = ? AND br.requester_id = ?)
         LIMIT 1',
        [$me, $other, $other, $me]
    );
    return $link !== null;
}

/**
 * Existing conversation id between two users, without creating one.
 */
function find_conversation(int $me, int $other): ?int
{
    [$lo, $hi] = ordered_pair($me, $other);
    $r = row('SELECT id FROM conversations WHERE user_one_id = ? AND user_two_id = ?', [$lo, $hi]);
    return $r ? (int)$r['id'] : null;
}

/**
 * Find or create the conversation between two users.
 *
 * @return int|null conversation id, or null if the pair may not chat
 *                  (blocked either way, or either user not chat-eligible).
 */
function find_or_create_conversation(int $me, int $other): ?int
{
    if ($me === $other) {
        return null;
    }
    if (!chat_user($me) || !chat_user($other)) {
        return null;
    }
    if (is_blocked_between($me, $other)) {
        return null;
    }

    [$lo, $hi] = ordered_pair($me, $other);
    $existing = row('SELECT id FROM conversations WHERE user_one_id = ? AND user_two_id = ?', [$lo, $hi]);
    if ($existing) {
        return (int)$existing['id'];
    }
    if (!can_start_conversation($me, $other)) {
        return null;
    }
    // Insert; tolerate a race via the unique key.
    q('INSERT INTO conversations (user_one_id, user_two_id) VALUES (?, ?)
       ON DUPLICATE KEY UPDATE id = id', [$lo, $hi]);
    $row = row('SELECT id FROM conversations WHERE user_one_id = ? AND user_two_id = ?', [$lo, $hi]);
    return $row ? (int)$row['id'] : null;
}

/**
 * The conversation row if $uid is a participant, else null.
 */
function conversation_for(int $convId, int $uid): ?array
{
    return row(
        'SELECT * FROM conversations
         WHERE id = ? AND (user_one_id = ? OR user_two_id = ?)',
        [$convId, $uid, $uid]
    );
}

/**
 * The other participant id in a conversation row.
 */
function counterpart_id(array $conv, int $uid): int
{
    return (int)$conv['user_one_id'] === $uid ? (int)$conv['user_two_id'] : (int)$conv['user_one_id'];
}

/**
 * Total unread messages addressed to $uid (across all conversations).
 */
function unread_messages_count(int $uid): int
{
    $r = row(
        'SELECT COUNT(*) AS c
         FROM messages m
         JOIN conversations c ON c.id = m.conversation_id
         WHERE (c.user_one_id = ? OR c.user_two_id = ?)
           AND m.sender_id <> ?
           AND m.is_read = 0',
        [$uid, $uid, $uid]
    );
    return (int)($r['c'] ?? 0);
}

/**
 * List a user's conversations with counterpart, blood group, unread count and
 * a last-message preview. Ordered by most recent message.
 */
function conversation_list(int $uid): array
{
    return all(
        "SELECT c.id AS conversation_id,
                CASE WHEN c.user_one_id = ? THEN c.user_two_id ELSE c.user_one_id END AS other_id,
                u.name AS other_name,
                u.blood_group AS other_bg,
                (SELECT COUNT(*) FROM messages m2
                   WHERE m2.conversation_id = c.id AND m2.sender_id <> ? AND m2.is_read = 0) AS unread,
                (SELECT m3.body FROM messages m3
                   WHERE m3.conversation_id = c.id ORDER BY m3.id DESC LIMIT 1) AS last_body,
                (SELECT MAX(m4.id) FROM messages m4 WHERE m4.conversation_id = c.id) AS last_id
         FROM conversations c
         JOIN users u ON u.id = (CASE WHEN c.user_one_id = ? THEN c.user_two_id ELSE c.user_one_id END)
         WHERE c.user_one_id = ? OR c.user_two_id = ?
         ORDER BY last_id IS NULL, last_id DESC, c.id DESC",
        [$uid, $uid, $uid, $uid, $uid]
    );
}
