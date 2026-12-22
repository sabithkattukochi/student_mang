<?php
/**
 * ============================================================
 * Admin - Excel (.xls) Report Exporter
 * ============================================================
 * Produces a formatted Excel spreadsheet opened natively by
 * Microsoft Excel, LibreOffice Calc, and Google Sheets.
 * Neutralizes CSV/Excel formula injection characters.
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$type = $_GET['type'] ?? 'students';
$courseId = (int)($_GET['course_id'] ?? 0);
$semester = (int)($_GET['semester'] ?? 0);
$examId = (int)($_GET['exam_id'] ?? 0);

function output_excel(string $filename, string $title, array $headers, array $rows): never
{
    if (ob_get_length()) ob_end_clean();
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename) . '"');
    header('Cache-Control: max-age=0');

    echo "\xEF\xBB\xBF"; // UTF-8 BOM for clean Excel encoding
    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"></head><body>';
    echo '<table border="1" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:11pt;">';
    echo '<tr><th colspan="' . count($headers) . '" style="background:#0f1f3d;color:#ffffff;font-size:14pt;padding:8px;">'
        . safe_excel_text(INSTITUTION_NAME . ' — ' . $title) . '</th></tr>';
    echo '<tr><td colspan="' . count($headers) . '" style="background:#f1f5f9;color:#475569;padding:4px;">Generated: '
        . date('d M Y, h:i A') . '</td></tr>';
    echo '<tr>';
    foreach ($headers as $h) {
        echo '<th style="background:#1e3a6e;color:#ffffff;padding:6px;">' . safe_excel_text($h) . '</th>';
    }
    echo '</tr>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td style="padding:5px;">' . safe_excel_text($cell) . '</td>';
        }
        echo '</tr>';
    }
    echo '</table></body></html>';
    exit;
}

if ($type === 'students') {
    $where = []; $params = [];
    if ($courseId > 0) { $where[] = 's.course_id = ?'; $params[] = $courseId; }
    if ($semester > 0) { $where[] = 's.semester = ?'; $params[] = $semester; }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $pdo->prepare("
        SELECT s.student_id, s.full_name, s.dob, s.gender, s.email, s.phone, s.address, c.code AS course_code, s.semester, s.admission_year, s.status
        FROM students s INNER JOIN courses c ON c.id = s.course_id {$whereSql} ORDER BY c.code, s.semester, s.full_name
    ");
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [$r['student_id'], $r['full_name'], $r['dob'], $r['gender'], $r['email'], $r['phone'], $r['address'], $r['course_code'], $r['semester'], $r['admission_year'], ucfirst($r['status'])];
    }
    output_excel('students_report_' . date('Ymd') . '.xls', 'Student Directory Report', ['Student ID', 'Full Name', 'DOB', 'Gender', 'Email', 'Phone', 'Address', 'Course', 'Semester', 'Admission Year', 'Status'], $rows);
}

if ($type === 'attendance') {
    $where = []; $params = [];
    if ($courseId > 0) { $where[] = 's.course_id = ?'; $params[] = $courseId; }
    if ($semester > 0) { $where[] = 's.semester = ?'; $params[] = $semester; }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $pdo->prepare("
        SELECT s.student_id, s.full_name, c.code AS course_code, s.semester,
               COUNT(a.id) AS total_classes,
               SUM(a.status = 'Present') AS present_cnt,
               SUM(a.status = 'Late') AS late_cnt,
               SUM(a.status = 'Absent') AS absent_cnt,
               SUM(a.status = 'Excused') AS excused_cnt
        FROM students s INNER JOIN courses c ON c.id = s.course_id
        LEFT JOIN attendance a ON a.student_id = s.id {$whereSql}
        GROUP BY s.id ORDER BY c.code, s.semester, s.full_name
    ");
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $tot = (int)$r['total_classes'];
        $att = (int)$r['present_cnt'] + (int)$r['late_cnt'] + (int)$r['excused_cnt'];
        $pct = calc_percentage($att, $tot, 2);
        $rows[] = [$r['student_id'], $r['full_name'], $r['course_code'], $r['semester'], $tot, (int)$r['present_cnt'], (int)$r['late_cnt'], (int)$r['absent_cnt'], (int)$r['excused_cnt'], $tot > 0 ? $pct . '%' : 'N/A'];
    }
    output_excel('attendance_report_' . date('Ymd') . '.xls', 'Attendance Summary Report', ['Student ID', 'Full Name', 'Course', 'Semester', 'Total Classes', 'Present', 'Late', 'Absent', 'Excused', 'Attendance %'], $rows);
}

if ($type === 'exams') {
    if ($examId > 0) {
        $stmt = $pdo->prepare("
            SELECT e.title, s.student_id, s.full_name, c.code AS course_code, sub.code AS subject_code, sub.name AS subject_name, m.marks_obtained, m.max_marks, m.grade
            FROM marks m INNER JOIN exams e ON e.id = m.exam_id INNER JOIN students s ON s.id = m.student_id
            INNER JOIN courses c ON c.id = s.course_id INNER JOIN subjects sub ON sub.id = m.subject_id
            WHERE m.exam_id = ? ORDER BY s.full_name, sub.code
        ");
        $stmt->execute([$examId]);
    } else {
        $stmt = $pdo->query("
            SELECT e.title, s.student_id, s.full_name, c.code AS course_code, sub.code AS subject_code, sub.name AS subject_name, m.marks_obtained, m.max_marks, m.grade
            FROM marks m INNER JOIN exams e ON e.id = m.exam_id INNER JOIN students s ON s.id = m.student_id
            INNER JOIN courses c ON c.id = s.course_id INNER JOIN subjects sub ON sub.id = m.subject_id
            ORDER BY e.exam_date DESC, s.full_name, sub.code
        ");
    }
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $pct = calc_percentage((float)$r['marks_obtained'], (float)$r['max_marks'], 2);
        $rows[] = [$r['title'], $r['student_id'], $r['full_name'], $r['course_code'], $r['subject_code'], $r['subject_name'], (float)$r['marks_obtained'], (float)$r['max_marks'], $pct . '%', $r['grade']];
    }
    output_excel('examination_report_' . date('Ymd') . '.xls', 'Examination Results Report', ['Examination', 'Student ID', 'Student Name', 'Course', 'Subject Code', 'Subject', 'Marks Obtained', 'Max Marks', 'Percentage', 'Grade'], $rows);
}

// Default: courses
$rows = [];
$data = $pdo->query("
    SELECT c.code, c.name, c.department, c.duration_years, c.total_semesters, c.status,
           (SELECT COUNT(*) FROM students s WHERE s.course_id = c.id AND s.status = 'active') AS active_students,
           (SELECT COUNT(*) FROM subjects sub WHERE sub.course_id = c.id) AS subject_count,
           (SELECT ROUND(AVG((m.marks_obtained / NULLIF(m.max_marks, 0)) * 100), 2)
            FROM marks m INNER JOIN students s2 ON s2.id = m.student_id WHERE s2.course_id = c.id) AS avg_score
    FROM courses c ORDER BY c.code
")->fetchAll();
foreach ($data as $r) {
    $rows[] = [$r['code'], $r['name'], $r['department'], $r['duration_years'], $r['total_semesters'], $r['active_students'], $r['subject_count'], $r['avg_score'] !== null ? $r['avg_score'] . '%' : 'N/A', ucfirst($r['status'])];
}
output_excel('courses_report_' . date('Ymd') . '.xls', 'Course-Wise Summary Report', ['Code', 'Course Name', 'Department', 'Duration (Years)', 'Total Semesters', 'Active Students', 'Subjects', 'Avg Score', 'Status'], $rows);
