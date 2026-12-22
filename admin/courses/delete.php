<?php
/**
 * ============================================================
 * Admin - Delete Course Handler (POST + CSRF)
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');

if (!is_post()) redirect('admin/courses/index.php');
require_csrf('admin/courses/index.php');

$id = (int)($_POST['id'] ?? 0);
$pdo = get_db();

$cntStmt = $pdo->prepare('SELECT COUNT(*) FROM students WHERE course_id = ?');
$cntStmt->execute([$id]);
if ((int)$cntStmt->fetchColumn() > 0) {
    set_flash('danger', 'Cannot delete this course because students are currently enrolled in it. Reassign or remove them first.');
    redirect('admin/courses/index.php');
}

$pdo->prepare('DELETE FROM courses WHERE id = ?')->execute([$id]);
set_flash('success', 'Course deleted successfully.');
redirect('admin/courses/index.php');
