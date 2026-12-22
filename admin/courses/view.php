<?php
/**
 * ============================================================
 * Admin - Course Details View
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM courses WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    set_flash('danger', 'Course not found.');
    redirect('admin/courses/index.php');
}

$pageTitle = $course['code'] . ' — ' . $course['name'];
$activeNav = 'courses';
$breadcrumbs = [
    ['label' => 'Courses', 'url' => 'admin/courses/index.php'],
    ['label' => $course['code']],
];

$subStmt = $pdo->prepare("
    SELECT s.*,
           GROUP_CONCAT(t.full_name SEPARATOR ', ') AS teachers
    FROM subjects s
    LEFT JOIN teacher_subjects ts ON ts.subject_id = s.id
    LEFT JOIN teachers t ON t.id = ts.teacher_id
    WHERE s.course_id = ?
    GROUP BY s.id
    ORDER BY s.semester, s.code
");
$subStmt->execute([$id]);
$subjects = $subStmt->fetchAll();

$stuStmt = $pdo->prepare('SELECT id, student_id, full_name, email, semester, status FROM students WHERE course_id = ? ORDER BY semester, full_name');
$stuStmt->execute([$id]);
$students = $stuStmt->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="navy-banner mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <span class="badge bg-light text-dark mb-2"><?= e($course['code']) ?> &middot; <?= e($course['department']) ?></span>
      <h2 class="fw-bold mb-1"><?= e($course['name']) ?></h2>
      <p class="mb-0" style="color:#dbeafe;max-width:650px;"><?= e($course['description'] ?: 'Academic program overview.') ?></p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= e(url('admin/subjects/add.php?course_id=' . $id)) ?>" class="btn btn-light btn-sm fw-semibold"><i class="bi bi-plus-lg me-1"></i> Add Subject</a>
      <a href="<?= e(url('admin/courses/edit.php?id=' . $id)) ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-pencil me-1"></i> Edit</a>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-label">Duration</div><div class="kpi-value"><?= (int)$course['duration_years'] ?> Yrs</div></div></div>
  <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-label">Semesters</div><div class="kpi-value"><?= (int)$course['total_semesters'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-label">Subjects</div><div class="kpi-value"><?= count($subjects) ?></div></div></div>
  <div class="col-6 col-md-3"><div class="kpi-card"><div class="kpi-label">Students</div><div class="kpi-value"><?= count($students) ?></div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card-saas h-100">
      <div class="card-header"><h6>Curriculum Subjects</h6></div>
      <div class="table-responsive">
        <table class="table table-saas">
          <thead><tr><th>Code</th><th>Subject</th><th>Sem</th><th>Credits</th><th>Faculty</th></tr></thead>
          <tbody>
            <?php if (empty($subjects)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">No subjects added to this course yet.</td></tr>
            <?php else: ?>
              <?php foreach ($subjects as $s): ?>
                <tr>
                  <td><code><?= e($s['code']) ?></code></td>
                  <td class="fw-semibold"><?= e($s['name']) ?></td>
                  <td>Sem <?= (int)$s['semester'] ?></td>
                  <td><?= (int)$s['credits'] ?></td>
                  <td class="small text-muted"><?= e($s['teachers'] ?: 'Unassigned') ?></td>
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
      <div class="card-header"><h6>Enrolled Students</h6></div>
      <div class="table-responsive">
        <table class="table table-saas">
          <thead><tr><th>Student</th><th>Sem</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (empty($students)): ?>
              <tr><td colspan="3" class="text-center text-muted py-4">No students enrolled yet.</td></tr>
            <?php else: ?>
              <?php foreach ($students as $st): ?>
                <tr>
                  <td>
                    <a href="<?= e(url('admin/students/view.php?id=' . $st['id'])) ?>" class="fw-semibold text-dark"><?= e($st['full_name']) ?></a>
                    <div class="small text-muted"><?= e($st['student_id']) ?></div>
                  </td>
                  <td>Sem <?= (int)$st['semester'] ?></td>
                  <td><span class="badge badge-soft <?= $st['status'] === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= e(ucfirst($st['status'])) ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
