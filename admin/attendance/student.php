<?php
/**
 * ============================================================
 * Admin - Individual Student Attendance Breakdown
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT s.*, c.code AS course_code, c.name AS course_name FROM students s INNER JOIN courses c ON c.id = s.course_id WHERE s.id = ? LIMIT 1");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('danger', 'Student not found.');
    redirect('admin/attendance/index.php');
}

$pageTitle = 'Attendance — ' . $student['full_name'];
$activeNav = 'attendance';
$breadcrumbs = [
    ['label' => 'Attendance', 'url' => 'admin/attendance/index.php'],
    ['label' => $student['student_id']],
];

$subStmt = $pdo->prepare("
    SELECT sub.code, sub.name,
           COUNT(a.id) AS total,
           SUM(a.status IN ('Present','Late','Excused')) AS attended,
           SUM(a.status = 'Absent') AS absent_cnt
    FROM subjects sub
    LEFT JOIN attendance a ON a.subject_id = sub.id AND a.student_id = ?
    WHERE sub.course_id = ? AND sub.semester = ?
    GROUP BY sub.id
    ORDER BY sub.code
");
$subStmt->execute([$id, (int)$student['course_id'], (int)$student['semester']]);
$subjectStats = $subStmt->fetchAll();

$logStmt = $pdo->prepare("
    SELECT a.*, sub.code AS subject_code, sub.name AS subject_name
    FROM attendance a
    INNER JOIN subjects sub ON sub.id = a.subject_id
    WHERE a.student_id = ?
    ORDER BY a.attendance_date DESC
    LIMIT 60
");
$logStmt->execute([$id]);
$logs = $logStmt->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas mb-4">
  <div class="card-header">
    <div>
      <h6 class="mb-0"><?= e($student['full_name']) ?> (<?= e($student['student_id']) ?>)</h6>
      <div class="small text-muted"><?= e($student['course_name']) ?> &middot; Semester <?= (int)$student['semester'] ?></div>
    </div>
    <a href="<?= e(url('admin/students/view.php?id=' . $id)) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-person me-1"></i> View Profile</a>
  </div>
  <div class="table-responsive">
    <table class="table table-saas">
      <thead><tr><th>Subject</th><th class="text-center">Total Classes</th><th class="text-center">Attended</th><th class="text-center">Absent</th><th style="width:200px;">Percentage</th></tr></thead>
      <tbody>
        <?php foreach ($subjectStats as $ss): ?>
          <?php $p = calc_percentage((int)$ss['attended'], (int)$ss['total'], 1); $cls = attendance_badge_class($p); ?>
          <tr>
            <td class="fw-semibold"><?= e($ss['code']) ?> &mdash; <?= e($ss['name']) ?></td>
            <td class="text-center"><?= (int)$ss['total'] ?></td>
            <td class="text-center text-success fw-semibold"><?= (int)$ss['attended'] ?></td>
            <td class="text-center text-danger fw-semibold"><?= (int)$ss['absent_cnt'] ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="progress progress-thin flex-grow-1"><div class="progress-bar bg-<?= $cls ?>" style="width:<?= $p ?>%;"></div></div>
                <span class="small fw-bold tabular-nums"><?= (int)$ss['total'] > 0 ? $p . '%' : '—' ?></span>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card-saas">
  <div class="card-header"><h6>Recent Attendance Log</h6></div>
  <div class="table-responsive">
    <table class="table table-saas">
      <thead><tr><th>Date</th><th>Subject</th><th>Status</th><th>Remarks</th></tr></thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">No attendance entries found.</td></tr>
        <?php else: ?>
          <?php foreach ($logs as $l): ?>
            <?php $bCls = match($l['status']) { 'Present'=>'success','Late'=>'warning','Excused'=>'info',default=>'danger' }; ?>
            <tr>
              <td class="small"><?= e(format_date($l['attendance_date'])) ?></td>
              <td><?= e($l['subject_code']) ?> &mdash; <?= e($l['subject_name']) ?></td>
              <td><span class="badge badge-soft badge-soft-<?= $bCls ?>"><?= e($l['status']) ?></span></td>
              <td class="small text-muted"><?= e($l['remarks'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
