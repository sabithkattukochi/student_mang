<?php
/**
 * ============================================================
 * Student - Personal Academic Report (Excel Download)
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('student');
$pdo = get_db();
$stuPk = (int)$user['student_pk'];

$stuStmt = $pdo->prepare("SELECT s.*, c.code AS course_code, c.name AS course_name FROM students s INNER JOIN courses c ON c.id = s.course_id WHERE s.id = ? LIMIT 1");
$stuStmt->execute([$stuPk]);
$student = $stuStmt->fetch();
if (!$student) redirect('student/dashboard.php');

$mStmt = $pdo->prepare("
    SELECT e.title AS exam_title, sub.code, sub.name, m.marks_obtained, m.max_marks, m.grade
    FROM marks m INNER JOIN exams e ON e.id = m.exam_id INNER JOIN subjects sub ON sub.id = m.subject_id
    WHERE m.student_id = ? ORDER BY e.exam_date DESC, sub.code ASC
");
$mStmt->execute([$stuPk]);
$marks = $mStmt->fetchAll();

if (ob_get_length()) ob_end_clean();
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="academic_report_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $student['student_id']) . '.xls"');

echo "\xEF\xBB\xBF<table border='1' style='border-collapse:collapse;font-family:Arial,sans-serif;'>";
echo '<tr><th colspan="6" style="background:#0f1f3d;color:#fff;padding:8px;">' . safe_excel_text(INSTITUTION_NAME . ' — Academic Report Card') . '</th></tr>';
echo '<tr><td colspan="6" style="padding:5px;"><strong>Student:</strong> ' . safe_excel_text($student['full_name'] . ' (' . $student['student_id'] . ')') . ' | <strong>Course:</strong> ' . safe_excel_text($student['course_code'] . ' Sem ' . $student['semester']) . '</td></tr>';
echo '<tr><th style="background:#1e3a6e;color:#fff;">Examination</th><th style="background:#1e3a6e;color:#fff;">Code</th><th style="background:#1e3a6e;color:#fff;">Subject</th><th style="background:#1e3a6e;color:#fff;">Marks Obtained</th><th style="background:#1e3a6e;color:#fff;">Max Marks</th><th style="background:#1e3a6e;color:#fff;">Grade</th></tr>';
foreach ($marks as $m) {
    echo '<tr><td>' . safe_excel_text($m['exam_title']) . '</td><td>' . safe_excel_text($m['code']) . '</td><td>' . safe_excel_text($m['name']) . '</td><td>' . (float)$m['marks_obtained'] . '</td><td>' . (float)$m['max_marks'] . '</td><td>' . safe_excel_text($m['grade']) . '</td></tr>';
}
echo '</table>';
exit;
