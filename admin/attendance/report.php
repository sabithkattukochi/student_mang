<?php
/**
 * ============================================================
 * Admin - Attendance Summary Report
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Attendance Report';
$activeNav = 'attendance';
$breadcrumbs = [
    ['label' => 'Attendance', 'url' => 'admin/attendance/index.php'],
    ['label' => 'Report'],
];

$courseId = (int)($_GET['course_id'] ?? 0);
$semester = (int)($_GET['semester'] ?? 0);
$where = [];
$params = [];
if ($courseId > 0) { $where[] = 's.course_id = ?'; $params[] = $courseId; }
if ($semester > 0) { $where[] = 's.semester = ?'; $params[] = $semester; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
    SELECT s.id, s.student_id, s.full_name, c.code AS course_code, s.semester,
           COUNT(a.id) AS total_classes,
           SUM(a.status = 'Present') AS present_cnt,
           SUM(a.status = 'Late') AS late_cnt,
           SUM(a.status = 'Absent') AS absent_cnt,
           SUM(a.status = 'Excused') AS excused_cnt
    FROM students s
    INNER JOIN courses c ON c.id = s.course_id
    LEFT JOIN attendance a ON a.student_id = s.id
    {$whereSql}
    GROUP BY s.id
    ORDER BY c.code, s.semester, s.full_name
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$courses = $pdo->query('SELECT id, code FROM courses ORDER BY code')->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas mb-3 no-print">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label">Course</label>
        <select name="course_id" class="form-select">
          <option value="">All Courses</option>
          <?php foreach ($courses as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Semester</label>
        <select name="semester" class="form-select">
          <option value="">All Semesters</option>
          <?php for ($i = 1; $i <= 8; $i++): ?>
            <option value="<?= $i ?>" <?= $semester === $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-md-5 d-flex gap-2">
        <button type="submit" class="btn btn-navy"><i class="bi bi-funnel me-1"></i> Generate</button>
        <a href="<?= e(url('admin/reports/export_pdf.php?type=attendance&course_id=' . $courseId . '&semester=' . $semester)) ?>" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
        <a href="<?= e(url('admin/reports/export_excel.php?type=attendance&course_id=' . $courseId . '&semester=' . $semester)) ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
        <button type="button" onclick="window.print()" class="btn btn-light border"><i class="bi bi-printer"></i></button>
      </div>
    </form>
  </div>
</div>

<div class="card-saas">
  <div class="card-header">
    <div>
      <h6 class="mb-0">Student-Wise Attendance Summary</h6>
      <div class="small text-muted">Students below 75% attendance are flagged for attention.</div>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-saas align-middle">
      <thead>
        <tr>
          <th>Student ID</th>
          <th>Student Name</th>
          <th>Course / Sem</th>
          <th class="text-center">Total</th>
          <th class="text-center">Present</th>
          <th class="text-center">Late</th>
          <th class="text-center">Absent</th>
          <th class="text-center">Percentage</th>
          <th>Standing</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="9" class="text-center text-muted py-4">No data available.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <?php
              $tot = (int)$r['total_classes'];
              $att = (int)$r['present_cnt'] + (int)$r['late_cnt'] + (int)$r['excused_cnt'];
              $pct = calc_percentage($att, $tot, 1);
              $standing = $tot === 0 ? ['No Data', 'secondary'] : ($pct >= 75 ? ['Eligible', 'success'] : ['Low (<75%)', 'danger']);
            ?>
            <tr>
              <td><code><?= e($r['student_id']) ?></code></td>
              <td><a href="<?= e(url('admin/attendance/student.php?id=' . $r['id'])) ?>" class="fw-semibold text-dark"><?= e($r['full_name']) ?></a></td>
              <td><?= e($r['course_code']) ?> / Sem <?= (int)$r['semester'] ?></td>
              <td class="text-center tabular-nums"><?= $tot ?></td>
              <td class="text-center tabular-nums text-success"><?= (int)$r['present_cnt'] ?></td>
              <td class="text-center tabular-nums text-warning"><?= (int)$r['late_cnt'] ?></td>
              <td class="text-center tabular-nums text-danger"><?= (int)$r['absent_cnt'] ?></td>
              <td class="text-center fw-bold tabular-nums"><?= $tot > 0 ? $pct . '%' : '—' ?></td>
              <td><span class="badge badge-soft badge-soft-<?= $standing[1] ?>"><?= $standing[0] ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
