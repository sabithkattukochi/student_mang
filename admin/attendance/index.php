<?php
/**
 * ============================================================
 * Admin - Attendance Records & Filter
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Attendance Management';
$activeNav = 'attendance';
$breadcrumbs = [['label' => 'Attendance']];

$dateFilter = trim($_GET['date'] ?? '');
$courseId = (int)($_GET['course_id'] ?? 0);
$semester = (int)($_GET['semester'] ?? 0);
$subjectId = (int)($_GET['subject_id'] ?? 0);

$where = [];
$params = [];
if ($dateFilter !== '') { $where[] = 'a.attendance_date = ?'; $params[] = $dateFilter; }
if ($courseId > 0) { $where[] = 'a.course_id = ?'; $params[] = $courseId; }
if ($semester > 0) { $where[] = 'a.semester = ?'; $params[] = $semester; }
if ($subjectId > 0) { $where[] = 'a.subject_id = ?'; $params[] = $subjectId; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Summary stats for current filter
$sumStmt = $pdo->prepare("
    SELECT COUNT(*) AS total,
           SUM(a.status = 'Present') AS present_cnt,
           SUM(a.status = 'Late') AS late_cnt,
           SUM(a.status = 'Absent') AS absent_cnt,
           SUM(a.status = 'Excused') AS excused_cnt
    FROM attendance a {$whereSql}
");
$sumStmt->execute($params);
$summary = $sumStmt->fetch();
$totalItems = (int)$summary['total'];
$pg = paginate($totalItems, 15);

$sql = "
    SELECT a.*, s.student_id AS stu_code, s.full_name,
           c.code AS course_code, sub.code AS subject_code, sub.name AS subject_name,
           u.name AS marker_name
    FROM attendance a
    INNER JOIN students s ON s.id = a.student_id
    INNER JOIN courses c ON c.id = a.course_id
    INNER JOIN subjects sub ON sub.id = a.subject_id
    LEFT JOIN users u ON u.id = a.marked_by
    {$whereSql}
    ORDER BY a.attendance_date DESC, c.code, sub.code, s.full_name
    LIMIT ? OFFSET ?
";
$stmt = $pdo->prepare($sql);
$idx = 1;
foreach ($params as $p) $stmt->bindValue($idx++, $p);
$stmt->bindValue($idx++, $pg['perPage'], PDO::PARAM_INT);
$stmt->bindValue($idx, $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$records = $stmt->fetchAll();

$courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY code')->fetchAll();
$subjects = $pdo->query('SELECT id, code, name, course_id FROM subjects ORDER BY code')->fetchAll();
$pct = calc_percentage((int)$summary['present_cnt'] + (int)$summary['late_cnt'] + (int)$summary['excused_cnt'], $totalItems, 1);

require __DIR__ . '/../../includes/header.php';
?>

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Total Entries</div><div class="kpi-value"><?= number_format($totalItems) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Present / Late</div><div class="kpi-value text-success"><?= (int)$summary['present_cnt'] + (int)$summary['late_cnt'] ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Absent</div><div class="kpi-value text-danger"><?= (int)$summary['absent_cnt'] ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Attendance Rate</div><div class="kpi-value"><?= $totalItems > 0 ? $pct . '%' : '—' ?></div></div></div>
</div>

<div class="card-saas mb-3">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-6 col-md-2">
        <label class="form-label">Date</label>
        <input type="date" name="date" class="form-control" value="<?= e($dateFilter) ?>">
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label">Course</label>
        <select name="course_id" class="form-select">
          <option value="">All Courses</option>
          <?php foreach ($courses as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label">Semester</label>
        <select name="semester" class="form-select">
          <option value="">All</option>
          <?php for ($i = 1; $i <= 8; $i++): ?>
            <option value="<?= $i ?>" <?= $semester === $i ? 'selected' : '' ?>>Sem <?= $i ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label">Subject</label>
        <select name="subject_id" class="form-select">
          <option value="">All Subjects</option>
          <?php foreach ($subjects as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= $subjectId === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['code'] . ' - ' . $s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
        <a href="<?= e(url('admin/attendance/index.php')) ?>" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="card-saas">
  <div class="card-header">
    <h6>Attendance Log</h6>
    <div class="d-flex flex-wrap gap-2">
      <a href="<?= e(url('admin/attendance/report.php')) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-bar-chart-line me-1"></i> Summary Report</a>
      <a href="<?= e(url('admin/attendance/mark.php')) ?>" class="btn btn-sm btn-navy"><i class="bi bi-check2-square me-1"></i> Mark Attendance</a>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-saas align-middle">
      <thead>
        <tr>
          <th>Date</th>
          <th>Student</th>
          <th>Course / Sem</th>
          <th>Subject</th>
          <th>Status</th>
          <th>Marked By</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($records)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No attendance records match the selected filters.</td></tr>
        <?php else: ?>
          <?php foreach ($records as $r): ?>
            <?php
              $bCls = match ($r['status']) {
                  'Present' => 'badge-soft-success',
                  'Late'    => 'badge-soft-warning',
                  'Excused' => 'badge-soft-info',
                  default   => 'badge-soft-danger',
              };
            ?>
            <tr>
              <td class="small fw-medium text-nowrap"><?= e(format_date($r['attendance_date'])) ?></td>
              <td>
                <a href="<?= e(url('admin/attendance/student.php?id=' . $r['student_id'])) ?>" class="fw-semibold text-dark"><?= e($r['full_name']) ?></a>
                <div class="small text-muted"><code><?= e($r['stu_code']) ?></code></div>
              </td>
              <td><span class="badge badge-soft badge-soft-navy"><?= e($r['course_code']) ?></span> <span class="small text-muted">Sem <?= (int)$r['semester'] ?></span></td>
              <td class="small"><?= e($r['subject_code']) ?> &mdash; <?= e($r['subject_name']) ?></td>
              <td>
                <span class="badge badge-soft <?= $bCls ?>"><?= e($r['status']) ?></span>
                <?php if ($r['remarks']): ?><div class="small text-muted mt-1"><?= e($r['remarks']) ?></div><?php endif; ?>
              </td>
              <td class="small text-muted"><?= e($r['marker_name'] ?: 'System') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalItems > 0): ?>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2 px-3">
      <span class="small text-muted">Showing <?= $pg['from'] ?>–<?= $pg['to'] ?> of <?= $pg['total'] ?></span>
      <?= render_pagination($pg) ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
