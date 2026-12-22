<?php
/**
 * ============================================================
 * Admin - Delete Subject Handler (POST + CSRF)
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');

if (!is_post()) redirect('admin/subjects/index.php');
require_csrf('admin/subjects/index.php');

$id = (int)($_POST['id'] ?? 0);
get_db()->prepare('DELETE FROM subjects WHERE id = ?')->execute([$id]);
set_flash('success', 'Subject deleted successfully.');
redirect('admin/subjects/index.php');
