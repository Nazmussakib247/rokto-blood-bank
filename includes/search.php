<?php
/**
 * Donor search — the privacy- and eligibility-aware query used by both
 * search.php (HTML) and api/search_donors.php (JSON).
 *
 * Ineligible, unverified, unavailable and blocked donors are excluded at the
 * SQL level so they never appear anywhere.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/eligibility.php';
require_once __DIR__ . '/blood.php';
require_once __DIR__ . '/upload.php';

const SEARCH_PER_PAGE = 20;

/**
 * Run a donor search.
 *
 * @param array $groups   one or more exact blood groups to match (already validated)
 * @param string $district optional district name filter
 * @param string $upazila  optional upazila name filter
 * @param int $page        1-based page
 * @return array{rows: array, total: int, page: int, pages: int}
 */
function donor_search(
    array  $groups,
    string $district,
    string $upazila,
    int    $page,
    string $union   = '',
    string $ward    = '',
    string $donated = ''
): array {
    $groups = array_values(array_filter($groups, 'validate_blood_group'));
    if (!$groups) {
        return ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 0];
    }
    $page    = max(1, $page);
    $perPage = SEARCH_PER_PAGE;
    $offset  = ($page - 1) * $perPage;

    [$eligFrag, $eligParams] = eligibility_sql_fragment('u');

    $where  = "u.role='donor' AND u.email_verified_at IS NOT NULL
               AND u.is_available=1 AND u.is_blocked=0";
    $params = [];

    $ph = implode(',', array_fill(0, count($groups), '?'));
    $where .= " AND u.blood_group IN ($ph)";
    array_push($params, ...$groups);

    if ($district !== '') { $where .= ' AND u.district = ?';   $params[] = $district; }
    if ($upazila  !== '') { $where .= ' AND u.upazila = ?';    $params[] = $upazila; }
    if ($union    !== '') { $where .= ' AND u.union_name = ?'; $params[] = $union; }
    if ($ward     !== '' && ctype_digit($ward)) {
        $where .= ' AND u.ward_no = ?';
        $params[] = (int)$ward;
    }

    // Donation-history filter (independent of the eligibility gate).
    switch ($donated) {
        case 'never':
            $where .= ' AND u.last_donation_date IS NULL';
            break;
        case '6m':
            $where .= ' AND u.last_donation_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)';
            break;
        case '1y':
            $where .= ' AND u.last_donation_date >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)';
            break;
    }

    $where .= ' AND ' . $eligFrag;
    array_push($params, ...$eligParams);

    $total = (int)(row("SELECT COUNT(*) AS c FROM users u WHERE $where", $params)['c'] ?? 0);

    $rows = all(
        "SELECT u.id, u.name, u.blood_group, u.district, u.upazila, u.union_name, u.ward_no,
                u.phone, u.email, u.avatar, u.show_phone, u.show_address, u.last_donation_date
         FROM users u
         WHERE $where
         ORDER BY u.name ASC
         LIMIT $perPage OFFSET $offset",
        $params
    );

    return [
        'rows'  => $rows,
        'total' => $total,
        'page'  => $page,
        'pages' => (int)ceil($total / $perPage),
    ];
}

/**
 * Sample donors added by sql/demo_donors.sql use demoN@example.com.
 */
function is_demo_email(?string $email): bool
{
    return $email !== null && preg_match('/^demo\d+@example\.com$/i', $email) === 1;
}

/**
 * Reduce a raw donor row to a privacy-respecting public view.
 * The phone key is present ONLY when it may be shown to this viewer.
 *
 * @param array $r            raw donor row
 * @param bool  $viewerLoggedIn whether the viewer is authenticated
 * @param bool  $viewerVerified whether the viewer has verified their email
 */
function donor_public_view(array $r, bool $viewerLoggedIn, bool $viewerVerified = false): array
{
    [$lk, $lv] = fuzzy_last_donated($r['last_donation_date'] ?? null);

    $view = [
        'id'           => (int)$r['id'],
        'name'         => $r['name'],
        'blood_group'  => $r['blood_group'],
        'district'     => $r['district'],
        'area'         => ((int)$r['show_address'] === 1) ? ($r['upazila'] ?: null) : null,
        'union'        => ((int)$r['show_address'] === 1) ? (($r['union_name'] ?? '') ?: null) : null,
        'ward'         => ((int)$r['show_address'] === 1) ? (($r['ward_no'] ?? null) ? (int)$r['ward_no'] : null) : null,
        'avatar'       => avatar_url($r['avatar'] ?? null),
        'last_donated' => t($lk, $lv),
        'show_phone'   => (int)$r['show_phone'] === 1,
        // Chat is offered when the phone is hidden, or when the viewer can
        // already see the phone (signed in and verified). Demo donors are
        // sample data nobody reads, so they never get a message button.
        'can_message'  => !is_demo_email($r['email'] ?? null)
                          && ((int)$r['show_phone'] === 0 || ($viewerLoggedIn && $viewerVerified)),
        'phone_login_required'  => false,
        'phone_verify_required' => false,
    ];

    if ((int)$r['show_phone'] === 1) {
        if ($viewerLoggedIn && $viewerVerified) {
            $view['phone'] = $r['phone']; // only exposed to verified, logged-in viewers
        } elseif ($viewerLoggedIn) {
            $view['phone_verify_required'] = true; // fresh sign-ups must verify first
        } else {
            $view['phone_login_required'] = true;
        }
    }
    // When show_phone === 0, no phone key is ever added.

    return $view;
}
