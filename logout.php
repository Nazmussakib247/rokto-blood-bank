<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

// Logout only on POST with a valid CSRF token, so another site can't log
// people out with a hidden <img src="logout.php">.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(is_logged_in() ? 'dashboard.php' : 'home.php');
}
csrf_verify();

logout_user();
// Start a fresh session just to carry the flash message.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
flash('info', t('flash_logged_out'));
redirect('home.php');
