<?php
/**
 * ============================================================
 * Student - Overall & Subject-Wise Attendance (Self-Scoped)
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('student');
$pdo = get_db();

$stuPk = (int)$user['student_pk'];
$pageTitle = 'My Attendance';
$activeNav = 'attendance';
$breadcrumbs = [['label' => 'Attendance']];

$sumStmt = $pdo->prepare("
    SELECT COUNT(*) AS total,
           SUM(status = 'Present') AS present_cnt,
           SUM(status = 'Late') AS late_cnt,
           SUM(status = 'Absent') AS absent_cnt,
           SUM(status = 'Excused') AS excused_cnt
    FROM attendance WHERE student_id = ?
");
$sumStmt->execute([$stuPk]);
$sum = $sumStmt->fetch();
$tot = (int)$sum['total'];
$att = (int)$sum['present_cnt'] + (int)$sum['late_cnt'] + (int)$sum['excused_cnt'];
$pct = calc_percentage($att, $tot, 1);

$subStmt = $pdo->prepare("
    SELECT sub.id, sub.code, sub.name,
           COUNT(a.id) AS total_classes,
           SUM(a.status IN ('Present','Late','Excused')) AS attended,
           SUM(a.status = 'Absent') AS absent_cnt
    FROM subjects sub
    LEFT JOIN attendance a ON a.subject_id = sub.id AND a.student_id = ?
    WHERE sub.course_id = ? AND sub.semester = ?
    GROUP BY sub.id
    ORDER BY sub.code
");
$subStmt->execute([$stuPk, (int)$user['course_id'], (int)$user['semester']]);
$subjectStats = $subStmt->fetchAll();

$logStmt = $pdo->prepare("
    SELECT a.attendance_date, a.status, a.remarks, sub.code, sub.name
    FROM attendance a
    INNER JOIN subjects sub ON sub.id = a.subject_id
    WHERE a.student_id = ?
    ORDER BY a.attendance_date DESC
    LIMIT 60
");
$logStmt->execute([$stuPk]);
$logs = $logStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Overall Rate</div><div class="kpi-value text-<?= $pct >= 75 ? 'success' : 'danger' ?>"><?= $tot > 0 ? $pct . '%' : '—' ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Total Classes</div><div class="kpi-value"><?= $tot ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Present / Late</div><div class="kpi-value text-success"><?= (int)$sum['present_cnt'] + (int)$sum['late_cnt'] ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Absent</div><div class="kpi-value text-danger"><?= (int)$sum['absent_cnt'] ?></div></div></div>
</div>

<div class="card-saas mb-4">
  <div class="card-header"><h6>Subject-Wise Attendance Breakdown</h6></div>
  <div class="table-responsive">
    <table class="table table-saas align-middle">
      <thead><tr><th>Subject</th><th class="text-center">Total</th><th class="text-center">Attended</th><th class="text-center">Absent</th><th style="width:220px;">Attendance %</th></tr></thead>
      <tbody>
        <?php foreach ($subjectStats as $ss): ?>
          <?php $st = (int)$ss['total_classes']; $sa = (int)$ss['attended']; $sp = calc_percentage($sa, $st, 1); $cls = attendance_badge_class($sp); ?>
          <tr>
            <td><strong><?= e($ss['name']) ?></strong> <span class="small text-muted">(<?= e($ss['code']) ?>)</span></td>
            <td class="text-center tabular-nums"><?= $st ?></td>
            <td class="text-center text-success fw-semibold tabular-nums"><?= $sa ?></td>
            <td class="text-center text-danger fw-semibold tabular-nums"><?= (int)$ss['absent_cnt'] ?></td>
            <td>
              <?php if ($st > 0): ?>
                <div class="d-flex align-items-center gap-2">
                  <div class="progress progress-thin flex-grow-1"><div class="progress-bar bg-<?= $cls ?>" style="width:<?= $sp ?>%;"></div></div>
                  <span class="small fw-bold tabular-nums" style="width:45px;"><?= $sp ?>%</span>
                </div>
              <?php else: ?>
                <span class="small text-muted">Not marked yet</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card-saas">
  <div class="card-header"><h6>Detailed Attendance Log</h6></div>
  <div class="table-responsive">
    <table class="table table-saas">
      <thead><tr><th>Date</th><th>Subject</th><th>Status</th><th>Remarks</th></tr></thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">No attendance entries recorded yet.</td></tr>
        <?php else: ?>
          <?php foreach ($logs as $l): ?>
            <?php $bCls = match($l['status']) { 'Present'=>'success', 'Late'=>'warning', 'Excused'=>'info', default=>'danger' }; ?>
            <tr>
              <td class="small"><?= e(format_date($l['attendance_date'])) ?></td>
              <td><code><?= e($l['code']) ?></code> &mdash; <?= e($l['name']) ?></td>
              <td><span class="badge badge-soft badge-soft-<?= $bCls ?>"><?= e($l['status']) ?></span></td>
              <td class="small text-muted"><?= e($l['remarks'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
