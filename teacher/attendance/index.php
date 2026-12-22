<?php
/**
 * ============================================================
 * Teacher - Attendance Log (Assigned Subjects Only)
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();

$teacherPk = (int)$user['teacher_pk'];
$pageTitle = 'My Class Attendance';
$activeNav = 'attendance';
$breadcrumbs = [['label' => 'Attendance']];

$subStmt = $pdo->prepare("
    SELECT s.id, s.code, s.name, s.semester, c.code AS course_code
    FROM teacher_subjects ts
    INNER JOIN subjects s ON s.id = ts.subject_id
    INNER JOIN courses c ON c.id = s.course_id
    WHERE ts.teacher_id = ?
    ORDER BY c.code, s.semester, s.code
");
$subStmt->execute([$teacherPk]);
$mySubjects = $subStmt->fetchAll();

$subjectFilter = (int)($_GET['subject_id'] ?? 0);
$dateFilter = trim($_GET['date'] ?? '');

$where = ['ts.teacher_id = ?'];
$params = [$teacherPk];
if ($subjectFilter > 0) { $where[] = 'a.subject_id = ?'; $params[] = $subjectFilter; }
if ($dateFilter !== '') { $where[] = 'a.attendance_date = ?'; $params[] = $dateFilter; }
$whereSql = 'WHERE ' . implode(' AND ', $where);

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM attendance a INNER JOIN teacher_subjects ts ON ts.subject_id = a.subject_id {$whereSql}");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$pg = paginate($total, 15);

$sql = "
    SELECT a.*, st.student_id AS stu_code, st.full_name, sub.code AS subject_code, sub.name AS subject_name, c.code AS course_code
    FROM attendance a
    INNER JOIN teacher_subjects ts ON ts.subject_id = a.subject_id
    INNER JOIN students st ON st.id = a.student_id
    INNER JOIN subjects sub ON sub.id = a.subject_id
    INNER JOIN courses c ON c.id = a.course_id
    {$whereSql}
    ORDER BY a.attendance_date DESC, sub.code, st.full_name
    LIMIT ? OFFSET ?
";
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $p) $stmt->bindValue($i++, $p);
$stmt->bindValue($i++, $pg['perPage'], PDO::PARAM_INT);
$stmt->bindValue($i, $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$records = $stmt->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas mb-3">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label">Subject</label>
        <select name="subject_id" class="form-select">
          <option value="0">All My Subjects</option>
          <?php foreach ($mySubjects as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= $subjectFilter === (int)$s['id'] ? 'selected' : '' ?>>
              <?= e("[{$s['course_code']} S{$s['semester']}] {$s['code']} — {$s['name']}") ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Date</label>
        <input type="date" name="date" class="form-control" value="<?= e($dateFilter) ?>">
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
        <a href="<?= e(url('teacher/attendance/index.php')) ?>" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
        <a href="<?= e(url('teacher/attendance/mark.php')) ?>" class="btn btn-primary text-nowrap"><i class="bi bi-check2-square me-1"></i> Mark</a>
      </div>
    </form>
  </div>
</div>

<div class="card-saas">
  <div class="card-header">
    <h6>Attendance History <span class="badge badge-soft badge-soft-navy ms-1"><?= $total ?></span></h6>
    <a href="<?= e(url('teacher/attendance/report.php')) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Class Reports</a>
  </div>
  <div class="table-responsive">
    <table class="table table-saas align-middle">
      <thead><tr><th>Date</th><th>Student</th><th>Subject</th><th>Status</th><th>Remarks</th><th class="text-end">Edit</th></tr></thead>
      <tbody>
        <?php if (empty($records)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No attendance records found.</td></tr>
        <?php else: ?>
          <?php foreach ($records as $r): ?>
            <?php $bCls = match($r['status']) { 'Present'=>'success', 'Late'=>'warning', 'Excused'=>'info', default=>'danger' }; ?>
            <tr>
              <td class="small text-nowrap"><?= e(format_date($r['attendance_date'])) ?></td>
              <td><strong><?= e($r['full_name']) ?></strong><div class="small text-muted"><code><?= e($r['stu_code']) ?></code></div></td>
              <td class="small"><?= e($r['subject_code']) ?> &middot; <?= e($r['course_code']) ?> S<?= (int)$r['semester'] ?></td>
              <td><span class="badge badge-soft badge-soft-<?= $bCls ?>"><?= e($r['status']) ?></span></td>
              <td class="small text-muted"><?= e($r['remarks'] ?: '—') ?></td>
              <td class="text-end">
                <a href="<?= e(url('teacher/attendance/mark.php?subject_id=' . $r['subject_id'] . '&date=' . $r['attendance_date'])) ?>" class="btn-action edit" title="Edit Day Attendance"><i class="bi bi-pencil"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($total > 0): ?>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2 px-3">
      <span class="small text-muted">Showing <?= $pg['from'] ?>–<?= $pg['to'] ?> of <?= $pg['total'] ?></span>
      <?= render_pagination($pg) ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
