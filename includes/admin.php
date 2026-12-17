<?php
/**
 * Admin-panel helpers: audit logging and small shared utilities.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/**
 * Record an admin action in the audit log. Never throws.
 *
 * @param string   $action     short verb, e.g. 'user.block'
 * @param string   $targetType 'user' | 'request' | 'contact' | 'report' | 'setting'
 * @param int|null $targetId   affected row id
 * @param string   $detail     free-text context
 */
function admin_log(string $action, string $targetType = '', ?int $targetId = null, string $detail = ''): void
{
    try {
        q(
            'INSERT INTO admin_activity_log (admin_id, action, target_type, target_id, detail)
             VALUES (?, ?, ?, ?, ?)',
            [current_user_id(), $action, ($targetType ?: null), $targetId, ($detail ?: null)]
        );
    } catch (Throwable $e) {
        error_log('admin_log: ' . $e->getMessage());
    }
}

/**
 * Read the most recent admin activity entries.
 */
function admin_recent_activity(int $limit = 20): array
{
    $limit = max(1, min(100, $limit));
    return all(
        "SELECT l.*, u.name AS admin_name
         FROM admin_activity_log l
         LEFT JOIN users u ON u.id = l.admin_id
         ORDER BY l.id DESC LIMIT {$limit}"
    );
}

/**
 * Persist a settings key/value pair (upsert) and clear the request cache.
 */
function setting_save(string $key, ?string $value): void
{
    q(
        'INSERT INTO settings (`key`, `value`) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
        [$key, $value]
    );
}

/**
 * Build a query string preserving current GET filters, overriding some keys.
 */
function admin_qs(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    return $params ? '?' . http_build_query($params) : '';
}

/**
 * Render simple Bootstrap pagination for admin tables.
 */
function admin_pagination(int $page, int $pages): string
{
    if ($pages < 2) {
        return '';
    }
    $html  = '<nav><ul class="pagination pagination-sm mb-0">';
    $start = max(1, $page - 2);
    $end   = min($pages, $page + 2);

    if ($page > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e(admin_qs(['p' => $page - 1])) . '">&laquo;</a></li>';
    }
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $page ? ' active' : '';
        $html  .= '<li class="page-item' . $active . '"><a class="page-link" href="'
                . e(admin_qs(['p' => $i])) . '">' . $i . '</a></li>';
    }
    if ($page < $pages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e(admin_qs(['p' => $page + 1])) . '">&raquo;</a></li>';
    }
    return $html . '</ul></nav>';
}
