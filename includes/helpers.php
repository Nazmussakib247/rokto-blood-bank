<?php
/**
 * General-purpose helpers: escaping, redirects, flash messages, validation,
 * client IP, and DB-backed rate limiting.
 *
 * Loaded by bootstrap.php. Do NOT also load includes/functions.php on the
 * same request — these supersede the old helpers.
 */

require_once __DIR__ . '/db.php';

/**
 * HTML-escape output. Use on EVERY piece of user data rendered into HTML.
 */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirect and stop. Relative paths are resolved as-is (same host).
 */
function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

// ---------------------------------------------------------------------------
// Flash messages
// ---------------------------------------------------------------------------

/**
 * Queue a flash message. $type: success|error|warning|info.
 */
function flash(string $type, string $message): void
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Pull and clear all flash messages.
 */
function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($f) ? $f : [];
}

/**
 * Render queued flash messages as Bootstrap alerts.
 */
function render_flashes(): string
{
    $map = [
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        'info'    => 'alert-info',
    ];
    $html = '';
    foreach (get_flashes() as $f) {
        $cls = $map[$f['type']] ?? 'alert-info';
        // data-toastable lets footer.php upgrade these into Bootstrap toasts;
        // without JS they still render as ordinary dismissible alerts.
        $html .= '<div class="alert ' . $cls . ' alert-dismissible fade show" role="alert" data-toastable>'
              . e($f['message'])
              . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
              . '</div>';
    }
    return $html;
}

// ---------------------------------------------------------------------------
// Validation
// ---------------------------------------------------------------------------

/**
 * Valid Bangladeshi 11-digit mobile number: 01[3-9]xxxxxxxx.
 */
function validate_bd_phone(string $phone): bool
{
    return (bool)preg_match('/^01[3-9][0-9]{8}$/', $phone);
}

function validate_blood_group(string $group): bool
{
    return in_array($group, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true);
}

function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Stop spreadsheet formula injection: a cell that starts with = + - @ (or a
 * tab / carriage return) would run as a formula when the admin opens the file
 * in Excel. Prefixing a single quote makes it plain text.
 */
function csv_safe($value)
{
    if (is_string($value) && $value !== '' && strpbrk($value[0], "=+-@\t\r") !== false) {
        return "'" . $value;
    }
    return $value;
}

/**
 * Turn a "go back to" value into a page of this site: just the file name
 * plus its query string, e.g. "/myapp/donor.php?id=3" -> "donor.php?id=3".
 * Anything else (//evil.com, /\evil.com, javascript:...) becomes home.php.
 */
function safe_local_page(string $to, string $fallback = 'home.php'): string
{
    $parts = parse_url($to);
    if ($parts === false) {
        return $fallback;
    }
    $page = basename(str_replace('\\', '/', (string)($parts['path'] ?? '')));
    if (!preg_match('/^[A-Za-z0-9_\-]+\.php$/', $page)) {
        return $fallback;
    }
    return $page . (isset($parts['query']) ? '?' . $parts['query'] : '');
}

/**
 * Is $next a safe "after login" target? Only a page of this site, with an
 * optional query string (e.g. "request_view.php?id=5"). No slashes at all,
 * so it can never point at another site.
 */
function is_safe_next(string $next): bool
{
    return (bool)preg_match('~^[a-zA-Z0-9_\-]+\.php(\?[^\s\\\\/]*)?$~', $next);
}

/**
 * A normal web link: http:// or https:// only. FILTER_VALIDATE_URL alone
 * also accepts things like "javascript://x%0Aalert(1)".
 */
function is_http_url(string $url): bool
{
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return $scheme === 'http' || $scheme === 'https';
}

// ---------------------------------------------------------------------------
// Client IP (packed to 16 bytes for storage in rate_limits.ip VARBINARY(16))
// ---------------------------------------------------------------------------

/**
 * Best-effort client IP string.
 */
function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Packed binary form of the client IP (IPv4 or IPv6), 4 or 16 bytes.
 * Falls back to a zeroed 16-byte string if unparseable.
 */
function client_ip_bin(): string
{
    $packed = @inet_pton(client_ip());
    return $packed !== false ? $packed : str_repeat("\0", 16);
}

// ---------------------------------------------------------------------------
// Rate limiting (DB-backed, no cron; lazy cleanup on each call)
// ---------------------------------------------------------------------------

/**
 * Returns true if the action is allowed, false if the limit is exceeded.
 * Records the attempt when allowed.
 *
 * @param string $action  short action key, e.g. 'login', 'register'
 * @param int    $max     max attempts within the window
 * @param int    $window  window length in seconds
 */
function rate_limit(string $action, int $max, int $window): bool
{
    $ipBin = client_ip_bin();

    // Lazy cleanup: drop rows older than 1 day on each call.
    q('DELETE FROM rate_limits WHERE created_at < (UTC_TIMESTAMP() - INTERVAL 1 DAY)');

    // Count attempts for this ip+action within the window.
    $r = row(
        'SELECT COUNT(*) AS c FROM rate_limits
         WHERE ip = ? AND action = ?
           AND created_at >= (UTC_TIMESTAMP() - INTERVAL ? SECOND)',
        [$ipBin, $action, $window]
    );
    $count = (int)($r['c'] ?? 0);

    if ($count >= $max) {
        return false;
    }

    q('INSERT INTO rate_limits (ip, action, created_at) VALUES (?, ?, UTC_TIMESTAMP())',
        [$ipBin, $action]);

    return true;
}
