<?php
/**
 * ============================================================
 * Teacher - Assigned Courses, Subjects & Class Students
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();

$teacherPk = (int)$user['teacher_pk'];
$pageTitle = 'My Courses & Classes';
$activeNav = 'classes';
$breadcrumbs = [['label' => 'My Courses & Classes']];

$subStmt = $pdo->prepare("
    SELECT s.*, c.code AS course_code, c.name AS course_name, c.department
    FROM teacher_subjects ts
    INNER JOIN subjects s ON s.id = ts.subject_id
    INNER JOIN courses c ON c.id = s.course_id
    WHERE ts.teacher_id = ?
    ORDER BY c.code, s.semester, s.code
");
$subStmt->execute([$teacherPk]);
$subjects = $subStmt->fetchAll();

$selectedSubjectId = (int)($_GET['subject_id'] ?? ($subjects[0]['id'] ?? 0));
$selectedSubject = null;
foreach ($subjects as $s) {
    if ((int)$s['id'] === $selectedSubjectId) { $selectedSubject = $s; break; }
}

$students = [];
if ($selectedSubject) {
    $stStmt = $pdo->prepare("
        SELECT st.*,
               (SELECT COUNT(*) FROM attendance a WHERE a.student_id = st.id AND a.subject_id = ?) AS total_cls,
               (SELECT SUM(a.status IN ('Present','Late','Excused')) FROM attendance a WHERE a.student_id = st.id AND a.subject_id = ?) AS attended_cls
        FROM students st
        WHERE st.course_id = ? AND st.semester = ? AND st.status = 'active'
        ORDER BY st.full_name
    ");
    $stStmt->execute([(int)$selectedSubject['id'], (int)$selectedSubject['id'], (int)$selectedSubject['course_id'], (int)$selectedSubject['semester']]);
    $students = $stStmt->fetchAll();
}

require __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-saas">
      <div class="card-header"><h6>Assigned Subjects (<?= count($subjects) ?>)</h6></div>
      <div class="list-group list-group-flush">
        <?php if (empty($subjects)): ?>
          <div class="p-4 text-center text-muted small">No subjects assigned yet.</div>
        <?php else: ?>
          <?php foreach ($subjects as $s): ?>
            <?php $active = (int)$s['id'] === $selectedSubjectId; ?>
            <a href="?subject_id=<?= (int)$s['id'] ?>" class="list-group-item list-group-item-action px-3 py-3 <?= $active ? 'active' : '' ?>">
              <div class="d-flex justify-content-between align-items-center">
                <span class="fw-bold small"><?= e($s['code']) ?></span>
                <span class="badge <?= $active ? 'bg-light text-primary' : 'badge-soft badge-soft-navy' ?>"><?= e($s['course_code']) ?> S<?= (int)$s['semester'] ?></span>
              </div>
              <div class="small mt-1"><?= e($s['name']) ?></div>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <?php if ($selectedSubject): ?>
      <div class="card-saas">
        <div class="card-header">
          <div>
            <h6 class="mb-0"><?= e($selectedSubject['code'] . ' — ' . $selectedSubject['name']) ?></h6>
            <div class="small text-muted"><?= e($selectedSubject['course_name']) ?> &middot; Semester <?= (int)$selectedSubject['semester'] ?> &middot; <?= count($students) ?> students</div>
          </div>
          <div class="d-flex gap-2">
            <a href="<?= e(url('teacher/attendance/mark.php?subject_id=' . $selectedSubject['id'])) ?>" class="btn btn-sm btn-navy">Mark Attendance</a>
            <a href="<?= e(url('teacher/marks/index.php?subject_id=' . $selectedSubject['id'])) ?>" class="btn btn-sm btn-outline-navy">Enter Marks</a>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-saas align-middle">
            <thead><tr><th>Student</th><th>Student ID</th><th>Contact</th><th class="text-center">Subject Attendance</th></tr></thead>
            <tbody>
              <?php if (empty($students)): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No active students enrolled in this class.</td></tr>
              <?php else: ?>
                <?php foreach ($students as $st): ?>
                  <?php $t = (int)$st['total_cls']; $a = (int)$st['attended_cls']; $p = calc_percentage($a, $t, 1); ?>
                  <tr>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <span class="avatar-circle avatar-sm"><?= e(user_initials($st['full_name'])) ?></span>
                        <span class="fw-semibold text-dark"><?= e($st['full_name']) ?></span>
                      </div>
                    </td>
                    <td><code class="small"><?= e($st['student_id']) ?></code></td>
                    <td class="small">
                      <div><?= e($st['email']) ?></div>
                      <div class="text-muted"><?= e($st['phone']) ?></div>
                    </td>
                    <td class="text-center">
                      <?php if ($t > 0): ?>
                        <span class="badge badge-soft badge-soft-<?= attendance_badge_class($p) ?>"><?= $p ?>% (<?= $a ?>/<?= $t ?>)</span>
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
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
