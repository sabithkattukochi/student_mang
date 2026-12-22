<?php
/**
 * ============================================================
 * Teacher - Examinations & Marks Entry Selector
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();

$teacherPk = (int)$user['teacher_pk'];
$pageTitle = 'Marks Entry';
$activeNav = 'marks';
$breadcrumbs = [['label' => 'Marks Entry']];

$stmt = $pdo->prepare("
    SELECT e.id AS exam_id, e.title, e.exam_type, e.exam_date, e.max_marks, e.status,
           s.id AS subject_id, s.code AS subject_code, s.name AS subject_name,
           c.code AS course_code, s.semester,
           (SELECT COUNT(*) FROM marks m WHERE m.exam_id = e.id AND m.subject_id = s.id) AS entered_count
    FROM teacher_subjects ts
    INNER JOIN subjects s ON s.id = ts.subject_id
    INNER JOIN courses c ON c.id = s.course_id
    INNER JOIN exams e ON e.course_id = s.course_id AND e.semester = s.semester
    WHERE ts.teacher_id = ?
    ORDER BY e.exam_date DESC, s.code
");
$stmt->execute([$teacherPk]);
$rows = $stmt->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas">
  <div class="card-header">
    <div>
      <h6 class="mb-0">Assigned Examinations &amp; Subjects</h6>
      <div class="small text-muted">Select an exam and subject below to enter or update student marks.</div>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-saas align-middle">
      <thead>
        <tr>
          <th>Examination</th>
          <th>Subject</th>
          <th>Course / Sem</th>
          <th>Date</th>
          <th class="text-center">Max Marks</th>
          <th class="text-center">Graded</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No examinations found for your assigned subjects yet.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td>
                <div class="fw-semibold text-dark"><?= e($r['title']) ?></div>
                <span class="badge badge-soft badge-soft-secondary"><?= e($r['exam_type']) ?></span>
              </td>
              <td><code><?= e($r['subject_code']) ?></code> &mdash; <?= e($r['subject_name']) ?></td>
              <td><span class="badge badge-soft badge-soft-navy"><?= e($r['course_code']) ?></span> Sem <?= (int)$r['semester'] ?></td>
              <td class="small text-nowrap"><?= e(format_date($r['exam_date'])) ?></td>
              <td class="text-center"><?= (float)$r['max_marks'] ?></td>
              <td class="text-center"><span class="badge badge-soft badge-soft-primary"><?= (int)$r['entered_count'] ?> saved</span></td>
              <td class="text-end">
                <a href="<?= e(url('teacher/marks/enter.php?exam_id=' . $r['exam_id'] . '&subject_id=' . $r['subject_id'])) ?>" class="btn btn-sm btn-navy">
                  <i class="bi bi-pencil-square me-1"></i> Enter Marks
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
