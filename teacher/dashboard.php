<?php
/**
 * ============================================================
 * Teacher Dashboard
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();

$teacherPk = (int)($user['teacher_pk'] ?? 0);
$pageTitle = 'Teacher Dashboard';
$activeNav = 'dashboard';
$breadcrumbs = [['label' => 'Dashboard']];

// Assigned subjects
$subStmt = $pdo->prepare("
    SELECT s.id, s.code, s.name, s.course_id, s.semester, s.credits, c.code AS course_code, c.name AS course_name,
           (SELECT COUNT(*) FROM students st WHERE st.course_id = s.course_id AND st.semester = s.semester AND st.status = 'active') AS student_count
    FROM teacher_subjects ts
    INNER JOIN subjects s ON s.id = ts.subject_id
    INNER JOIN courses c ON c.id = s.course_id
    WHERE ts.teacher_id = ?
    ORDER BY c.code, s.semester, s.code
");
$subStmt->execute([$teacherPk]);
$assignedSubjects = $subStmt->fetchAll();

$subjectIds = array_map(fn($r) => (int)$r['id'], $assignedSubjects);
$uniqueCourses = count(array_unique(array_map(fn($r) => (int)$r['course_id'], $assignedSubjects)));

// Total unique students across assigned classes
$classKeys = array_unique(array_map(fn($r) => $r['course_id'] . ':' . $r['semester'], $assignedSubjects));
$totalStudents = 0;
foreach ($classKeys as $ck) {
    [$cid, $sem] = explode(':', $ck);
    $st = $pdo->prepare("SELECT COUNT(*) FROM students WHERE course_id = ? AND semester = ? AND status = 'active'");
    $st->execute([(int)$cid, (int)$sem]);
    $totalStudents += (int)$st->fetchColumn();
}

$todayMarked = 0;
$avgScore = 0.0;
$subjectPerfLabels = [];
$subjectPerfData = [];

if (!empty($subjectIds)) {
    $in = implode(',', array_fill(0, count($subjectIds), '?'));

    $tmStmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE() AND subject_id IN ({$in})");
    $tmStmt->execute($subjectIds);
    $todayMarked = (int)$tmStmt->fetchColumn();

    $perfStmt = $pdo->prepare("
        SELECT s.code, ROUND(AVG((m.marks_obtained / NULLIF(m.max_marks, 0)) * 100), 1) AS avg_pct
        FROM subjects s
        LEFT JOIN marks m ON m.subject_id = s.id
        WHERE s.id IN ({$in})
        GROUP BY s.id, s.code
        ORDER BY s.code
    ");
    $perfStmt->execute($subjectIds);
    $pRows = $perfStmt->fetchAll();
    $validPcts = [];
    foreach ($pRows as $pr) {
        $subjectPerfLabels[] = $pr['code'];
        $val = $pr['avg_pct'] !== null ? (float)$pr['avg_pct'] : 0.0;
        $subjectPerfData[] = $val;
        if ($pr['avg_pct'] !== null) $validPcts[] = $val;
    }
    if (!empty($validPcts)) $avgScore = round(array_sum($validPcts) / count($validPcts), 1);
}

require __DIR__ . '/../includes/header.php';
?>

<div class="navy-banner mb-4">
  <div class="row align-items-center g-3">
    <div class="col-lg-8">
      <div class="small text-uppercase fw-semibold mb-1" style="color:#93c5fd;letter-spacing:0.08em;">Faculty Workspace &middot; <?= e($user['department'] ?? '') ?></div>
      <h2 class="fw-bold mb-1">Welcome, <?= e($user['name']) ?></h2>
      <p class="mb-0" style="color:#dbeafe;">Manage your assigned classes, daily attendance, examination marks, and student performance analytics.</p>
    </div>
    <div class="col-lg-4 text-lg-end">
      <div class="d-flex flex-wrap justify-content-lg-end gap-2">
        <a href="<?= e(url('teacher/attendance/mark.php')) ?>" class="btn btn-light fw-semibold"><i class="bi bi-check2-square me-1 text-primary"></i> Mark Attendance</a>
        <a href="<?= e(url('teacher/marks/index.php')) ?>" class="btn btn-outline-light"><i class="bi bi-pencil-square me-1"></i> Enter Marks</a>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="kpi-card"><div class="d-flex justify-content-between"><div><div class="kpi-label">Assigned Courses</div><div class="kpi-value"><?= $uniqueCourses ?></div></div><span class="kpi-icon icon-navy"><i class="bi bi-journal-bookmark-fill"></i></span></div><div class="kpi-sub">Active degree programs</div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi-card"><div class="d-flex justify-content-between"><div><div class="kpi-label">Assigned Subjects</div><div class="kpi-value"><?= count($assignedSubjects) ?></div></div><span class="kpi-icon icon-blue"><i class="bi bi-book-half"></i></span></div><div class="kpi-sub">Current academic year</div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi-card"><div class="d-flex justify-content-between"><div><div class="kpi-label">Students in Classes</div><div class="kpi-value"><?= $totalStudents ?></div></div><span class="kpi-icon icon-teal"><i class="bi bi-people-fill"></i></span></div><div class="kpi-sub"><?= $todayMarked ?> attendance entries today</div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi-card"><div class="d-flex justify-content-between"><div><div class="kpi-label">Avg Class Score</div><div class="kpi-value"><?= $avgScore > 0 ? $avgScore . '%' : '—' ?></div></div><span class="kpi-icon icon-green"><i class="bi bi-graph-up-arrow"></i></span></div><div class="kpi-sub">Across graded subjects</div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card-saas h-100">
      <div class="card-header">
        <h6>My Assigned Subjects</h6>
        <a href="<?= e(url('teacher/classes.php')) ?>" class="btn btn-sm btn-outline-navy">View Classes</a>
      </div>
      <div class="table-responsive">
        <table class="table table-saas align-middle">
          <thead><tr><th>Subject</th><th>Course / Sem</th><th class="text-center">Students</th><th class="text-end">Quick Actions</th></tr></thead>
          <tbody>
            <?php if (empty($assignedSubjects)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">No subjects have been assigned to you yet. Contact the administrator.</td></tr>
            <?php else: ?>
              <?php foreach ($assignedSubjects as $sub): ?>
                <tr>
                  <td>
                    <div class="fw-semibold text-dark"><?= e($sub['name']) ?></div>
                    <code class="small"><?= e($sub['code']) ?></code> &middot; <span class="small text-muted"><?= (int)$sub['credits'] ?> credits</span>
                  </td>
                  <td><span class="badge badge-soft badge-soft-navy"><?= e($sub['course_code']) ?></span> <span class="small text-muted">Sem <?= (int)$sub['semester'] ?></span></td>
                  <td class="text-center fw-bold"><?= (int)$sub['student_count'] ?></td>
                  <td class="text-end text-nowrap">
                    <a href="<?= e(url('teacher/attendance/mark.php?subject_id=' . $sub['id'])) ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Attendance</a>
                    <a href="<?= e(url('teacher/marks/index.php?subject_id=' . $sub['id'])) ?>" class="btn btn-sm btn-outline-secondary py-0 px-2">Marks</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card-saas h-100">
      <div class="card-header"><h6>Subject Average Performance</h6></div>
      <div class="card-body">
        <?php if (empty($subjectPerfLabels)): ?>
          <div class="empty-state py-5"><i class="bi bi-bar-chart"></i><p class="small mb-0">No subject data yet.</p></div>
        <?php else: ?>
          <div class="chart-box"><canvas id="teacherPerfChart"></canvas></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('teacherPerfChart');
  if (!ctx) return;
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($subjectPerfLabels) ?>,
      datasets: [{
        label: 'Average %',
        data: <?= json_encode($subjectPerfData) ?>,
        backgroundColor: '#1d4ed8',
        borderRadius: 6,
        maxBarThickness: 36
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, max: 100, ticks: { callback: (v) => v + '%' }, grid: { color: '#f1f5f9' } }
      }
    }
  });
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
