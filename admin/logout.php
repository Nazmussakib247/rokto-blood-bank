<?php
/**
 * Admin logout. POST + CSRF only, then the shared logout_user() destroys
 * the session and clears the cookie.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
csrf_verify();

logout_user();
redirect('login.php');
