<?php
/**
 * ============================================================
 * Student - Examination Marks & Results (Self-Scoped)
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('student');
$pdo = get_db();

$stuPk = (int)$user['student_pk'];
$pageTitle = 'Examination Results';
$activeNav = 'results';
$breadcrumbs = [['label' => 'Results']];

$stmt = $pdo->prepare("
    SELECT e.id AS exam_id, e.title AS exam_title, e.exam_type, e.exam_date, e.pass_marks,
           sub.code AS subject_code, sub.name AS subject_name, sub.credits,
           m.marks_obtained, m.max_marks, m.grade, m.remarks
    FROM marks m
    INNER JOIN exams e ON e.id = m.exam_id
    INNER JOIN subjects sub ON sub.id = m.subject_id
    WHERE m.student_id = ?
    ORDER BY e.exam_date DESC, sub.code ASC
");
$stmt->execute([$stuPk]);
$rows = $stmt->fetchAll();

$grouped = [];
$grandObt = 0; $grandMax = 0;
foreach ($rows as $r) {
    $grandObt += (float)$r['marks_obtained'];
    $grandMax += (float)$r['max_marks'];
    $grouped[$r['exam_id']]['meta'] = $r;
    $grouped[$r['exam_id']]['items'][] = $r;
}
$overallPct = calc_percentage($grandObt, $grandMax, 1);
$overallGrade = calculate_grade($overallPct);

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
  <div class="small text-muted">Viewing official results for <strong><?= e($user['name']) ?></strong> (<?= e($user['identifier']) ?>)</div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('student/report_pdf.php')) ?>" class="btn btn-sm btn-danger"><i class="bi bi-file-earmark-pdf me-1"></i> Download PDF Report</a>
    <a href="<?= e(url('student/report_excel.php')) ?>" class="btn btn-sm btn-success"><i class="bi bi-file-earmark-excel me-1"></i> Export Excel</a>
    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-navy"><i class="bi bi-printer me-1"></i> Print</button>
  </div>
</div>

<?php if ($grandMax > 0): ?>
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-label">Total Obtained</div><div class="kpi-value"><?= $grandObt ?></div><div class="kpi-sub">out of <?= $grandMax ?></div></div></div>
    <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-label">Overall %</div><div class="kpi-value"><?= $overallPct ?>%</div></div></div>
    <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-label">Cumulative Grade</div><div class="kpi-value"><?= e($overallGrade['grade']) ?></div><div class="kpi-sub"><?= e($overallGrade['label']) ?></div></div></div>
    <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-label">GPA (10-Pt)</div><div class="kpi-value"><?= number_format($overallGrade['point'], 1) ?></div></div></div>
  </div>
<?php endif; ?>

<?php if (empty($grouped)): ?>
  <div class="card-saas empty-state">
    <i class="bi bi-trophy"></i>
    <h6 class="text-dark">No Examination Results Yet</h6>
    <p class="small mb-0">Once your faculty publishes marks, your complete report card will appear here.</p>
  </div>
<?php else: ?>
  <?php foreach ($grouped as $grp): ?>
    <?php
      $meta = $grp['meta'];
      $sumObt = array_sum(array_map(fn($x) => (float)$x['marks_obtained'], $grp['items']));
      $sumMax = array_sum(array_map(fn($x) => (float)$x['max_marks'], $grp['items']));
      $exPct = calc_percentage($sumObt, $sumMax, 1);
      $exG = calculate_grade($exPct);
      $passedAll = min(array_map(fn($x) => (float)$x['marks_obtained'], $grp['items'])) >= (float)$meta['pass_marks'];
    ?>
    <div class="card-saas mb-4">
      <div class="card-header">
        <div>
          <h6 class="mb-0"><?= e($meta['exam_title']) ?></h6>
          <div class="small text-muted"><?= e($meta['exam_type']) ?> &middot; <?= e(format_date($meta['exam_date'])) ?></div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <span class="small fw-semibold">Total: <?= $sumObt ?>/<?= $sumMax ?> (<?= $exPct ?>%)</span>
          <span class="badge badge-soft badge-soft-<?= $exG['badge'] ?>"><?= e($exG['grade']) ?></span>
          <span class="badge badge-soft <?= $passedAll ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= $passedAll ? 'PASS' : 'FAIL' ?></span>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-saas align-middle">
          <thead>
            <tr>
              <th>Code</th>
              <th>Subject</th>
              <th class="text-center">Marks Obtained</th>
              <th class="text-center">Max Marks</th>
              <th class="text-center">Percentage</th>
              <th class="text-center">Grade</th>
              <th>Remarks</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($grp['items'] as $item): ?>
              <?php $rp = calc_percentage((float)$item['marks_obtained'], (float)$item['max_marks'], 1); $rg = calculate_grade($rp); ?>
              <tr>
                <td><code><?= e($item['subject_code']) ?></code></td>
                <td class="fw-semibold text-dark"><?= e($item['subject_name']) ?></td>
                <td class="text-center fw-bold tabular-nums"><?= (float)$item['marks_obtained'] ?></td>
                <td class="text-center tabular-nums text-muted"><?= (float)$item['max_marks'] ?></td>
                <td class="text-center tabular-nums"><?= $rp ?>%</td>
                <td class="text-center"><span class="badge badge-soft badge-soft-<?= $rg['badge'] ?>"><?= e($item['grade']) ?></span></td>
                <td class="small text-muted"><?= e($item['remarks'] ?: '—') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
