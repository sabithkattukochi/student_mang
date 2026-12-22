<?php
/**
 * ============================================================
 * Student Dashboard (Self-Scoped Records Only)
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('student');
$pdo = get_db();

$stuPk = (int)$user['student_pk'];
$pageTitle = 'Student Dashboard';
$activeNav = 'dashboard';
$breadcrumbs = [['label' => 'Dashboard']];

$stuStmt = $pdo->prepare("
    SELECT s.*, c.code AS course_code, c.name AS course_name, c.duration_years, c.total_semesters
    FROM students s INNER JOIN courses c ON c.id = s.course_id
    WHERE s.id = ? LIMIT 1
");
$stuStmt->execute([$stuPk]);
$student = $stuStmt->fetch();

if (!$student) {
    set_flash('danger', 'Student profile is not linked to your account. Contact admin.');
    logout_user();
    redirect('auth/login.php');
}

// Overall Attendance
$attStmt = $pdo->prepare("
    SELECT COUNT(*) AS total,
           SUM(status IN ('Present','Late','Excused')) AS attended,
           SUM(status = 'Absent') AS absent_cnt
    FROM attendance WHERE student_id = ?
");
$attStmt->execute([$stuPk]);
$att = $attStmt->fetch();
$attTotal = (int)$att['total'];
$attAttended = (int)$att['attended'];
$attPct = calc_percentage($attAttended, $attTotal, 1);

// Overall Academic Performance
$mStmt = $pdo->prepare('SELECT SUM(marks_obtained) AS obt, SUM(max_marks) AS max_m FROM marks WHERE student_id = ?');
$mStmt->execute([$stuPk]);
$mTotals = $mStmt->fetch();
$totalObt = (float)($mTotals['obt'] ?? 0);
$totalMax = (float)($mTotals['max_m'] ?? 0);
$avgPct = calc_percentage($totalObt, $totalMax, 1);
$gradeInfo = calculate_grade($avgPct);

// Subject count
$subCountStmt = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE course_id = ? AND semester = ?');
$subCountStmt->execute([(int)$student['course_id'], (int)$student['semester']]);
$subjectCount = (int)$subCountStmt->fetchColumn();

// Subject-wise Attendance for Chart
$subAttStmt = $pdo->prepare("
    SELECT sub.code, sub.name,
           COUNT(a.id) AS total,
           SUM(a.status IN ('Present','Late','Excused')) AS attended
    FROM subjects sub
    LEFT JOIN attendance a ON a.subject_id = sub.id AND a.student_id = ?
    WHERE sub.course_id = ? AND sub.semester = ?
    GROUP BY sub.id
    ORDER BY sub.code
");
$subAttStmt->execute([$stuPk, (int)$student['course_id'], (int)$student['semester']]);
$subAtt = $subAttStmt->fetchAll();

$attLabels = [];
$attData = [];
foreach ($subAtt as $sa) {
    $attLabels[] = $sa['code'];
    $attData[] = calc_percentage((int)$sa['attended'], (int)$sa['total'], 1);
}

// Recent Marks
$recentMarksStmt = $pdo->prepare("
    SELECT e.title AS exam_title, sub.code, sub.name, m.marks_obtained, m.max_marks, m.grade
    FROM marks m
    INNER JOIN exams e ON e.id = m.exam_id
    INNER JOIN subjects sub ON sub.id = m.subject_id
    WHERE m.student_id = ?
    ORDER BY e.exam_date DESC, sub.code
    LIMIT 6
");
$recentMarksStmt->execute([$stuPk]);
$recentMarks = $recentMarksStmt->fetchAll();

// Upcoming Exams for student's class
$upStmt = $pdo->prepare("
    SELECT title, exam_type, exam_date, status
    FROM exams
    WHERE course_id = ? AND semester = ? AND status IN ('scheduled','ongoing')
    ORDER BY exam_date ASC LIMIT 4
");
$upStmt->execute([(int)$student['course_id'], (int)$student['semester']]);
$upcomingExams = $upStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="navy-banner mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-3">
      <?php if (!empty($student['photo'])): ?>
        <img src="<?= e(student_photo_url($student['photo'])) ?>" alt="" class="avatar-circle avatar-lg" style="border:3px solid #fff;">
      <?php else: ?>
        <div class="avatar-circle avatar-lg" style="border:3px solid rgba(255,255,255,0.6);"><?= e(user_initials($student['full_name'])) ?></div>
      <?php endif; ?>
      <div>
        <div class="small fw-semibold text-uppercase" style="color:#93c5fd;letter-spacing:0.06em;">Student Portal &middot; <?= e($student['student_id']) ?></div>
        <h2 class="fw-bold mb-1">Hello, <?= e($student['full_name']) ?></h2>
        <div style="color:#dbeafe;"><?= e($student['course_name']) ?> (<?= e($student['course_code']) ?>) &middot; Semester <?= (int)$student['semester'] ?></div>
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="<?= e(url('student/report_pdf.php')) ?>" class="btn btn-light btn-sm fw-semibold"><i class="bi bi-file-earmark-pdf text-danger me-1"></i> Report Card (PDF)</a>
      <a href="<?= e(url('student/profile.php')) ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-person me-1"></i> My Profile</a>
    </div>
  </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="kpi-card">
      <div class="d-flex justify-content-between">
        <div><div class="kpi-label">Attendance</div><div class="kpi-value"><?= $attTotal > 0 ? $attPct . '%' : '—' ?></div></div>
        <span class="kpi-icon icon-<?= $attPct >= 75 ? 'green' : 'red' ?>"><i class="bi bi-calendar2-check-fill"></i></span>
      </div>
      <div class="kpi-sub"><?= $attAttended ?> / <?= $attTotal ?> classes attended</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="kpi-card">
      <div class="d-flex justify-content-between">
        <div><div class="kpi-label">Average Score</div><div class="kpi-value"><?= $totalMax > 0 ? $avgPct . '%' : '—' ?></div></div>
        <span class="kpi-icon icon-blue"><i class="bi bi-award-fill"></i></span>
      </div>
      <div class="kpi-sub"><?= $totalMax > 0 ? $totalObt . ' / ' . $totalMax . ' total marks' : 'No results yet' ?></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="kpi-card">
      <div class="d-flex justify-content-between">
        <div><div class="kpi-label">Overall Grade</div><div class="kpi-value"><?= $totalMax > 0 ? e($gradeInfo['grade']) : '—' ?></div></div>
        <span class="kpi-icon icon-indigo"><i class="bi bi-trophy-fill"></i></span>
      </div>
      <div class="kpi-sub"><?= $totalMax > 0 ? e($gradeInfo['label']) : 'Pending evaluation' ?></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="kpi-card">
      <div class="d-flex justify-content-between">
        <div><div class="kpi-label">Subjects</div><div class="kpi-value"><?= $subjectCount ?></div></div>
        <span class="kpi-icon icon-teal"><i class="bi bi-book-half"></i></span>
      </div>
      <div class="kpi-sub">Semester <?= (int)$student['semester'] ?> &middot; <?= e($student['course_code']) ?></div>
    </div>
  </div>
</div>

<?php if ($attTotal > 0 && $attPct < 75): ?>
  <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
    <div><strong>Attendance Notice:</strong> Your overall attendance (<?= $attPct ?>%) is below the 75% eligibility requirement. Please attend upcoming classes regularly.</div>
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card-saas h-100">
      <div class="card-header">
        <h6>Subject-Wise Attendance %</h6>
        <a href="<?= e(url('student/attendance.php')) ?>" class="btn btn-sm btn-outline-navy">Full Log</a>
      </div>
      <div class="card-body">
        <div class="chart-box"><canvas id="stuAttChart"></canvas></div>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card-saas mb-4">
      <div class="card-header">
        <h6>Recent Examination Marks</h6>
        <a href="<?= e(url('student/results.php')) ?>" class="btn btn-sm btn-outline-navy">All Results</a>
      </div>
      <div class="table-responsive">
        <table class="table table-saas align-middle">
          <thead><tr><th>Subject</th><th>Exam</th><th class="text-center">Marks</th><th class="text-center">Grade</th></tr></thead>
          <tbody>
            <?php if (empty($recentMarks)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">No marks published yet.</td></tr>
            <?php else: ?>
              <?php foreach ($recentMarks as $rm): ?>
                <?php $g = calculate_grade(calc_percentage((float)$rm['marks_obtained'], (float)$rm['max_marks'])); ?>
                <tr>
                  <td><strong class="small"><?= e($rm['code']) ?></strong><div class="small text-muted"><?= e($rm['name']) ?></div></td>
                  <td class="small text-muted"><?= e($rm['exam_title']) ?></td>
                  <td class="text-center tabular-nums fw-semibold"><?= (float)$rm['marks_obtained'] ?>/<?= (float)$rm['max_marks'] ?></td>
                  <td class="text-center"><span class="badge badge-soft badge-soft-<?= $g['badge'] ?>"><?= e($rm['grade']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php if (!empty($upcomingExams)): ?>
      <div class="card-saas">
        <div class="card-header"><h6>Upcoming Examinations</h6></div>
        <div class="list-group list-group-flush">
          <?php foreach ($upcomingExams as $ue): ?>
            <div class="list-group-item px-3 py-2 d-flex justify-content-between align-items-center">
              <div>
                <div class="fw-semibold small text-dark"><?= e($ue['title']) ?></div>
                <div class="text-muted" style="font-size:0.75rem;"><?= e($ue['exam_type']) ?> &middot; <?= e(format_date($ue['exam_date'])) ?></div>
              </div>
              <span class="badge badge-soft badge-soft-primary"><?= e(ucfirst($ue['status'])) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const el = document.getElementById('stuAttChart');
  if (!el) return;
  const values = <?= json_encode($attData) ?>;
  new Chart(el, {
    type: 'bar',
    data: {
      labels: <?= json_encode($attLabels) ?>,
      datasets: [{
        label: 'Attendance %',
        data: values,
        backgroundColor: values.map(v => v >= 75 ? '#1d4ed8' : '#ef4444'),
        borderRadius: 6,
        maxBarThickness: 38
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
