<?php
/**
 * ============================================================
 * Admin - Pure PHP PDF Report Exporter
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/SimplePdf.php';

$user = require_role('admin');
$pdo = get_db();

$type = $_GET['type'] ?? 'students';
$courseId = (int)($_GET['course_id'] ?? 0);
$semester = (int)($_GET['semester'] ?? 0);
$examId = (int)($_GET['exam_id'] ?? 0);

if ($type === 'students') {
    $where = [];
    $params = [];
    if ($courseId > 0) { $where[] = 's.course_id = ?'; $params[] = $courseId; }
    if ($semester > 0) { $where[] = 's.semester = ?'; $params[] = $semester; }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare("
        SELECT s.student_id, s.full_name, s.gender, s.email, s.phone, c.code AS course_code, s.semester, s.admission_year, s.status
        FROM students s INNER JOIN courses c ON c.id = s.course_id
        {$whereSql} ORDER BY c.code, s.semester, s.full_name
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $pdf = new SimplePdf('Student Directory Report', 'Official Institutional Record', 'L');
    $pdf->summaryCards([
        'Total Students' => (string)count($rows),
        'Active'         => (string)count(array_filter($rows, fn($r) => $r['status'] === 'active')),
        'Filter Course'  => $courseId > 0 ? ($rows[0]['course_code'] ?? 'Selected') : 'All Courses',
        'Filter Sem'     => $semester > 0 ? 'Semester ' . $semester : 'All Semesters',
    ]);
    $tableRows = [];
    foreach ($rows as $r) {
        $tableRows[] = [
            $r['student_id'], $r['full_name'], $r['gender'], $r['course_code'] . ' / S' . $r['semester'],
            $r['email'], $r['phone'], (string)$r['admission_year'], ucfirst($r['status']),
        ];
    }
    $pdf->table(['Student ID', 'Full Name', 'Gender', 'Course', 'Email', 'Phone', 'Year', 'Status'], $tableRows, [1.2, 1.6, 0.7, 0.9, 2.0, 1.2, 0.6, 0.8]);
    $pdf->download('students_report_' . date('Ymd') . '.pdf');
}

if ($type === 'attendance') {
    $where = [];
    $params = [];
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
        LEFT JOIN attendance a ON a.student_id = s.id
        {$whereSql}
        GROUP BY s.id ORDER BY c.code, s.semester, s.full_name
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $pdf = new SimplePdf('Attendance Summary Report', 'Eligibility Threshold: 75%', 'L');
    $tableRows = [];
    $lowCount = 0;
    foreach ($rows as $r) {
        $tot = (int)$r['total_classes'];
        $att = (int)$r['present_cnt'] + (int)$r['late_cnt'] + (int)$r['excused_cnt'];
        $pct = calc_percentage($att, $tot, 1);
        $status = $tot === 0 ? 'No Data' : ($pct >= 75 ? 'Eligible' : 'Low');
        if ($tot > 0 && $pct < 75) $lowCount++;
        $tableRows[] = [
            $r['student_id'], $r['full_name'], $r['course_code'] . ' S' . $r['semester'],
            (string)$tot, (string)(int)$r['present_cnt'], (string)(int)$r['late_cnt'], (string)(int)$r['absent_cnt'],
            $tot > 0 ? $pct . '%' : '-', $status,
        ];
    }
    $pdf->summaryCards([
        'Students Listed' => (string)count($rows),
        'Below 75%'       => (string)$lowCount,
        'Report Date'     => date('d M Y'),
    ]);
    $pdf->table(['Student ID', 'Full Name', 'Class', 'Total', 'Present', 'Late', 'Absent', 'Rate %', 'Standing'], $tableRows, [1.3, 2.0, 1.0, 0.7, 0.7, 0.6, 0.7, 0.8, 0.9]);
    $pdf->download('attendance_report_' . date('Ymd') . '.pdf');
}

if ($type === 'exams') {
    $subtitle = 'All Examinations Combined';
    if ($examId > 0) {
        $es = $pdo->prepare('SELECT title, pass_marks FROM exams WHERE id = ?');
        $es->execute([$examId]);
        $exRow = $es->fetch();
        if ($exRow) $subtitle = $exRow['title'];
    }

    if ($examId > 0) {
        $stmt = $pdo->prepare("
            SELECT s.student_id, s.full_name, c.code AS course_code, e.title AS exam_title,
                   sub.code AS subject_code, m.marks_obtained, m.max_marks, m.grade
            FROM marks m
            INNER JOIN students s ON s.id = m.student_id
            INNER JOIN courses c ON c.id = s.course_id
            INNER JOIN exams e ON e.id = m.exam_id
            INNER JOIN subjects sub ON sub.id = m.subject_id
            WHERE m.exam_id = ?
            ORDER BY s.full_name, sub.code
        ");
        $stmt->execute([$examId]);
    } else {
        $stmt = $pdo->query("
            SELECT s.student_id, s.full_name, c.code AS course_code, e.title AS exam_title,
                   sub.code AS subject_code, m.marks_obtained, m.max_marks, m.grade
            FROM marks m
            INNER JOIN students s ON s.id = m.student_id
            INNER JOIN courses c ON c.id = s.course_id
            INNER JOIN exams e ON e.id = m.exam_id
            INNER JOIN subjects sub ON sub.id = m.subject_id
            ORDER BY e.exam_date DESC, s.full_name, sub.code
        ");
    }
    $rows = $stmt->fetchAll();

    $pdf = new SimplePdf('Examination Marks Report', $subtitle, 'L');
    $tableRows = [];
    foreach ($rows as $r) {
        $pct = calc_percentage((float)$r['marks_obtained'], (float)$r['max_marks'], 1);
        $tableRows[] = [
            $r['student_id'], $r['full_name'], $r['course_code'], $r['exam_title'],
            $r['subject_code'], (float)$r['marks_obtained'] . '/' . (float)$r['max_marks'], $pct . '%', $r['grade'],
        ];
    }
    $pdf->summaryCards([
        'Total Entries' => (string)count($rows),
        'Report Scope'  => $examId > 0 ? 'Single Exam' : 'All Exams',
        'Generated On'  => date('d M Y'),
    ]);
    $pdf->table(['Student ID', 'Name', 'Course', 'Examination', 'Subject', 'Marks', '%', 'Grade'], $tableRows, [1.2, 1.6, 0.7, 2.2, 0.8, 0.9, 0.6, 0.6]);
    $pdf->download('examination_report_' . date('Ymd') . '.pdf');
}

// Default: Course-wise report
$rows = $pdo->query("
    SELECT c.code, c.name, c.department, c.duration_years, c.total_semesters,
           (SELECT COUNT(*) FROM students s WHERE s.course_id = c.id AND s.status = 'active') AS active_students,
           (SELECT COUNT(*) FROM subjects sub WHERE sub.course_id = c.id) AS subject_count,
           (SELECT ROUND(AVG((m.marks_obtained / NULLIF(m.max_marks, 0)) * 100), 1)
            FROM marks m INNER JOIN students s2 ON s2.id = m.student_id WHERE s2.course_id = c.id) AS avg_score
    FROM courses c ORDER BY c.code
")->fetchAll();

$pdf = new SimplePdf('Course-Wise Summary Report', 'Program Enrollment & Performance', 'L');
$tableRows = [];
foreach ($rows as $r) {
    $tableRows[] = [
        $r['code'], $r['name'], $r['department'], $r['duration_years'] . ' Yrs',
        (string)$r['total_semesters'], (string)$r['active_students'], (string)$r['subject_count'],
        $r['avg_score'] !== null ? $r['avg_score'] . '%' : '-',
    ];
}
$pdf->table(['Code', 'Course Name', 'Department', 'Duration', 'Sems', 'Students', 'Subjects', 'Avg %'], $tableRows, [0.8, 2.5, 1.5, 0.8, 0.6, 0.8, 0.8, 0.8]);
$pdf->download('courses_report_' . date('Ymd') . '.pdf');
