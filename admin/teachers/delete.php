<?php
/**
 * ============================================================
 * Admin - Delete Teacher Handler (POST + CSRF)
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');

if (!is_post()) redirect('admin/teachers/index.php');
require_csrf('admin/teachers/index.php');

$id = (int)($_POST['id'] ?? 0);
$pdo = get_db();
$stmt = $pdo->prepare('SELECT user_id, full_name FROM teachers WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$t = $stmt->fetch();

if ($t) {
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([(int)$t['user_id']]);
    set_flash('success', "Teacher {$t['full_name']} deleted successfully.");
} else {
    set_flash('danger', 'Teacher not found.');
}

redirect('admin/teachers/index.php');
