<?php
/**
 * ============================================================
 * Student - Personal Academic Report Card (PDF Download)
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/SimplePdf.php';

$user = require_role('student');
$pdo = get_db();
$stuPk = (int)$user['student_pk'];

$stuStmt = $pdo->prepare("SELECT s.*, c.code AS course_code, c.name AS course_name FROM students s INNER JOIN courses c ON c.id = s.course_id WHERE s.id = ? LIMIT 1");
$stuStmt->execute([$stuPk]);
$student = $stuStmt->fetch();
if (!$student) {
    redirect('student/dashboard.php');
}

$attStmt = $pdo->prepare("SELECT COUNT(*) AS total, SUM(status IN ('Present','Late','Excused')) AS attended FROM attendance WHERE student_id = ?");
$attStmt->execute([$stuPk]);
$att = $attStmt->fetch();
$attPct = calc_percentage((int)$att['attended'], (int)$att['total'], 1);

$mStmt = $pdo->prepare("
    SELECT e.title AS exam_title, sub.code, sub.name, m.marks_obtained, m.max_marks, m.grade
    FROM marks m INNER JOIN exams e ON e.id = m.exam_id INNER JOIN subjects sub ON sub.id = m.subject_id
    WHERE m.student_id = ? ORDER BY e.exam_date DESC, sub.code ASC
");
$mStmt->execute([$stuPk]);
$marks = $mStmt->fetchAll();

$totalObt = 0; $totalMax = 0;
$rows = [];
foreach ($marks as $m) {
    $totalObt += (float)$m['marks_obtained'];
    $totalMax += (float)$m['max_marks'];
    $p = calc_percentage((float)$m['marks_obtained'], (float)$m['max_marks'], 1);
    $rows[] = [$m['exam_title'], $m['code'], $m['name'], (float)$m['marks_obtained'] . ' / ' . (float)$m['max_marks'], $p . '%', $m['grade']];
}
$overallPct = calc_percentage($totalObt, $totalMax, 1);
$grade = calculate_grade($overallPct);

$pdf = new SimplePdf('Academic Report Card', $student['student_id'] . ' - ' . $student['full_name'], 'P');
$pdf->sectionTitle('Student Information');
$pdf->infoGrid([
    'Full Name'      => $student['full_name'],
    'Student ID'     => $student['student_id'],
    'Course'         => $student['course_code'] . ' - ' . $student['course_name'],
    'Semester'       => 'Semester ' . $student['semester'],
    'Email'          => $student['email'],
    'Admission Year' => (string)$student['admission_year'],
]);

$pdf->summaryCards([
    'Attendance'    => (int)$att['total'] > 0 ? $attPct . '%' : 'N/A',
    'Total Marks'   => $totalMax > 0 ? $totalObt . '/' . $totalMax : 'N/A',
    'Overall %'     => $totalMax > 0 ? $overallPct . '%' : 'N/A',
    'Overall Grade' => $totalMax > 0 ? $grade['grade'] . ' (' . $grade['label'] . ')' : 'N/A',
]);

$pdf->sectionTitle('Examination Results');
$pdf->table(['Examination', 'Code', 'Subject', 'Marks', '%', 'Grade'], $rows, [2.2, 0.8, 2.2, 1.0, 0.7, 0.6]);
$pdf->note('This is a computer-generated academic report from ' . APP_NAME . '.');
$pdf->download('academic_report_' . $student['student_id'] . '.pdf');
