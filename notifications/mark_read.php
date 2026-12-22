<?php
/**
 * ============================================================
 * Mark Notifications as Read (POST + CSRF Protected)
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';

$user = require_login();

if (!is_post()) {
    redirect(role_dashboard_path($user['role']));
}

require_csrf(role_dashboard_path($user['role']));

$pdo = get_db();
$action = $_POST['action'] ?? 'all';

if ($action === 'all') {
    $stmt = $pdo->prepare(
        "UPDATE notifications SET is_read = 1
         WHERE user_id = ? OR (user_id IS NULL AND (target_role = ? OR target_role = 'all'))"
    );
    $stmt->execute([(int)$user['id'], $user['role']]);
} elseif ($action === 'single' && !empty($_POST['id'])) {
    $stmt = $pdo->prepare(
        "UPDATE notifications SET is_read = 1
         WHERE id = ? AND (user_id = ? OR (user_id IS NULL AND (target_role = ? OR target_role = 'all')))"
    );
    $stmt->execute([(int)$_POST['id'], (int)$user['id'], $user['role']]);
}

$fallback = url(role_dashboard_path($user['role']));
$returnTo = $_POST['redirect'] ?? '';
if ($returnTo !== '' && str_starts_with($returnTo, '/') && !str_starts_with($returnTo, '//')) {
    header('Location: ' . $returnTo);
    exit;
}

header('Location: ' . $fallback);
exit;
