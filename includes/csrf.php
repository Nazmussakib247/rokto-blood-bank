<?php
/**
 * CSRF protection.
 *
 *   csrf_token()  -> current token (created once per session)
 *   csrf_field()  -> hidden <input> for forms
 *   csrf_verify() -> validate the submitted token; sends 419 and stops on failure
 *
 * Assumes a session has already been started (bootstrap.php does this).
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify the token from POST (field name "csrf_token" or X-CSRF-Token header).
 * On failure: respond 419 and terminate.
 */
function csrf_verify(): void
{
    $sent = $_POST['csrf_token']
        ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $stored = $_SESSION['csrf_token'] ?? '';

    if ($sent === '' || $stored === '' || !hash_equals($stored, (string)$sent)) {
        http_response_code(419);
        header('Content-Type: text/plain; charset=utf-8');
        // Keep the message generic; t() may not be loaded on all callers.
        exit('419 — Invalid or missing CSRF token. Please reload the page and try again.');
    }
}
