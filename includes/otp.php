<?php
/**
 * Email OTP helpers, backed by the email_otps table.
 *
 *   - 6-digit numeric code, stored only as a password_hash().
 *   - 10-minute expiry, maximum 3 verification attempts.
 *   - purpose is 'verify' (email verification) or 'reset' (password reset).
 *
 * A fresh code invalidates prior unused codes for the same user+purpose.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

const OTP_TTL_SECONDS = 600; // 10 minutes
const OTP_MAX_ATTEMPTS = 3;

/**
 * Create and email a new OTP for a user. Returns the plain code (useful for
 * tests/dev). Deletes any previous codes for the same user+purpose first.
 */
function otp_issue(int $userId, string $email, string $purpose): string
{
    q('DELETE FROM email_otps WHERE user_id = ? AND purpose = ?', [$userId, $purpose]);

    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = password_hash($code, PASSWORD_BCRYPT);

    q(
        'INSERT INTO email_otps (user_id, code_hash, purpose, expires_at, attempts, created_at)
         VALUES (?, ?, ?, (UTC_TIMESTAMP() + INTERVAL ? SECOND), 0, UTC_TIMESTAMP())',
        [$userId, $hash, $purpose, OTP_TTL_SECONDS]
    );

    send_otp_email($email, $code, $purpose);
    return $code;
}

/**
 * Verify a submitted code. Returns [ok(bool), message-key(string)].
 * On success the OTP row is consumed (deleted).
 */
function otp_verify(int $userId, string $purpose, string $code): array
{
    $row = row(
        'SELECT id, code_hash, attempts, (expires_at < UTC_TIMESTAMP()) AS expired
         FROM email_otps
         WHERE user_id = ? AND purpose = ?
         ORDER BY id DESC LIMIT 1',
        [$userId, $purpose]
    );

    if (!$row) {
        return [false, 'otp_none'];
    }
    if ((int)$row['expired'] === 1) {
        q('DELETE FROM email_otps WHERE id = ?', [$row['id']]);
        return [false, 'otp_expired'];
    }
    if ((int)$row['attempts'] >= OTP_MAX_ATTEMPTS) {
        q('DELETE FROM email_otps WHERE id = ?', [$row['id']]);
        return [false, 'otp_too_many'];
    }

    if (!password_verify($code, $row['code_hash'])) {
        q('UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?', [$row['id']]);
        return [false, 'otp_wrong'];
    }

    // Success — consume the code.
    q('DELETE FROM email_otps WHERE id = ?', [$row['id']]);
    return [true, 'otp_ok'];
}
