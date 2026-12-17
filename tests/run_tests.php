<?php
/**
 * Small dependency-free checks for the security helpers.
 * Run from the project folder:  php tests/run_tests.php
 * No database is needed.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$failed = 0;
$total  = 0;

function check(string $name, bool $ok): void
{
    global $failed, $total;
    $total++;
    if (!$ok) {
        $failed++;
    }
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}

// set_lang.php redirect target
check('local page kept',           safe_local_page('/search.php?bg=A%2B') === 'search.php?bg=A%2B');
check('subfolder path trimmed',    safe_local_page('/rokto-blood-bank/donor.php?id=3') === 'donor.php?id=3');
check('protocol-relative blocked', safe_local_page('//evil.com/x') === 'home.php');
check('backslash trick blocked',   safe_local_page('/\\evil.com') === 'home.php');
check('slash-backslash blocked',   safe_local_page('/\\/evil.com') === 'home.php');
check('javascript: blocked',       safe_local_page('javascript:alert(1)') === 'home.php');

// login.php ?next=
check('next with query allowed',   is_safe_next('request_view.php?id=5'));
check('next plain page allowed',   is_safe_next('dashboard.php'));
check('next other site rejected',  !is_safe_next('//evil.com'));
check('next slash in query rejected', !is_safe_next('x.php?a=//evil.com'));
check('next backslash rejected',   !is_safe_next('x.php?\\evil.com'));

// social links in settings/footer
check('https link ok',             is_http_url('https://facebook.com/page'));
check('javascript link rejected',  !is_http_url('javascript://x%0Aalert(1)'));
check('data link rejected',        !is_http_url('data:text/html,hi'));

// CSV export
check('formula cell neutralised',  csv_safe('=HYPERLINK("x")') === "'=HYPERLINK(\"x\")");
check('plus cell neutralised',     csv_safe('+1') === "'+1");
check('normal cell unchanged',     csv_safe('Rahim') === 'Rahim');
check('number unchanged',          csv_safe(42) === 42);

// input validators
check('valid BD phone',            validate_bd_phone('01712345678'));
check('short phone rejected',      !validate_bd_phone('0171234567'));
check('blood group ok',            validate_blood_group('AB-'));
check('fake blood group rejected', !validate_blood_group('C+'));

// session fingerprint changes with the password hash
$h1 = password_hash('one-password', PASSWORD_DEFAULT);
$h2 = password_hash('two-password', PASSWORD_DEFAULT);
check('fingerprint stable',        password_fingerprint($h1) === password_fingerprint($h1));
check('fingerprint changes',       password_fingerprint($h1) !== password_fingerprint($h2));

// Bangla and English dictionaries carry the same keys
$bn = require __DIR__ . '/../lang/bn.php';
$en = require __DIR__ . '/../lang/en.php';
check('every English key has Bangla',  array_diff_key($en, $bn) === []);
check('every Bangla key has English',  array_diff_key($bn, $en) === []);

echo PHP_EOL . ($total - $failed) . "/{$total} passed" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
