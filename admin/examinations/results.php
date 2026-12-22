<?php
/**
 * ============================================================
 * Admin - Examination Results & Grade Distribution
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$examId = (int)($_GET['id'] ?? 0);
$exStmt = $pdo->prepare('SELECT e.*, c.code AS course_code, c.name AS course_name FROM exams e INNER JOIN courses c ON c.id = e.course_id WHERE e.id = ? LIMIT 1');
$exStmt->execute([$examId]);
$exam = $exStmt->fetch();

if (!$exam) {
    set_flash('danger', 'Examination not found.');
    redirect('admin/examinations/index.php');
}

$pageTitle = 'Exam Results — ' . $exam['title'];
$activeNav = 'examinations';
$breadcrumbs = [
    ['label' => 'Examinations', 'url' => 'admin/examinations/index.php'],
    ['label' => 'Results'],
];

// Aggregate per student across all subjects entered for this exam
$resStmt = $pdo->prepare("
    SELECT s.id, s.student_id, s.full_name,
           COUNT(m.id) AS subjects_count,
           SUM(m.marks_obtained) AS total_obtained,
           SUM(m.max_marks) AS total_max,
           MIN(m.marks_obtained) AS min_score
    FROM students s
    INNER JOIN marks m ON m.student_id = s.id AND m.exam_id = ?
    GROUP BY s.id, s.student_id, s.full_name
    ORDER BY (SUM(m.marks_obtained) / NULLIF(SUM(m.max_marks), 0)) DESC
");
$resStmt->execute([$examId]);
$results = $resStmt->fetchAll();

// Grade distribution for Chart.js
$gStmt = $pdo->prepare('SELECT grade, COUNT(*) AS cnt FROM marks WHERE exam_id = ? GROUP BY grade');
$gStmt->execute([$examId]);
$gradeMap = ['A+' => 0, 'A' => 0, 'B+' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
foreach ($gStmt->fetchAll() as $gr) {
    if (isset($gradeMap[$gr['grade']])) $gradeMap[$gr['grade']] = (int)$gr['cnt'];
}

$passedCount = 0; $avgSum = 0;
foreach ($results as $r) {
    $pct = calc_percentage((float)$r['total_obtained'], (float)$r['total_max'], 2);
    $avgSum += $pct;
    if ((float)$r['min_score'] >= (float)$exam['pass_marks']) $passedCount++;
}
$classAvg = count($results) > 0 ? round($avgSum / count($results), 1) : 0;
$passRate = count($results) > 0 ? calc_percentage($passedCount, count($results), 1) : 0;

require __DIR__ . '/../../includes/header.php';
?>

<div class="navy-banner mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <span class="badge bg-light text-dark mb-2"><?= e($exam['course_code']) ?> &middot; Semester <?= (int)$exam['semester'] ?> &middot; <?= e($exam['exam_type']) ?></span>
      <h2 class="fw-bold mb-1"><?= e($exam['title']) ?></h2>
      <div class="small" style="color:#dbeafe;">Held on <?= e(format_date($exam['exam_date'])) ?> &middot; Max <?= (float)$exam['max_marks'] ?> / Pass <?= (float)$exam['pass_marks'] ?></div>
    </div>
    <div class="d-flex flex-wrap gap-2 no-print">
      <a href="<?= e(url('admin/examinations/marks.php?id=' . $examId)) ?>" class="btn btn-light btn-sm fw-semibold"><i class="bi bi-pencil-square me-1"></i> Enter / Edit Marks</a>
      <a href="<?= e(url('admin/reports/export_pdf.php?type=exams&exam_id=' . $examId)) ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
      <a href="<?= e(url('admin/reports/export_excel.php?type=exams&exam_id=' . $examId)) ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-file-earmark-excel me-1"></i> Excel</a>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Students Graded</div><div class="kpi-value"><?= count($results) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Class Average</div><div class="kpi-value"><?= count($results) ? $classAvg . '%' : '—' ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Pass Rate</div><div class="kpi-value text-success"><?= count($results) ? $passRate . '%' : '—' ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="kpi-card"><div class="kpi-label">Failed (≥1 subj)</div><div class="kpi-value text-danger"><?= count($results) - $passedCount ?></div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card-saas h-100">
      <div class="card-header"><h6>Student Result Sheet (Ranked)</h6></div>
      <div class="table-responsive">
        <table class="table table-saas align-middle">
          <thead>
            <tr>
              <th>Rank</th>
              <th>Student</th>
              <th class="text-center">Subjects</th>
              <th class="text-center">Total Marks</th>
              <th class="text-center">Percentage</th>
              <th class="text-center">Grade</th>
              <th class="text-center">Result</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($results)): ?>
              <tr><td colspan="7" class="text-center text-muted py-4">No marks entered yet for this examination.</td></tr>
            <?php else: ?>
              <?php foreach ($results as $idx => $r): ?>
                <?php
                  $pct = calc_percentage((float)$r['total_obtained'], (float)$r['total_max'], 1);
                  $g = calculate_grade($pct);
                  $passedAll = (float)$r['min_score'] >= (float)$exam['pass_marks'];
                ?>
                <tr>
                  <td class="fw-bold text-muted">#<?= $idx + 1 ?></td>
                  <td>
                    <a href="<?= e(url('admin/students/view.php?id=' . $r['id'])) ?>" class="fw-semibold text-dark"><?= e($r['full_name']) ?></a>
                    <div class="small text-muted"><code><?= e($r['student_id']) ?></code></div>
                  </td>
                  <td class="text-center"><?= (int)$r['subjects_count'] ?></td>
                  <td class="text-center tabular-nums fw-semibold"><?= (float)$r['total_obtained'] ?> / <?= (float)$r['total_max'] ?></td>
                  <td class="text-center tabular-nums fw-bold"><?= $pct ?>%</td>
                  <td class="text-center"><span class="badge badge-soft badge-soft-<?= $g['badge'] ?>"><?= $g['grade'] ?></span></td>
                  <td class="text-center">
                    <span class="badge badge-soft <?= $passedAll ? 'badge-soft-success' : 'badge-soft-danger' ?>">
                      <?= $passedAll ? 'PASS' : 'FAIL' ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card-saas h-100">
      <div class="card-header"><h6>Grade Distribution</h6></div>
      <div class="card-body">
        <div class="chart-box"><canvas id="gradeChart"></canvas></div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const el = document.getElementById('gradeChart');
  if (!el) return;
  new Chart(el, {
    type: 'doughnut',
    data: {
      labels: <?= json_encode(array_keys($gradeMap)) ?>,
      datasets: [{
        data: <?= json_encode(array_values($gradeMap)) ?>,
        backgroundColor: ['#059669', '#10b981', '#1d4ed8', '#3b82f6', '#f59e0b', '#fb923c', '#ef4444'],
        borderWidth: 2,
        borderColor: '#ffffff'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } } }
    }
  });
});
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
