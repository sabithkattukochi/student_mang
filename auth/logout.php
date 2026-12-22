<?php
/**
 * ============================================================
 * Logout Handler
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';

logout_user();
session_start();
set_flash('info', 'You have been signed out securely.');
redirect('auth/login.php');
