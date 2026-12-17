<?php
/**
 * Blood request response workflow — "I can help" offers from donors.
 *
 * Flow:
 *   donor offers        -> status 'offered'   (requester notified)
 *   requester accepts   -> status 'accepted'  (donor notified)
 *   requester declines  -> status 'declined'  (donor notified)
 *   requester confirms  -> status 'donated'   (donor notified; request fulfilled)
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/eligibility.php';
require_once __DIR__ . '/notifications.php';

/**
 * Can the given user offer to help with the given request?
 *
 * @return array{ok: bool, reason: ?string}
 */
function can_respond_to_request(array $request, ?array $user): array
{
    $no = static fn(string $key): array => ['ok' => false, 'reason' => $key];

    if (!$user)                                        { return $no('resp_verify_first'); }
    if (empty($user['email_verified_at']))             { return $no('resp_verify_first'); }
    if ($request['status'] !== 'open')                 { return $no('resp_closed'); }
    if ((int)($request['requester_id'] ?? 0) === (int)$user['id']) { return $no('resp_own_request'); }
    if ($user['blood_group'] !== $request['blood_group'])          { return $no('resp_wrong_group'); }

    $elig = compute_eligibility($user['last_donation_date'], $user['gender']);
    if (!$elig['eligible'])                            { return $no('resp_not_eligible'); }

    return ['ok' => true, 'reason' => null];
}

/**
 * Fetch a donor's existing response to a request, or null.
 */
function get_response(int $requestId, int $donorId): ?array
{
    return row(
        'SELECT * FROM request_responses WHERE request_id = ? AND donor_id = ?',
        [$requestId, $donorId]
    );
}

/**
 * Record a donor's offer and notify the requester.
 *
 * @return array{ok: bool, reason: ?string}
 */
function create_response(int $requestId, int $donorId, string $message = ''): array
{
    if (get_response($requestId, $donorId)) {
        return ['ok' => false, 'reason' => 'resp_already'];
    }

    $request = row('SELECT * FROM blood_requests WHERE id = ?', [$requestId]);
    if (!$request || $request['status'] !== 'open') {
        return ['ok' => false, 'reason' => 'resp_closed'];
    }

    q(
        'INSERT INTO request_responses (request_id, donor_id, message) VALUES (?, ?, ?)',
        [$requestId, $donorId, ($message !== '' ? mb_substr($message, 0, 500) : null)]
    );

    if (!empty($request['requester_id'])) {
        notify((int)$request['requester_id'], 'request_response', [
            'request_id' => $requestId,
            'donor_id'   => $donorId,
            'patient'    => $request['patient_name'],
        ]);
    }

    return ['ok' => true, 'reason' => null];
}

/**
 * Withdraw a donor's own offer (only while still 'offered').
 */
function withdraw_response(int $requestId, int $donorId): bool
{
    $stmt = q(
        "DELETE FROM request_responses
         WHERE request_id = ? AND donor_id = ? AND status = 'offered'",
        [$requestId, $donorId]
    );
    return $stmt->rowCount() > 0;
}

/**
 * Requester updates the status of an offer. Verifies ownership of the request.
 *
 * @param string $newStatus 'accepted' | 'declined' | 'donated'
 */
function update_response_status(int $responseId, int $requesterId, string $newStatus): bool
{
    if (!in_array($newStatus, ['accepted', 'declined', 'donated'], true)) {
        return false;
    }

    $resp = row(
        'SELECT rr.*, br.requester_id, br.patient_name, br.status AS request_status
         FROM request_responses rr
         JOIN blood_requests br ON br.id = rr.request_id
         WHERE rr.id = ?',
        [$responseId]
    );
    if (!$resp || (int)$resp['requester_id'] !== $requesterId) {
        return false;
    }

    // Only these moves are allowed. Anything else (e.g. declined -> donated,
    // or donated twice) is rejected so a donor's history can't be faked.
    $allowed = [
        'offered'  => ['accepted', 'declined'],
        'accepted' => ['donated', 'declined'],
    ];
    if (!in_array($newStatus, $allowed[$resp['status']] ?? [], true)) {
        return false;
    }
    // A closed request can still decline offers, but can't accept or confirm new ones.
    if ($newStatus !== 'declined' && $resp['request_status'] !== 'open') {
        return false;
    }

    $stmt = q('UPDATE request_responses SET status = ? WHERE id = ? AND status = ?',
              [$newStatus, $responseId, $resp['status']]);
    if ($stmt->rowCount() === 0) {
        return false; // changed by another request in the meantime
    }

    // Confirming a donation fulfils the request and logs it for the donor.
    if ($newStatus === 'donated') {
        q("UPDATE blood_requests SET status = 'fulfilled' WHERE id = ? AND status = 'open'",
          [(int)$resp['request_id']]);

        $already = row(
            'SELECT id FROM donations WHERE user_id = ? AND donation_date = CURDATE()',
            [(int)$resp['donor_id']]
        );
        if (!$already) {
            q('INSERT INTO donations (user_id, donation_date, location, note) VALUES (?, CURDATE(), ?, ?)',
              [(int)$resp['donor_id'], null, 'Blood request #' . (int)$resp['request_id']]);
            q('UPDATE users SET last_donation_date = CURDATE() WHERE id = ?', [(int)$resp['donor_id']]);
        }
    }

    notify((int)$resp['donor_id'], 'response_status', [
        'request_id' => (int)$resp['request_id'],
        'patient'    => $resp['patient_name'],
        'status'     => $newStatus,
    ]);

    return true;
}

/**
 * All offers on a request, newest first, with donor details.
 */
function list_responses(int $requestId): array
{
    return all(
        "SELECT rr.*, u.name, u.blood_group, u.phone, u.avatar, u.district, u.upazila,
                u.show_phone, u.last_donation_date, u.gender
         FROM request_responses rr
         JOIN users u ON u.id = rr.donor_id
         WHERE rr.request_id = ?
         ORDER BY FIELD(rr.status,'accepted','donated','offered','declined'), rr.created_at DESC",
        [$requestId]
    );
}

/**
 * A donor's own offers across all requests.
 */
function list_my_responses(int $donorId): array
{
    return all(
        "SELECT rr.*, br.patient_name, br.blood_group, br.district, br.hospital,
                br.needed_by, br.urgency, br.status AS request_status
         FROM request_responses rr
         JOIN blood_requests br ON br.id = rr.request_id
         WHERE rr.donor_id = ?
         ORDER BY rr.created_at DESC",
        [$donorId]
    );
}

/**
 * Count offers on a request.
 */
function count_responses(int $requestId): int
{
    $r = row('SELECT COUNT(*) AS c FROM request_responses WHERE request_id = ?', [$requestId]);
    return (int)($r['c'] ?? 0);
}
