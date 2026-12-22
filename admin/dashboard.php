<?php
/**
 * ============================================================
 * Administrator Dashboard
 * ============================================================
 * Displays live KPI statistics from MySQL, interactive Chart.js
 * visualizations for attendance & examination performance,
 * recent student registrations, and upcoming examinations.
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Admin Dashboard';
$activeNav = 'dashboard';
$breadcrumbs = [['label' => 'Dashboard']];

// KPI Totals (100% live database queries)
$totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active'")->fetchColumn();
$allStudents   = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$totalTeachers = (int)$pdo->query("SELECT COUNT(*) FROM teachers WHERE status = 'active'")->fetchColumn();
$totalCourses  = (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'active'")->fetchColumn();
$totalSubjects = (int)$pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();

// Today's Attendance Summary
$todayStmt = $pdo->query("
    SELECT
      COUNT(*) AS total,
      SUM(status = 'Present') AS present_cnt,
      SUM(status = 'Late') AS late_cnt,
      SUM(status = 'Absent') AS absent_cnt
    FROM attendance
    WHERE attendance_date = CURDATE()
");
$todayAtt = $todayStmt->fetch() ?: ['total' => 0, 'present_cnt' => 0, 'late_cnt' => 0, 'absent_cnt' => 0];
$todayTotal = (int)$todayAtt['total'];
$todayPresent = (int)$todayAtt['present_cnt'] + (int)$todayAtt['late_cnt'];
$todayPct = calc_percentage($todayPresent, $todayTotal, 1);

// 7-Day Attendance Statistics for Chart.js
$attTrendStmt = $pdo->query("
    SELECT
      attendance_date,
      SUM(status IN ('Present','Late')) AS present_cnt,
      SUM(status = 'Absent') AS absent_cnt,
      COUNT(*) AS total_cnt
    FROM attendance
    WHERE attendance_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY attendance_date
    ORDER BY attendance_date ASC
");
$attRows = $attTrendStmt->fetchAll();
$attLabels = [];
$attPresentData = [];
$attAbsentData = [];
$attMap = [];
foreach ($attRows as $r) {
    $attMap[$r['attendance_date']] = $r;
}
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $attLabels[] = date('d M', strtotime($d));
    $attPresentData[] = isset($attMap[$d]) ? (int)$attMap[$d]['present_cnt'] : 0;
    $attAbsentData[]  = isset($attMap[$d]) ? (int)$attMap[$d]['absent_cnt'] : 0;
}

// Examination Performance (Avg % per Exam for Chart.js)
$examPerfStmt = $pdo->query("
    SELECT
      e.title,
      ROUND(AVG((m.marks_obtained / NULLIF(m.max_marks, 0)) * 100), 1) AS avg_pct
    FROM exams e
    INNER JOIN marks m ON m.exam_id = e.id
    GROUP BY e.id, e.title
    ORDER BY e.exam_date DESC
    LIMIT 6
");
$examPerf = array_reverse($examPerfStmt->fetchAll());
$examLabels = [];
$examScores = [];
foreach ($examPerf as $ep) {
    $shortTitle = strlen($ep['title']) > 22 ? substr($ep['title'], 0, 20) . '..' : $ep['title'];
    $examLabels[] = $shortTitle;
    $examScores[] = (float)$ep['avg_pct'];
}

// Recent Student Registrations
$recentStudents = $pdo->query("
    SELECT s.id, s.student_id, s.full_name, s.email, s.photo, s.semester, s.created_at, s.status,
           c.code AS course_code
    FROM students s
    INNER JOIN courses c ON c.id = s.course_id
    ORDER BY s.created_at DESC
    LIMIT 6
")->fetchAll();

// Upcoming Examinations
$upcomingExams = $pdo->query("
    SELECT e.id, e.title, e.exam_type, e.exam_date, e.semester, e.status, c.code AS course_code
    FROM exams e
    INNER JOIN courses c ON c.id = e.course_id
    ORDER BY (e.status = 'scheduled') DESC, e.exam_date ASC
    LIMIT 5
")->fetchAll();

// Course-wise Student Distribution
$courseDist = $pdo->query("
    SELECT c.code, c.name, COUNT(s.id) AS student_count
    FROM courses c
    LEFT JOIN students s ON s.course_id = c.id AND s.status = 'active'
    GROUP BY c.id, c.code, c.name
    ORDER BY student_count DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<!-- Welcome Hero Banner -->
<div class="navy-banner mb-4">
  <div class="row align-items-center g-3">
    <div class="col-lg-8">
      <div class="small text-uppercase fw-semibold mb-1" style="color:#93c5fd;letter-spacing:0.08em;">Administrator Workspace</div>
      <h2 class="fw-bold mb-1">Welcome back, <?= e($user['name']) ?></h2>
      <p class="mb-0" style="color:#dbeafe;max-width:600px;">
        Monitor institution-wide enrollment, daily attendance, faculty assignments, and examination performance in real time.
      </p>
    </div>
    <div class="col-lg-4 text-lg-end">
      <div class="d-flex flex-wrap justify-content-lg-end gap-2">
        <a href="<?= e(url('admin/students/add.php')) ?>" class="btn btn-light fw-semibold">
          <i class="bi bi-person-plus-fill me-1 text-primary"></i> Add Student
        </a>
        <a href="<?= e(url('admin/reports/index.php')) ?>" class="btn btn-outline-light">
          <i class="bi bi-download me-1"></i> Reports
        </a>
      </div>
    </div>
  </div>
</div>

<!-- KPI Cards Row -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl">
    <div class="kpi-card">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
          <div class="kpi-label">Total Students</div>
          <div class="kpi-value"><?= number_format($totalStudents) ?></div>
        </div>
        <span class="kpi-icon icon-blue"><i class="bi bi-people-fill"></i></span>
      </div>
      <div class="kpi-sub">
        <span class="text-success fw-semibold"><?= number_format($allStudents) ?></span> total registered
      </div>
    </div>
  </div>

  <div class="col-6 col-xl">
    <div class="kpi-card">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
          <div class="kpi-label">Total Teachers</div>
          <div class="kpi-value"><?= number_format($totalTeachers) ?></div>
        </div>
        <span class="kpi-icon icon-indigo"><i class="bi bi-person-workspace"></i></span>
      </div>
      <div class="kpi-sub">Active faculty members</div>
    </div>
  </div>

  <div class="col-6 col-xl">
    <div class="kpi-card">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
          <div class="kpi-label">Courses</div>
          <div class="kpi-value"><?= number_format($totalCourses) ?></div>
        </div>
        <span class="kpi-icon icon-navy"><i class="bi bi-journal-bookmark-fill"></i></span>
      </div>
      <div class="kpi-sub">Active degree programs</div>
    </div>
  </div>

  <div class="col-6 col-xl">
    <div class="kpi-card">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
          <div class="kpi-label">Subjects</div>
          <div class="kpi-value"><?= number_format($totalSubjects) ?></div>
        </div>
        <span class="kpi-icon icon-teal"><i class="bi bi-book-half"></i></span>
      </div>
      <div class="kpi-sub">Mapped across semesters</div>
    </div>
  </div>

  <div class="col-12 col-xl">
    <div class="kpi-card">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
          <div class="kpi-label">Today's Attendance</div>
          <div class="kpi-value"><?= $todayTotal > 0 ? $todayPct . '%' : '—' ?></div>
        </div>
        <span class="kpi-icon icon-green"><i class="bi bi-calendar2-check-fill"></i></span>
      </div>
      <div class="kpi-sub">
        <?php if ($todayTotal > 0): ?>
          <strong><?= $todayPresent ?></strong> present / <?= $todayTotal ?> marked
        <?php else: ?>
          <a href="<?= e(url('admin/attendance/mark.php')) ?>">Mark today's attendance</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Analytics Charts Row -->
<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card-saas h-100">
      <div class="card-header">
        <div>
          <h6 class="mb-0">Attendance Statistics (Last 7 Days)</h6>
          <div class="small text-muted">Daily count of present (incl. late) vs absent entries</div>
        </div>
        <a href="<?= e(url('admin/attendance/index.php')) ?>" class="btn btn-sm btn-outline-navy">View Log</a>
      </div>
      <div class="card-body">
        <div class="chart-box">
          <canvas id="attendanceChart"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card-saas h-100">
      <div class="card-header">
        <div>
          <h6 class="mb-0">Examination Performance</h6>
          <div class="small text-muted">Average percentage scored per exam</div>
        </div>
        <a href="<?= e(url('admin/examinations/index.php')) ?>" class="btn btn-sm btn-outline-navy">Exams</a>
      </div>
      <div class="card-body">
        <?php if (empty($examLabels)): ?>
          <div class="empty-state py-5">
            <i class="bi bi-bar-chart"></i>
            <p class="mb-0 small">No examination marks recorded yet.</p>
          </div>
        <?php else: ?>
          <div class="chart-box">
            <canvas id="examChart"></canvas>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Tables Row: Recent Registrations + Exams & Course Breakdown -->
<div class="row g-3">
  <div class="col-xl-7">
    <div class="card-saas h-100">
      <div class="card-header">
        <div>
          <h6 class="mb-0">Recent Student Registrations</h6>
          <div class="small text-muted">Latest students enrolled in the system</div>
        </div>
        <a href="<?= e(url('admin/students/index.php')) ?>" class="btn btn-sm btn-outline-navy">View All</a>
      </div>
      <div class="table-responsive">
        <table class="table table-saas align-middle">
          <thead>
            <tr>
              <th>Student</th>
              <th>Student ID</th>
              <th>Course / Sem</th>
              <th>Status</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentStudents)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">No students registered yet.</td></tr>
            <?php else: ?>
              <?php foreach ($recentStudents as $st): ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <?php if (!empty($st['photo'])): ?>
                        <img src="<?= e(student_photo_url($st['photo'])) ?>" alt="" class="avatar-circle avatar-sm">
                      <?php else: ?>
                        <span class="avatar-circle avatar-sm"><?= e(user_initials($st['full_name'])) ?></span>
                      <?php endif; ?>
                      <div>
                        <div class="fw-semibold text-dark"><?= e($st['full_name']) ?></div>
                        <div class="small text-muted"><?= e($st['email']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td><code class="small fw-semibold"><?= e($st['student_id']) ?></code></td>
                  <td>
                    <span class="badge badge-soft badge-soft-navy"><?= e($st['course_code']) ?></span>
                    <span class="small text-muted ms-1">Sem <?= (int)$st['semester'] ?></span>
                  </td>
                  <td>
                    <span class="badge badge-soft <?= $st['status'] === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' ?>">
                      <?= e(ucfirst($st['status'])) ?>
                    </span>
                  </td>
                  <td class="text-end">
                    <a href="<?= e(url('admin/students/view.php?id=' . $st['id'])) ?>" class="btn-action view" title="View Profile">
                      <i class="bi bi-eye"></i>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-5">
    <div class="d-flex flex-column gap-3 h-100">
      <!-- Upcoming Exams -->
      <div class="card-saas">
        <div class="card-header">
          <h6 class="mb-0">Examinations Schedule</h6>
          <a href="<?= e(url('admin/examinations/add.php')) ?>" class="btn btn-sm btn-navy">
            <i class="bi bi-plus-lg"></i> New
          </a>
        </div>
        <div class="list-group list-group-flush">
          <?php if (empty($upcomingExams)): ?>
            <div class="p-4 text-center text-muted small">No examinations scheduled.</div>
          <?php else: ?>
            <?php foreach ($upcomingExams as $ex): ?>
              <?php
                $badgeCls = match ($ex['status']) {
                    'completed' => 'badge-soft-success',
                    'ongoing'   => 'badge-soft-warning',
                    default     => 'badge-soft-primary',
                };
              ?>
              <a href="<?= e(url('admin/examinations/results.php?id=' . $ex['id'])) ?>" class="list-group-item list-group-item-action px-3 py-2 border-light">
                <div class="d-flex justify-content-between align-items-center gap-2">
                  <div class="min-w-0">
                    <div class="fw-semibold small text-dark text-truncate"><?= e($ex['title']) ?></div>
                    <div class="text-muted" style="font-size:0.75rem;">
                      <?= e($ex['course_code']) ?> &middot; Sem <?= (int)$ex['semester'] ?> &middot; <?= e(format_date($ex['exam_date'])) ?>
                    </div>
                  </div>
                  <span class="badge badge-soft <?= $badgeCls ?>"><?= e(ucfirst($ex['status'])) ?></span>
                </div>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Course Enrollment Breakdown -->
      <div class="card-saas flex-grow-1">
        <div class="card-header">
          <h6 class="mb-0">Students by Course</h6>
          <a href="<?= e(url('admin/courses/index.php')) ?>" class="small fw-semibold">Manage</a>
        </div>
        <div class="card-body">
          <?php $maxCount = max(1, ...array_map(fn($c) => (int)$c['student_count'], $courseDist ?: [['student_count' => 1]])); ?>
          <?php foreach ($courseDist as $cd): ?>
            <?php $pct = round(((int)$cd['student_count'] / $maxCount) * 100); ?>
            <div class="mb-3 last-mb-0">
              <div class="d-flex justify-content-between small mb-1">
                <span class="fw-semibold text-dark"><?= e($cd['code']) ?> <span class="text-muted fw-normal">&mdash; <?= e($cd['name']) ?></span></span>
                <span class="fw-bold tabular-nums"><?= (int)$cd['student_count'] ?></span>
              </div>
              <div class="progress progress-thin">
                <div class="progress-bar" role="progressbar" style="width:<?= $pct ?>%;background:var(--navy-800);"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // 1. Attendance Trend Chart
  const attCanvas = document.getElementById('attendanceChart');
  if (attCanvas) {
    new Chart(attCanvas, {
      type: 'bar',
      data: {
        labels: <?= json_encode($attLabels) ?>,
        datasets: [
          {
            label: 'Present / Late',
            data: <?= json_encode($attPresentData) ?>,
            backgroundColor: '#1d4ed8',
            borderRadius: 6,
            maxBarThickness: 32
          },
          {
            label: 'Absent',
            data: <?= json_encode($attAbsentData) ?>,
            backgroundColor: '#ef4444',
            borderRadius: 6,
            maxBarThickness: 32
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } }
        },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } }
        }
      }
    });
  }

  // 2. Exam Performance Chart
  const examCanvas = document.getElementById('examChart');
  if (examCanvas) {
    new Chart(examCanvas, {
      type: 'bar',
      data: {
        labels: <?= json_encode($examLabels) ?>,
        datasets: [{
          label: 'Average %',
          data: <?= json_encode($examScores) ?>,
          backgroundColor: ['#0f1f3d', '#1d4ed8', '#0ea5e9', '#10b981', '#6366f1', '#f59e0b'],
          borderRadius: 6,
          maxBarThickness: 38
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (ctx) => 'Avg Score: ' + ctx.parsed.y + '%'
            }
          }
        },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, max: 100, ticks: { callback: (v) => v + '%' }, grid: { color: '#f1f5f9' } }
        }
      }
    });
  }
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
