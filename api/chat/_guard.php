<?php
/**
 * Shared guard for all chat API endpoints.
 *   chat_guard(true)  -> require POST + valid CSRF
 *   chat_guard(false) -> read endpoint
 * Returns the authenticated user id. Only verified, non-blocked users may chat.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/chat.php';

header('Content-Type: application/json; charset=utf-8');

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function chat_guard(bool $post): int
{
    if (!is_logged_in()) {
        json_out(['success' => false, 'error' => 'auth_required'], 401);
    }
    if (!is_verified()) {
        json_out(['success' => false, 'error' => 'verify_required'], 403);
    }
    if ($post) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_out(['success' => false, 'error' => 'method'], 405);
        }
        csrf_verify(); // sends 419 on failure
    }
    return (int)current_user_id();
}
