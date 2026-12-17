<?php
/**
 * Application configuration.
 *
 * Loads environment values from the git-ignored env.php (falls back to
 * env.example.php only so a fresh checkout does not fatal before setup),
 * defines constants, and configures error handling based on APP_ENV.
 *
 * This file no longer opens any database connection or defines a DB class —
 * that lives in includes/db.php. It is safe to require from anywhere.
 */

if (defined('APP_CONFIG_LOADED')) {
    return;
}
define('APP_CONFIG_LOADED', true);

define('APP_ROOT', __DIR__);

// ---------------------------------------------------------------------------
// Load environment
// ---------------------------------------------------------------------------
$envFile = APP_ROOT . '/env.php';
if (!is_file($envFile)) {
    $envFile = APP_ROOT . '/env.example.php';
}
$env = require $envFile;
if (!is_array($env)) {
    http_response_code(500);
    exit('Configuration error: env file did not return an array.');
}

// ---------------------------------------------------------------------------
// Constants
// ---------------------------------------------------------------------------
define('APP_ENV',   $env['APP_ENV']   ?? 'prod');
define('BASE_URL',  rtrim($env['BASE_URL'] ?? '', '/'));

define('DB_HOST',   $env['DB_HOST']    ?? '127.0.0.1');
define('DB_PORT',   (int)($env['DB_PORT'] ?? 3306));
define('DB_NAME',   $env['DB_NAME']    ?? '');
define('DB_USER',   $env['DB_USER']    ?? '');
define('DB_PASS',   $env['DB_PASS']    ?? '');
define('DB_CHARSET',$env['DB_CHARSET'] ?? 'utf8mb4');

define('SMTP_HOST', $env['SMTP_HOST']  ?? '');
define('SMTP_PORT', (int)($env['SMTP_PORT'] ?? 587));
define('SMTP_USER', $env['SMTP_USER']  ?? '');
define('SMTP_PASS', $env['SMTP_PASS']  ?? '');
define('SMTP_FROM', $env['SMTP_FROM']  ?? '');
define('SMTP_FROM_NAME', $env['SMTP_FROM_NAME'] ?? 'রক্ত');
define('SMTP_SECURE',    $env['SMTP_SECURE']    ?? 'tls');

// Directory for log files (protected by .htaccess).
define('LOG_DIR', APP_ROOT . '/logs');

// ---------------------------------------------------------------------------
// Error handling. Errors are never suppressed globally: dev shows them on
// screen, prod hides them from users and logs to /logs/app.log instead.
// ---------------------------------------------------------------------------
error_reporting(E_ALL);
if (APP_ENV === 'dev') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    if (!is_dir(LOG_DIR)) {
        @mkdir(LOG_DIR, 0750, true);
    }
    ini_set('error_log', LOG_DIR . '/app.log');
}
