<?php
/**
 * Create (or reset) the admin account from the command line.
 *
 *   php tools/create_admin.php admin@example.com "Your Name" 01XXXXXXXXX
 *
 * A random temporary password is printed ONCE. On first login the admin
 * panel forces a password change (admin_must_change_password = 1).
 * This script refuses to run from a browser, and tools/.htaccess also
 * blocks web access to this folder.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';

$email = trim($argv[1] ?? '');
$name  = trim($argv[2] ?? 'Site Administrator');
$phone = trim($argv[3] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^01[3-9]\d{8}$/', $phone)) {
    fwrite(STDERR, "Usage: php tools/create_admin.php <email> \"<name>\" <11-digit phone>\n");
    exit(1);
}

// 16 random characters, readable enough to type once.
$tempPassword = substr(strtr(base64_encode(random_bytes(12)), '+/', 'Kx'), 0, 16);
$hash = password_hash($tempPassword, PASSWORD_DEFAULT);

$existing = row('SELECT id FROM users WHERE email = ?', [$email]);
if ($existing) {
    q("UPDATE users SET role = 'admin', name = ?, password_hash = ?, is_blocked = 0,
              email_verified_at = COALESCE(email_verified_at, UTC_TIMESTAMP())
       WHERE id = ?", [$name, $hash, (int)$existing['id']]);
} else {
    if (row('SELECT id FROM users WHERE phone = ?', [$phone])) {
        fwrite(STDERR, "That phone number is already used by another account.\n");
        exit(1);
    }
    q("INSERT INTO users (role, name, email, phone, password_hash, gender, email_verified_at)
       VALUES ('admin', ?, ?, ?, ?, 'other', UTC_TIMESTAMP())", [$name, $email, $phone, $hash]);
}

q("INSERT INTO settings (`key`, `value`) VALUES ('admin_must_change_password', '1')
   ON DUPLICATE KEY UPDATE `value` = '1'");

echo "Admin ready: {$email}\n";
echo "Temporary password (shown once): {$tempPassword}\n";
echo "Log in at admin/login.php — you will be asked to choose a new password.\n";
