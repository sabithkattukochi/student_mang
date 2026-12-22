<?php
/**
 * ============================================================
 * Teacher - Student Performance Analytics
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();

$teacherPk = (int)$user['teacher_pk'];
$pageTitle = 'Student Performance';
$activeNav = 'performance';
$breadcrumbs = [['label' => 'Student Performance']];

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

$subjectId = (int)($_GET['subject_id'] ?? ($mySubjects[0]['id'] ?? 0));
$selected = null;
foreach ($mySubjects as $s) {
    if ((int)$s['id'] === $subjectId) { $selected = $s; break; }
}

$perfRows = [];
$labels = [];
$scores = [];
if ($selected) {
    $stmt = $pdo->prepare("
        SELECT st.student_id, st.full_name,
               COUNT(m.id) AS exams_count,
               SUM(m.marks_obtained) AS total_obt,
               SUM(m.max_marks) AS total_max
        FROM students st
        INNER JOIN marks m ON m.student_id = st.id AND m.subject_id = ?
        GROUP BY st.id
        ORDER BY (SUM(m.marks_obtained) / NULLIF(SUM(m.max_marks), 0)) DESC
    ");
    $stmt->execute([$subjectId]);
    $perfRows = $stmt->fetchAll();
    foreach ($perfRows as $pr) {
        $labels[] = $pr['full_name'];
        $scores[] = calc_percentage((float)$pr['total_obt'], (float)$pr['total_max'], 1);
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas mb-3">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label">Select Assigned Subject</label>
        <select name="subject_id" class="form-select" onchange="this.form.submit()">
          <?php foreach ($mySubjects as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $subjectId ? 'selected' : '' ?>>
              <?= e("[{$s['course_code']} S{$s['semester']}] {$s['code']} — {$s['name']}") ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card-saas h-100">
      <div class="card-header"><h6>Performance Comparison Chart</h6></div>
      <div class="card-body">
        <?php if (empty($labels)): ?>
          <div class="empty-state py-5"><i class="bi bi-graph-up"></i><p class="small mb-0">No marks recorded for this subject yet.</p></div>
        <?php else: ?>
          <div class="chart-box"><canvas id="stuPerfChart"></canvas></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card-saas h-100">
      <div class="card-header"><h6>Ranked Student Scores</h6></div>
      <div class="table-responsive">
        <table class="table table-saas align-middle">
          <thead><tr><th>Rank</th><th>Student</th><th class="text-center">Avg %</th><th class="text-center">Grade</th></tr></thead>
          <tbody>
            <?php if (empty($perfRows)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">No graded students yet.</td></tr>
            <?php else: ?>
              <?php foreach ($perfRows as $i => $pr): ?>
                <?php $p = calc_percentage((float)$pr['total_obt'], (float)$pr['total_max'], 1); $g = calculate_grade($p); ?>
                <tr>
                  <td class="text-muted fw-bold">#<?= $i + 1 ?></td>
                  <td><strong><?= e($pr['full_name']) ?></strong><div class="small text-muted"><code><?= e($pr['student_id']) ?></code> &middot; <?= (int)$pr['exams_count'] ?> exam(s)</div></td>
                  <td class="text-center fw-bold tabular-nums"><?= $p ?>%</td>
                  <td class="text-center"><span class="badge badge-soft badge-soft-<?= $g['badge'] ?>"><?= $g['grade'] ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const el = document.getElementById('stuPerfChart');
  if (!el) return;
  new Chart(el, {
    type: 'bar',
    data: {
      labels: <?= json_encode($labels) ?>,
      datasets: [{ label: 'Average %', data: <?= json_encode($scores) ?>, backgroundColor: '#0f1f3d', borderRadius: 6, maxBarThickness: 32 }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { x: { beginAtZero: true, max: 100, ticks: { callback: (v) => v + '%' } }, y: { grid: { display: false } } }
    }
  });
});
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
