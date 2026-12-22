<?php
/**
 * ============================================================
 * Admin - Reports & Analytics Hub
 * ============================================================
 * Student reports, Attendance reports, Examination reports,
 * and Course-wise reports with real PDF and Excel downloads.
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Reports & Exports';
$activeNav = 'reports';
$breadcrumbs = [['label' => 'Reports']];

$courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY code')->fetchAll();
$exams = $pdo->query('SELECT id, title, exam_date FROM exams ORDER BY exam_date DESC')->fetchAll();

// Live preview counts
$cStudents = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$cAttendance = (int)$pdo->query('SELECT COUNT(*) FROM attendance')->fetchColumn();
$cMarks = (int)$pdo->query('SELECT COUNT(*) FROM marks')->fetchColumn();
$cCourses = count($courses);

// Course-wise summary table for quick on-page insight
$courseStats = $pdo->query("
    SELECT c.id, c.code, c.name, c.duration_years, c.total_semesters,
           (SELECT COUNT(*) FROM students s WHERE s.course_id = c.id AND s.status = 'active') AS active_students,
           (SELECT COUNT(*) FROM subjects sub WHERE sub.course_id = c.id) AS subject_count,
           (SELECT ROUND(AVG((m.marks_obtained / NULLIF(m.max_marks, 0)) * 100), 1)
            FROM marks m INNER JOIN students s2 ON s2.id = m.student_id WHERE s2.course_id = c.id) AS avg_score
    FROM courses c
    ORDER BY c.code
")->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="row g-3 mb-4">
  <!-- Student Report Card -->
  <div class="col-md-6">
    <div class="card-saas h-100">
      <div class="card-header">
        <div class="d-flex align-items-center gap-2">
          <span class="kpi-icon icon-blue" style="width:38px;height:38px;font-size:1.05rem;"><i class="bi bi-people-fill"></i></span>
          <div>
            <h6 class="mb-0">Student Directory Report</h6>
            <div class="small text-muted"><?= number_format($cStudents) ?> total records</div>
          </div>
        </div>
      </div>
      <div class="card-body">
        <form class="row g-2" target="_blank">
          <div class="col-6">
            <label class="form-label">Course</label>
            <select name="course_id" class="form-select form-select-sm">
              <option value="0">All Courses</option>
              <?php foreach ($courses as $c): ?>
                <option value="<?= (int)$c['id'] ?>"><?= e($c['code']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label">Semester</label>
            <select name="semester" class="form-select form-select-sm">
              <option value="0">All Semesters</option>
              <?php for ($i = 1; $i <= 8; $i++): ?>
                <option value="<?= $i ?>">Semester <?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <input type="hidden" name="type" value="students">
          <div class="col-6 mt-3">
            <button type="submit" formaction="<?= e(url('admin/reports/export_pdf.php')) ?>" class="btn btn-sm btn-danger w-100">
              <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
            </button>
          </div>
          <div class="col-6 mt-3">
            <button type="submit" formaction="<?= e(url('admin/reports/export_excel.php')) ?>" class="btn btn-sm btn-success w-100">
              <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Attendance Report Card -->
  <div class="col-md-6">
    <div class="card-saas h-100">
      <div class="card-header">
        <div class="d-flex align-items-center gap-2">
          <span class="kpi-icon icon-green" style="width:38px;height:38px;font-size:1.05rem;"><i class="bi bi-calendar2-check-fill"></i></span>
          <div>
            <h6 class="mb-0">Attendance Summary Report</h6>
            <div class="small text-muted"><?= number_format($cAttendance) ?> attendance entries</div>
          </div>
        </div>
      </div>
      <div class="card-body">
        <form class="row g-2">
          <div class="col-6">
            <label class="form-label">Course</label>
            <select name="course_id" class="form-select form-select-sm">
              <option value="0">All Courses</option>
              <?php foreach ($courses as $c): ?>
                <option value="<?= (int)$c['id'] ?>"><?= e($c['code']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label">Semester</label>
            <select name="semester" class="form-select form-select-sm">
              <option value="0">All Semesters</option>
              <?php for ($i = 1; $i <= 8; $i++): ?>
                <option value="<?= $i ?>">Semester <?= $i ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <input type="hidden" name="type" value="attendance">
          <div class="col-6 mt-3">
            <button type="submit" formaction="<?= e(url('admin/reports/export_pdf.php')) ?>" class="btn btn-sm btn-danger w-100">
              <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
            </button>
          </div>
          <div class="col-6 mt-3">
            <button type="submit" formaction="<?= e(url('admin/reports/export_excel.php')) ?>" class="btn btn-sm btn-success w-100">
              <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Examination Report Card -->
  <div class="col-md-6">
    <div class="card-saas h-100">
      <div class="card-header">
        <div class="d-flex align-items-center gap-2">
          <span class="kpi-icon icon-amber" style="width:38px;height:38px;font-size:1.05rem;"><i class="bi bi-award-fill"></i></span>
          <div>
            <h6 class="mb-0">Examination Results Report</h6>
            <div class="small text-muted"><?= number_format($cMarks) ?> mark entries recorded</div>
          </div>
        </div>
      </div>
      <div class="card-body">
        <form class="row g-2">
          <div class="col-12">
            <label class="form-label">Select Examination</label>
            <select name="exam_id" class="form-select form-select-sm">
              <option value="0">All Examinations Combined</option>
              <?php foreach ($exams as $ex): ?>
                <option value="<?= (int)$ex['id'] ?>"><?= e($ex['title'] . ' (' . format_date($ex['exam_date']) . ')') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <input type="hidden" name="type" value="exams">
          <div class="col-6 mt-3">
            <button type="submit" formaction="<?= e(url('admin/reports/export_pdf.php')) ?>" class="btn btn-sm btn-danger w-100">
              <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
            </button>
          </div>
          <div class="col-6 mt-3">
            <button type="submit" formaction="<?= e(url('admin/reports/export_excel.php')) ?>" class="btn btn-sm btn-success w-100">
              <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Course-wise Report Card -->
  <div class="col-md-6">
    <div class="card-saas h-100">
      <div class="card-header">
        <div class="d-flex align-items-center gap-2">
          <span class="kpi-icon icon-indigo" style="width:38px;height:38px;font-size:1.05rem;"><i class="bi bi-journal-bookmark-fill"></i></span>
          <div>
            <h6 class="mb-0">Course-Wise Summary Report</h6>
            <div class="small text-muted"><?= $cCourses ?> degree programs</div>
          </div>
        </div>
      </div>
      <div class="card-body d-flex flex-column justify-content-between">
        <p class="small text-muted mb-3">
          Overview of every academic program including duration, semesters, enrolled student counts, subjects, and average examination scores.
        </p>
        <div class="row g-2">
          <div class="col-6">
            <a href="<?= e(url('admin/reports/export_pdf.php?type=courses')) ?>" class="btn btn-sm btn-danger w-100">
              <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
            </a>
          </div>
          <div class="col-6">
            <a href="<?= e(url('admin/reports/export_excel.php?type=courses')) ?>" class="btn btn-sm btn-success w-100">
              <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Live Course-Wise Summary Preview Table -->
<div class="card-saas">
  <div class="card-header">
    <h6>Course-Wise Academic Overview</h6>
    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-navy no-print"><i class="bi bi-printer me-1"></i> Print Preview</button>
  </div>
  <div class="table-responsive">
    <table class="table table-saas align-middle">
      <thead>
        <tr>
          <th>Code</th>
          <th>Course Name</th>
          <th class="text-center">Duration</th>
          <th class="text-center">Semesters</th>
          <th class="text-center">Active Students</th>
          <th class="text-center">Subjects</th>
          <th class="text-center">Avg Exam Score</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($courseStats as $cs): ?>
          <tr>
            <td><code class="fw-semibold"><?= e($cs['code']) ?></code></td>
            <td class="fw-semibold text-dark"><?= e($cs['name']) ?></td>
            <td class="text-center"><?= (int)$cs['duration_years'] ?> yrs</td>
            <td class="text-center"><?= (int)$cs['total_semesters'] ?></td>
            <td class="text-center fw-bold tabular-nums"><?= (int)$cs['active_students'] ?></td>
            <td class="text-center tabular-nums"><?= (int)$cs['subject_count'] ?></td>
            <td class="text-center fw-bold tabular-nums">
              <?= $cs['avg_score'] !== null ? e($cs['avg_score']) . '%' : '—' ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
