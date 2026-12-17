<?php
/**
 * Blood-group compatibility helpers.
 *
 * donor_groups_for_recipient($rh): the set of donor blood groups whose red
 * cells a recipient of group $rh can safely receive. Used by search to offer
 * "these groups can also donate to X".
 */

/**
 * Recipient => compatible donor groups (red-cell compatibility).
 */
function donor_groups_for_recipient(string $recipient): array
{
    $map = [
        'A+'  => ['A+', 'A-', 'O+', 'O-'],
        'A-'  => ['A-', 'O-'],
        'B+'  => ['B+', 'B-', 'O+', 'O-'],
        'B-'  => ['B-', 'O-'],
        'AB+' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
        'AB-' => ['A-', 'B-', 'AB-', 'O-'],
        'O+'  => ['O+', 'O-'],
        'O-'  => ['O-'],
    ];
    return $map[$recipient] ?? [];
}

/**
 * Compatible donor groups EXCLUDING the exact requested group (for the
 * "also compatible" hint).
 */
function compatible_other_groups(string $recipient): array
{
    return array_values(array_filter(
        donor_groups_for_recipient($recipient),
        static fn ($g) => $g !== $recipient
    ));
}

/**
 * Fuzzy "last donated" label — never an exact date.
 * Returns a translation-ready array [key, vars].
 */
function fuzzy_last_donated(?string $lastDonationDate): array
{
    if (empty($lastDonationDate)) {
        return ['last_never', []];
    }
    $last = new DateTimeImmutable($lastDonationDate, new DateTimeZone('UTC'));
    $now  = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $days = (int)$last->diff($now)->days;

    if ($days < 30) {
        return ['last_recent', []];
    }
    $months = (int)floor($days / 30);
    if ($months < 12) {
        return ['last_months', ['n' => $months]];
    }
    $years = (int)floor($months / 12);
    return ['last_years', ['n' => $years]];
}
