<?php
/**
 * ============================================================
 * Admin - Individual Student Profile View
 * ============================================================
 * Displays complete personal profile, attendance summary by
 * subject, examination results with grades, and quick actions.
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT s.*, c.code AS course_code, c.name AS course_name, c.duration_years, u.last_login
    FROM students s
    INNER JOIN courses c ON c.id = s.course_id
    INNER JOIN users u ON u.id = s.user_id
    WHERE s.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('danger', 'Student record not found.');
    redirect('admin/students/index.php');
}

$pageTitle = $student['full_name'];
$activeNav = 'students';
$breadcrumbs = [
    ['label' => 'Students', 'url' => 'admin/students/index.php'],
    ['label' => $student['student_id']],
];

// Overall Attendance
$attStmt = $pdo->prepare("
    SELECT
      COUNT(*) AS total,
      SUM(status = 'Present') AS present_cnt,
      SUM(status = 'Late') AS late_cnt,
      SUM(status = 'Absent') AS absent_cnt,
      SUM(status = 'Excused') AS excused_cnt
    FROM attendance WHERE student_id = ?
");
$attStmt->execute([$id]);
$att = $attStmt->fetch();
$attTotal = (int)$att['total'];
$attAttended = (int)$att['present_cnt'] + (int)$att['late_cnt'] + (int)$att['excused_cnt'];
$attPct = calc_percentage($attAttended, $attTotal, 1);

// Subject-wise Attendance
$subAttStmt = $pdo->prepare("
    SELECT sub.code, sub.name,
      COUNT(a.id) AS total_classes,
      SUM(a.status IN ('Present','Late','Excused')) AS attended,
      SUM(a.status = 'Absent') AS absent_cnt
    FROM subjects sub
    LEFT JOIN attendance a ON a.subject_id = sub.id AND a.student_id = ?
    WHERE sub.course_id = ? AND sub.semester = ?
    GROUP BY sub.id, sub.code, sub.name
    ORDER BY sub.code
");
$subAttStmt->execute([$id, (int)$student['course_id'], (int)$student['semester']]);
$subAttendance = $subAttStmt->fetchAll();

// Exam Marks
$marksStmt = $pdo->prepare("
    SELECT e.id AS exam_id, e.title AS exam_title, e.exam_type, e.exam_date,
           sub.code AS subject_code, sub.name AS subject_name,
           m.marks_obtained, m.max_marks, m.grade, m.remarks
    FROM marks m
    INNER JOIN exams e ON e.id = m.exam_id
    INNER JOIN subjects sub ON sub.id = m.subject_id
    WHERE m.student_id = ?
    ORDER BY e.exam_date DESC, sub.code ASC
");
$marksStmt->execute([$id]);
$allMarks = $marksStmt->fetchAll();

$totalObt = 0; $totalMax = 0;
$groupedExams = [];
foreach ($allMarks as $m) {
    $totalObt += (float)$m['marks_obtained'];
    $totalMax += (float)$m['max_marks'];
    $groupedExams[$m['exam_id']]['meta'] = $m;
    $groupedExams[$m['exam_id']]['rows'][] = $m;
}
$overallPct = calc_percentage($totalObt, $totalMax, 1);
$overallGrade = calculate_grade($overallPct);

require __DIR__ . '/../../includes/header.php';
?>

<!-- Profile Header Banner -->
<div class="navy-banner mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
      <?php if (!empty($student['photo'])): ?>
        <img src="<?= e(student_photo_url($student['photo'])) ?>" alt="<?= e($student['full_name']) ?>" class="avatar-circle avatar-xl">
      <?php else: ?>
        <div class="avatar-circle avatar-xl"><?= e(user_initials($student['full_name'])) ?></div>
      <?php endif; ?>
      <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <h2 class="fw-bold mb-0"><?= e($student['full_name']) ?></h2>
          <span class="badge bg-light text-dark"><?= e($student['student_id']) ?></span>
        </div>
        <div class="mt-1" style="color:#dbeafe;">
          <?= e($student['course_name']) ?> (<?= e($student['course_code']) ?>) &middot; Semester <?= (int)$student['semester'] ?>
        </div>
        <div class="small mt-1" style="color:#bfdbfe;">
          <i class="bi bi-envelope me-1"></i><?= e($student['email']) ?> &nbsp;|&nbsp;
          <i class="bi bi-telephone me-1"></i><?= e($student['phone']) ?>
        </div>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2 no-print">
      <a href="<?= e(url('admin/attendance/student.php?id=' . $id)) ?>" class="btn btn-outline-light btn-sm">
        <i class="bi bi-calendar2-check me-1"></i> Full Attendance
      </a>
      <a href="<?= e(url('admin/students/edit.php?id=' . $id)) ?>" class="btn btn-light btn-sm fw-semibold">
        <i class="bi bi-pencil me-1"></i> Edit Profile
      </a>
      <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm">
        <i class="bi bi-printer me-1"></i> Print
      </button>
    </div>
  </div>
</div>

<!-- Quick Stats -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="kpi-label">Attendance</div>
      <div class="kpi-value"><?= $attTotal > 0 ? $attPct . '%' : '—' ?></div>
      <div class="kpi-sub"><?= $attAttended ?> / <?= $attTotal ?> classes</div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="kpi-label">Academic Avg</div>
      <div class="kpi-value"><?= $totalMax > 0 ? $overallPct . '%' : '—' ?></div>
      <div class="kpi-sub"><?= $totalMax > 0 ? $totalObt . ' / ' . $totalMax . ' marks' : 'No marks yet' ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="kpi-label">Overall Grade</div>
      <div class="kpi-value"><?= $totalMax > 0 ? e($overallGrade['grade']) : '—' ?></div>
      <div class="kpi-sub"><?= $totalMax > 0 ? e($overallGrade['label']) : 'Pending' ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="kpi-card">
      <div class="kpi-label">Status</div>
      <div class="kpi-value fs-4 text-capitalize"><?= e($student['status']) ?></div>
      <div class="kpi-sub">Admitted <?= e($student['admission_year']) ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Personal Info Card -->
  <div class="col-lg-4">
    <div class="card-saas h-100">
      <div class="card-header"><h6>Personal Information</h6></div>
      <div class="card-body">
        <dl class="row small mb-0">
          <dt class="col-5 text-muted mb-2">Student ID</dt>
          <dd class="col-7 fw-semibold mb-2"><code><?= e($student['student_id']) ?></code></dd>
          <dt class="col-5 text-muted mb-2">Date of Birth</dt>
          <dd class="col-7 mb-2"><?= e(format_date($student['dob'])) ?></dd>
          <dt class="col-5 text-muted mb-2">Gender</dt>
          <dd class="col-7 mb-2"><?= e($student['gender']) ?></dd>
          <dt class="col-5 text-muted mb-2">Course</dt>
          <dd class="col-7 mb-2"><?= e($student['course_code']) ?> (<?= (int)$student['duration_years'] ?> yrs)</dd>
          <dt class="col-5 text-muted mb-2">Semester</dt>
          <dd class="col-7 mb-2">Semester <?= (int)$student['semester'] ?></dd>
          <dt class="col-5 text-muted mb-2">Admission Year</dt>
          <dd class="col-7 mb-2"><?= e($student['admission_year']) ?></dd>
          <dt class="col-5 text-muted mb-2">Last Login</dt>
          <dd class="col-7 mb-2"><?= e(format_datetime($student['last_login'])) ?></dd>
          <dt class="col-12 text-muted mb-1 mt-2">Address</dt>
          <dd class="col-12 text-dark mb-0"><?= e($student['address']) ?></dd>
        </dl>
      </div>
    </div>
  </div>

  <!-- Subject-wise Attendance -->
  <div class="col-lg-8">
    <div class="card-saas mb-4">
      <div class="card-header">
        <h6>Subject-wise Attendance (Semester <?= (int)$student['semester'] ?>)</h6>
      </div>
      <div class="table-responsive">
        <table class="table table-saas">
          <thead>
            <tr>
              <th>Subject</th>
              <th class="text-center">Attended</th>
              <th class="text-center">Absent</th>
              <th style="width:180px;">Percentage</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($subAttendance)): ?>
              <tr><td colspan="4" class="text-center text-muted py-3">No subjects assigned for this semester.</td></tr>
            <?php else: ?>
              <?php foreach ($subAttendance as $sa): ?>
                <?php
                  $t = (int)$sa['total_classes'];
                  $a = (int)$sa['attended'];
                  $p = calc_percentage($a, $t, 1);
                  $cls = attendance_badge_class($p);
                ?>
                <tr>
                  <td>
                    <span class="fw-semibold"><?= e($sa['name']) ?></span>
                    <span class="small text-muted ms-1">(<?= e($sa['code']) ?>)</span>
                  </td>
                  <td class="text-center tabular-nums"><?= $a ?> / <?= $t ?></td>
                  <td class="text-center tabular-nums"><?= (int)$sa['absent_cnt'] ?></td>
                  <td>
                    <?php if ($t > 0): ?>
                      <div class="d-flex align-items-center gap-2">
                        <div class="progress progress-thin flex-grow-1">
                          <div class="progress-bar bg-<?= $cls ?>" style="width:<?= $p ?>%;"></div>
                        </div>
                        <span class="small fw-semibold tabular-nums" style="width:42px;"><?= $p ?>%</span>
                      </div>
                    <?php else: ?>
                      <span class="small text-muted">Not marked</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Examination Results -->
    <div class="card-saas">
      <div class="card-header"><h6>Examination Results</h6></div>
      <div class="card-body">
        <?php if (empty($groupedExams)): ?>
          <div class="empty-state py-3">
            <i class="bi bi-journal-x"></i>
            <p class="small mb-0">No examination marks recorded for this student yet.</p>
          </div>
        <?php else: ?>
          <?php foreach ($groupedExams as $grp): ?>
            <?php
              $exMeta = $grp['meta'];
              $sumObt = array_sum(array_map(fn($r) => (float)$r['marks_obtained'], $grp['rows']));
              $sumMax = array_sum(array_map(fn($r) => (float)$r['max_marks'], $grp['rows']));
              $exPct = calc_percentage($sumObt, $sumMax, 1);
              $exG = calculate_grade($exPct);
            ?>
            <div class="border rounded-3 mb-3 overflow-hidden">
              <div class="bg-light px-3 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
                <div>
                  <span class="fw-bold text-dark"><?= e($exMeta['exam_title']) ?></span>
                  <span class="small text-muted ms-2"><?= e(format_date($exMeta['exam_date'])) ?></span>
                </div>
                <div class="small">
                  Total: <strong><?= $sumObt ?>/<?= $sumMax ?></strong> &middot;
                  <strong><?= $exPct ?>%</strong>
                  <span class="badge badge-soft badge-soft-<?= $exG['badge'] ?> ms-1"><?= $exG['grade'] ?></span>
                </div>
              </div>
              <div class="table-responsive">
                <table class="table table-sm table-saas mb-0">
                  <thead>
                    <tr>
                      <th>Subject</th>
                      <th class="text-center">Marks</th>
                      <th class="text-center">Percentage</th>
                      <th class="text-center">Grade</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($grp['rows'] as $row): ?>
                      <?php $rp = calc_percentage((float)$row['marks_obtained'], (float)$row['max_marks'], 1); $rg = calculate_grade($rp); ?>
                      <tr>
                        <td><?= e($row['subject_code']) ?> &mdash; <?= e($row['subject_name']) ?></td>
                        <td class="text-center tabular-nums"><?= (float)$row['marks_obtained'] ?> / <?= (float)$row['max_marks'] ?></td>
                        <td class="text-center tabular-nums"><?= $rp ?>%</td>
                        <td class="text-center"><span class="badge badge-soft badge-soft-<?= $rg['badge'] ?>"><?= e($row['grade']) ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
