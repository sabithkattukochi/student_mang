<?php
/**
 * ============================================================
 * Admin - Delete Student Handler (POST + CSRF)
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');

if (!is_post()) {
    redirect('admin/students/index.php');
}
require_csrf('admin/students/index.php');

$id = (int)($_POST['id'] ?? 0);
$pdo = get_db();

$stmt = $pdo->prepare('SELECT id, user_id, student_id, full_name, photo FROM students WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('danger', 'Student record not found.');
    redirect('admin/students/index.php');
}

try {
    // Deleting the linked `users` row cascades to `students`, `attendance`, and `marks`
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([(int)$student['user_id']]);
    delete_student_photo($student['photo']);
    set_flash('success', "Student {$student['full_name']} ({$student['student_id']}) has been deleted.");
} catch (Throwable $e) {
    set_flash('danger', 'Could not delete student: ' . (APP_DEBUG ? $e->getMessage() : 'Database error.'));
}

redirect('admin/students/index.php');
