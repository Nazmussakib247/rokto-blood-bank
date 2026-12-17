<?php
/**
 * Environment configuration TEMPLATE.
 *
 * Copy this file to `env.php` (same directory) and fill in real values.
 * `env.php` is git-ignored and must NEVER be committed.
 *
 * On shared hosting this file sits under the web root, so it is additionally
 * protected: it only defines an array and produces no output, and PHP source
 * is never served as plain text by a correctly configured server.
 */

return [
    // Application environment: 'dev' or 'prod'.
    // 'dev'  -> errors shown on screen.
    // 'prod' -> errors hidden, logged to /logs/app.log.
    'APP_ENV'   => 'dev',

    // Base URL of the site, no trailing slash. Used for absolute links / redirects.
    // Example: 'https://example.com' or 'http://localhost/rokto-blood-bank'.
    'BASE_URL'  => 'http://localhost/rokto-blood-bank',

    // Database (PDO / MySQL or MariaDB).
    'DB_HOST'   => '127.0.0.1',
    'DB_PORT'   => 3306,
    'DB_NAME'   => 'blood_donation',
    'DB_USER'   => 'root',
    'DB_PASS'   => '',
    'DB_CHARSET'=> 'utf8mb4',

    // SMTP credentials for email OTP.
    // Leave SMTP_HOST empty in dev: OTP codes are written to /logs/mail.log instead.
    'SMTP_HOST' => '',
    'SMTP_PORT' => 587,
    'SMTP_USER' => '',
    'SMTP_PASS' => '',
    'SMTP_FROM' => 'no-reply@example.com',
    'SMTP_FROM_NAME' => 'রক্ত',
    'SMTP_SECURE'    => 'tls', // 'tls' | 'ssl' | ''
];
