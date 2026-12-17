<?php
/**
 * /admin/ entry: send admins to the dashboard, everyone else to the
 * admin sign-in page (instead of a bare 403 for the folder).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

redirect(is_admin() ? 'dashboard.php' : 'login.php');
