<?php
/**
 * Authentication / session helpers.
 *
 *   auth_user()        -> current user row (assoc) or null, cached per request
 *   is_logged_in()     -> bool
 *   current_user_id()  -> int|null
 *   is_verified()      -> bool (email verified)
 *   login_user($id)    -> establish session (regenerates id — fixation defence)
 *   logout_user()      -> destroy session
 *   require_login()    -> redirect guests to login.php
 *   require_guest()    -> redirect logged-in users to dashboard.php
 *   require_admin()    -> 403 for non-admins
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/**
 * Load (and cache) the current user for this request.
 */
function auth_user(): ?array
{
    static $cached = false;
    static $user = null;

    if ($cached) {
        return $user;
    }
    $cached = true;

    $uid = $_SESSION['uid'] ?? null;
    if (!$uid) {
        $user = null;
        return null;
    }

    $user = row('SELECT * FROM users WHERE id = ? LIMIT 1', [(int)$uid]);

    // Session points at a deleted or blocked account — drop it.
    if (!$user || (int)$user['is_blocked'] === 1) {
        logout_user();
        $user = null;
        return null;
    }

    // Password changed or reset since this session logged in -> sign it out.
    // (Older sessions without a fingerprint get one now instead of being dropped.)
    $fp = password_fingerprint($user['password_hash']);
    if (isset($_SESSION['pwfp']) && !hash_equals($_SESSION['pwfp'], $fp)) {
        end_login_session();
        $user = null;
        return null;
    }
    $_SESSION['pwfp'] = $fp;

    // Idle timeout: two hours without any request ends the session.
    $now = time();
    if (isset($_SESSION['last_seen']) && $now - (int)$_SESSION['last_seen'] > SESSION_IDLE_SECONDS) {
        end_login_session();
        $user = null;
        return null;
    }
    $_SESSION['last_seen'] = $now;

    return $user;
}

const SESSION_IDLE_SECONDS = 7200;

/**
 * Short fingerprint of the stored password hash. Kept in the session so a
 * password change or reset signs out every other session of that user.
 */
function password_fingerprint(string $hash): string
{
    return substr(hash('sha256', $hash), 0, 32);
}

/**
 * Call after changing the CURRENT user's password, so this session stays in.
 */
function remember_password_fingerprint(string $newHash): void
{
    $_SESSION['pwfp'] = password_fingerprint($newHash);
}

/**
 * Sign the user out of this session but keep the session itself, so the
 * page can still show forms (CSRF token) and flash messages.
 */
function end_login_session(): void
{
    unset($_SESSION['uid'], $_SESSION['pwfp'], $_SESSION['last_seen']);
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }
}

function is_logged_in(): bool
{
    return auth_user() !== null;
}

function current_user_id(): ?int
{
    $u = auth_user();
    return $u ? (int)$u['id'] : null;
}

function is_admin(): bool
{
    $u = auth_user();
    return $u !== null && $u['role'] === 'admin';
}

function is_verified(): bool
{
    $u = auth_user();
    return $u !== null && !empty($u['email_verified_at']);
}

/**
 * Establish a logged-in session for the given user id.
 * Regenerates the session id to defend against session fixation.
 */
function login_user(int $userId): void
{
    if (function_exists('session_regenerate')) {
        session_regenerate();
    } else {
        session_regenerate_id(true);
    }
    $_SESSION['uid'] = $userId;
    $_SESSION['last_seen'] = time();
    $u = row('SELECT password_hash FROM users WHERE id = ?', [$userId]);
    if ($u) {
        remember_password_fingerprint($u['password_hash']);
    }
}

/**
 * Destroy the current session completely.
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Guests are redirected to login (with a return target).
 */
function require_login(): void
{
    if (!is_logged_in()) {
        // Keep the query string too, so request_view.php?id=5 comes back to id=5.
        $target = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
        if (($_SERVER['QUERY_STRING'] ?? '') !== '') {
            $target .= '?' . $_SERVER['QUERY_STRING'];
        }
        redirect('login.php?next=' . rawurlencode($target));
    }
}

/**
 * Logged-in users are redirected away from guest-only pages (login/register).
 */
function require_guest(): void
{
    if (is_logged_in()) {
        redirect('dashboard.php');
    }
}

/**
 * Admin-only guard.
 */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('403 — Admins only.');
    }
    // A temporary password (from tools/create_admin.php) must be replaced first.
    if (setting('admin_must_change_password', '0') === '1'
        && basename($_SERVER['PHP_SELF'] ?? '') !== 'settings.php') {
        redirect('settings.php');
    }
}
