<?php
/**
 * ============================================================
 * Entry Point Router
 * ============================================================
 * Redirects authenticated users to their role dashboard,
 * or guests to the login screen.
 */

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user) {
    redirect(role_dashboard_path($user['role']));
}

redirect('auth/login.php');
