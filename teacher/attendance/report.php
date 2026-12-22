<?php
/**
 * ============================================================
 * Teacher - Class Attendance Report & Export (PDF / Excel)
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/SimplePdf.php';
$user = require_role('teacher');
$pdo = get_db();

$teacherPk = (int)$user['teacher_pk'];
$subStmt = $pdo->prepare("
    SELECT s.id, s.code, s.name, s.course_id, s.semester, c.code AS course_code
    FROM teacher_subjects ts
    INNER JOIN subjects s ON s.id = ts.subject_id
    INNER JOIN courses c ON c.id = s.course_id
    WHERE ts.teacher_id = ?
    ORDER BY c.code, s.semester, s.code
");
$subStmt->execute([$teacherPk]);
$mySubjects = $subStmt->fetchAll();

$subjectId = (int)($_GET['subject_id'] ?? ($mySubjects[0]['id'] ?? 0));
$selectedSubject = null;
foreach ($mySubjects as $s) {
    if ((int)$s['id'] === $subjectId) { $selectedSubject = $s; break; }
}

$rows = [];
if ($selectedSubject) {
    $stmt = $pdo->prepare("
        SELECT st.student_id, st.full_name,
               COUNT(a.id) AS total_classes,
               SUM(a.status = 'Present') AS present_cnt,
               SUM(a.status = 'Late') AS late_cnt,
               SUM(a.status = 'Absent') AS absent_cnt,
               SUM(a.status = 'Excused') AS excused_cnt
        FROM students st
        LEFT JOIN attendance a ON a.student_id = st.id AND a.subject_id = ?
        WHERE st.course_id = ? AND st.semester = ? AND st.status = 'active'
        GROUP BY st.id
        ORDER BY st.full_name
    ");
    $stmt->execute([(int)$selectedSubject['id'], (int)$selectedSubject['course_id'], (int)$selectedSubject['semester']]);
    $rows = $stmt->fetchAll();
}

// Handle PDF export directly
if (($_GET['export'] ?? '') === 'pdf' && $selectedSubject) {
    $pdf = new SimplePdf('Class Attendance Report', $selectedSubject['code'] . ' - ' . $selectedSubject['name'], 'L');
    $tableRows = [];
    foreach ($rows as $r) {
        $tot = (int)$r['total_classes'];
        $att = (int)$r['present_cnt'] + (int)$r['late_cnt'] + (int)$r['excused_cnt'];
        $pct = calc_percentage($att, $tot, 1);
        $tableRows[] = [$r['student_id'], $r['full_name'], (string)$tot, (string)(int)$r['present_cnt'], (string)(int)$r['late_cnt'], (string)(int)$r['absent_cnt'], $tot > 0 ? $pct . '%' : '-', $tot === 0 ? 'No Data' : ($pct >= 75 ? 'Eligible' : 'Low')];
    }
    $pdf->infoGrid([
        'Faculty' => $user['name'],
        'Class'   => $selectedSubject['course_code'] . ' Semester ' . $selectedSubject['semester'],
        'Subject' => $selectedSubject['code'] . ' - ' . $selectedSubject['name'],
        'Students'=> (string)count($rows),
    ]);
    $pdf->table(['Student ID', 'Student Name', 'Total', 'Present', 'Late', 'Absent', 'Rate %', 'Standing'], $tableRows, [1.4, 2.4, 0.7, 0.8, 0.7, 0.8, 0.8, 0.9]);
    $pdf->download('class_attendance_' . $selectedSubject['code'] . '.pdf');
}

// Handle Excel export directly
if (($_GET['export'] ?? '') === 'excel' && $selectedSubject) {
    if (ob_get_length()) ob_end_clean();
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="class_attendance_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $selectedSubject['code']) . '.xls"');
    echo "\xEF\xBB\xBF<table border='1'><tr><th colspan='7' style='background:#0f1f3d;color:#fff;'>" . safe_excel_text($selectedSubject['code'] . ' - ' . $selectedSubject['name'] . ' Attendance Report') . "</th></tr>";
    echo "<tr><th>Student ID</th><th>Name</th><th>Total</th><th>Present</th><th>Late</th><th>Absent</th><th>Rate %</th></tr>";
    foreach ($rows as $r) {
        $tot = (int)$r['total_classes'];
        $att = (int)$r['present_cnt'] + (int)$r['late_cnt'] + (int)$r['excused_cnt'];
        $pct = calc_percentage($att, $tot, 2);
        echo '<tr><td>' . safe_excel_text($r['student_id']) . '</td><td>' . safe_excel_text($r['full_name']) . '</td><td>' . $tot . '</td><td>' . (int)$r['present_cnt'] . '</td><td>' . (int)$r['late_cnt'] . '</td><td>' . (int)$r['absent_cnt'] . '</td><td>' . ($tot > 0 ? $pct . '%' : 'N/A') . '</td></tr>';
    }
    echo '</table>';
    exit;
}

$pageTitle = 'Class Attendance Report';
$activeNav = 'reports';
$breadcrumbs = [
    ['label' => 'Attendance', 'url' => 'teacher/attendance/index.php'],
    ['label' => 'Class Report'],
];

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas mb-3 no-print">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label">Select Subject</label>
        <select name="subject_id" class="form-select" onchange="this.form.submit()">
          <?php foreach ($mySubjects as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $subjectId ? 'selected' : '' ?>>
              <?= e("[{$s['course_code']} S{$s['semester']}] {$s['code']} — {$s['name']}") ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($selectedSubject): ?>
        <div class="col-md-6 d-flex gap-2">
          <a href="?subject_id=<?= $subjectId ?>&export=pdf" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
          <a href="?subject_id=<?= $subjectId ?>&export=excel" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
          <button type="button" onclick="window.print()" class="btn btn-light border"><i class="bi bi-printer me-1"></i> Print</button>
        </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card-saas">
  <div class="card-header">
    <h6><?= $selectedSubject ? e($selectedSubject['code'] . ' — ' . $selectedSubject['name']) : 'Attendance Report' ?></h6>
  </div>
  <div class="table-responsive">
    <table class="table table-saas align-middle">
      <thead><tr><th>Student ID</th><th>Student Name</th><th class="text-center">Total</th><th class="text-center">Present</th><th class="text-center">Late</th><th class="text-center">Absent</th><th class="text-center">Rate</th><th>Standing</th></tr></thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No students or subjects available.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <?php $tot = (int)$r['total_classes']; $att = (int)$r['present_cnt'] + (int)$r['late_cnt'] + (int)$r['excused_cnt']; $pct = calc_percentage($att, $tot, 1); ?>
            <tr>
              <td><code><?= e($r['student_id']) ?></code></td>
              <td class="fw-semibold"><?= e($r['full_name']) ?></td>
              <td class="text-center"><?= $tot ?></td>
              <td class="text-center text-success"><?= (int)$r['present_cnt'] ?></td>
              <td class="text-center text-warning"><?= (int)$r['late_cnt'] ?></td>
              <td class="text-center text-danger"><?= (int)$r['absent_cnt'] ?></td>
              <td class="text-center fw-bold"><?= $tot > 0 ? $pct . '%' : '—' ?></td>
              <td><span class="badge badge-soft badge-soft-<?= $tot === 0 ? 'secondary' : ($pct >= 75 ? 'success' : 'danger') ?>"><?= $tot === 0 ? 'No Data' : ($pct >= 75 ? 'Eligible' : 'Low (<75%)') ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
