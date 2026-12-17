<?php
/**
 * Application bootstrap. Every page starts with:
 *
 *     require_once __DIR__ . '/includes/bootstrap.php';   // adjust depth
 *
 * Responsibilities: load config, start a secure session, set timezone,
 * and load the DB layer, helpers, csrf, and i18n.
 */

require_once __DIR__ . '/../config.php';

// ---------------------------------------------------------------------------
// Timezone. Storage is UTC; display code converts to Asia/Dhaka explicitly.
// PHP default is UTC so DATE()/time() math stays UTC-consistent.
// ---------------------------------------------------------------------------
date_default_timezone_set('UTC');

// ---------------------------------------------------------------------------
// Secure session
// ---------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $secure = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443)
    );
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('BBSESSID');
    session_start();
}

// ---------------------------------------------------------------------------
// Content Security Policy with a per-request nonce. Every inline script
// block carries a nonce attribute filled from csp_nonce(), so 'unsafe-inline'
// is no longer needed for scripts. (style-src still allows inline styles,
// because pages use style="" attributes.)
// ---------------------------------------------------------------------------
function csp_nonce(): string
{
    static $nonce = null;
    if ($nonce === null) {
        $nonce = base64_encode(random_bytes(16));
    }
    return $nonce;
}

if (!headers_sent()) {
    $cdn = 'https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://unpkg.com';
    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'nonce-" . csp_nonce() . "' {$cdn}; "
        . "style-src 'self' 'unsafe-inline' {$cdn}; "
        . "font-src 'self' data: https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; "
        . "img-src 'self' data:; connect-src 'self'; form-action 'self'; "
        . "base-uri 'self'; object-src 'none'; frame-ancestors 'none'");
}

/**
 * Regenerate the session id — call on any privilege change (login/logout)
 * to defend against session fixation.
 */
function session_regenerate(): void
{
    session_regenerate_id(true);
}

// ---------------------------------------------------------------------------
// Core libraries
// ---------------------------------------------------------------------------
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/i18n.php';

// ?lang=bn|en picks the language (the hreflang links in includes/meta.php
// point at these URLs, so search engines can index both versions).
if (isset($_GET['lang']) && in_array($_GET['lang'], ['bn', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
// Default language on first visit.
if (empty($_SESSION['lang'])) {
    $_SESSION['lang'] = 'bn';
}
