<?php
/**
 * Donation eligibility — always computed at query time, never stored.
 *
 * WHO whole-blood intervals (admin-editable via settings):
 *   male   -> cooldown_days_male   (default 90)
 *   female -> cooldown_days_female (default 120)
 *   other  -> cooldown_days_other  (default 120)
 *
 * eligible = last_donation_date IS NULL
 *            OR today >= last_donation_date + cooldown days
 * The boundary day itself counts as eligible.
 */

require_once __DIR__ . '/db.php';

/**
 * Cooldown in days for a gender, from settings with safe fallbacks.
 */
function cooldown_days_for(string $gender): int
{
    switch ($gender) {
        case 'male':
            return (int)setting('cooldown_days_male', '90');
        case 'female':
            return (int)setting('cooldown_days_female', '120');
        default:
            return (int)setting('cooldown_days_other', '120');
    }
}

/**
 * Compute eligibility for a donor.
 *
 * @param string|null $lastDonationDate 'YYYY-MM-DD' or null
 * @param string      $gender           'male'|'female'|'other'
 * @param string|null $today            override for testing ('YYYY-MM-DD')
 *
 * @return array{
 *   eligible: bool,
 *   cooldown_days: int,
 *   days_since: ?int,
 *   days_remaining: int,
 *   next_eligible_date: ?string,
 *   progress_pct: int
 * }
 */
function compute_eligibility(?string $lastDonationDate, string $gender, ?string $today = null): array
{
    $cooldown = cooldown_days_for($gender);
    $todayObj = new DateTimeImmutable(($today ?? 'now'), new DateTimeZone('UTC'));
    $todayMid = $todayObj->setTime(0, 0, 0);

    if (empty($lastDonationDate) || $lastDonationDate === '0000-00-00') {
        return [
            'eligible'           => true,
            'cooldown_days'      => $cooldown,
            'days_since'         => null,
            'days_remaining'     => 0,
            'next_eligible_date' => null,
            'progress_pct'       => 100,
        ];
    }

    $last = new DateTimeImmutable($lastDonationDate, new DateTimeZone('UTC'));
    $last = $last->setTime(0, 0, 0);

    $daysSince = (int)$last->diff($todayMid)->format('%r%a');
    $next      = $last->modify("+{$cooldown} day");
    $eligible  = $todayMid >= $next;

    $daysRemaining = $eligible ? 0 : (int)$todayMid->diff($next)->format('%r%a');
    if ($daysRemaining < 0) {
        $daysRemaining = 0;
    }

    $progress = $cooldown > 0
        ? (int)floor(min(100, max(0, ($daysSince / $cooldown) * 100)))
        : 100;

    return [
        'eligible'           => $eligible,
        'cooldown_days'      => $cooldown,
        'days_since'         => $daysSince,
        'days_remaining'     => $daysRemaining,
        'next_eligible_date' => $next->format('Y-m-d'),
        'progress_pct'       => $progress,
    ];
}

/**
 * SQL fragment (and params) for "is this user eligible right now?", so search
 * queries can filter at the database. Assumes columns u.last_donation_date and
 * u.gender are available and the settings values are passed in.
 *
 * Usage:
 *   [$sqlFrag, $params] = eligibility_sql_fragment('u');
 *   ... WHERE ... AND $sqlFrag
 */
function eligibility_sql_fragment(string $alias = 'u'): array
{
    $male   = (int)setting('cooldown_days_male', '90');
    $female = (int)setting('cooldown_days_female', '120');
    $other  = (int)setting('cooldown_days_other', '120');

    $frag = "(
        {$alias}.last_donation_date IS NULL
        OR CURDATE() >= DATE_ADD({$alias}.last_donation_date, INTERVAL
             CASE {$alias}.gender
                 WHEN 'male'   THEN ?
                 WHEN 'female' THEN ?
                 ELSE ?
             END DAY)
    )";

    return [$frag, [$male, $female, $other]];
}
