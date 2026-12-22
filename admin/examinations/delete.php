<?php
/**
 * ============================================================
 * Admin - Delete Examination Handler (POST + CSRF)
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');

if (!is_post()) redirect('admin/examinations/index.php');
require_csrf('admin/examinations/index.php');

$id = (int)($_POST['id'] ?? 0);
get_db()->prepare('DELETE FROM exams WHERE id = ?')->execute([$id]);
set_flash('success', 'Examination and associated marks deleted.');
redirect('admin/examinations/index.php');
