<?php
/**
 * Blood-request board helpers: lazy expiry and donor matching.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/eligibility.php';

/**
 * Lazily expire open requests whose needed_by date has passed.
 * Computed/persisted at read time — no cron.
 */
function expire_old_requests(): void
{
    q("UPDATE blood_requests
       SET status = 'expired'
       WHERE status = 'open' AND needed_by IS NOT NULL AND needed_by < CURDATE()");
}

/**
 * Find eligible, available, verified donors matching a request's blood group
 * (and, when given, prioritising the same district first).
 *
 * @return array donor rows (id, name, blood_group, district, upazila, ...)
 */
function match_donors(string $bloodGroup, string $district = '', int $limit = 50): array
{
    if (!validate_blood_group($bloodGroup)) {
        return [];
    }
    [$eligFrag, $eligParams] = eligibility_sql_fragment('u');
    $limit = max(1, min(200, $limit));

    $params = [$bloodGroup];
    $order  = 'ORDER BY u.name ASC';
    if ($district !== '') {
        // Same-district donors first.
        $order = 'ORDER BY (u.district = ?) DESC, u.name ASC';
    }

    $sql = "SELECT u.id, u.name, u.email, u.blood_group, u.district, u.upazila,
                   u.union_name, u.ward_no, u.avatar,
                   u.show_phone, u.show_address, u.phone, u.last_donation_date
            FROM users u
            WHERE u.role='donor' AND u.email_verified_at IS NOT NULL
              AND u.is_available=1 AND u.is_blocked=0
              AND u.blood_group = ?
              AND $eligFrag
            $order
            LIMIT $limit";

    // Param order: blood_group, elig(3), [district for ORDER]
    $bind = $params;
    array_push($bind, ...$eligParams);
    if ($district !== '') {
        $bind[] = $district;
    }
    return all($sql, $bind);
}
