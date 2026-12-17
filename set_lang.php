<?php
/**
 * Language switcher: set_lang.php?l=en|bn[&to=page.php?query]
 * Stores the choice in the session and redirects back.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$l = $_GET['l'] ?? 'bn';
if (!in_array($l, ['bn', 'en'], true)) {
    $l = 'bn';
}
$_SESSION['lang'] = $l;

// Redirect back to a page of THIS site only (see safe_local_page()).
// Keeping just the file name also makes it work when the app is in a subfolder.
$to = (string)($_GET['to'] ?? ($_SERVER['HTTP_REFERER'] ?? 'home.php'));
redirect(safe_local_page($to));
