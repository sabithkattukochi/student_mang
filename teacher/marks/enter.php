<?php
/**
 * ============================================================
 * Teacher - Enter/Edit Examination Marks (Permission-Enforced)
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();

$teacherPk = (int)$user['teacher_pk'];
$examId = (int)($_GET['exam_id'] ?? $_POST['exam_id'] ?? 0);
$subjectId = (int)($_GET['subject_id'] ?? $_POST['subject_id'] ?? 0);

// Strictly enforce teacher assignment permission
if (!teacher_owns_subject($pdo, $teacherPk, $subjectId)) {
    set_flash('danger', 'Permission denied: you can only enter marks for your assigned subjects.');
    redirect('teacher/marks/index.php');
}

$exStmt = $pdo->prepare('SELECT * FROM exams WHERE id = ? LIMIT 1');
$exStmt->execute([$examId]);
$exam = $exStmt->fetch();

$subStmt = $pdo->prepare('SELECT s.*, c.code AS course_code FROM subjects s INNER JOIN courses c ON c.id = s.course_id WHERE s.id = ? LIMIT 1');
$subStmt->execute([$subjectId]);
$subject = $subStmt->fetch();

if (!$exam || !$subject || (int)$exam['course_id'] !== (int)$subject['course_id'] || (int)$exam['semester'] !== (int)$subject['semester']) {
    set_flash('danger', 'Invalid examination or subject selection.');
    redirect('teacher/marks/index.php');
}

$maxMarks = (float)$exam['max_marks'];

if (is_post()) {
    require_csrf("teacher/marks/enter.php?exam_id={$examId}&subject_id={$subjectId}");
    $scores = $_POST['marks'] ?? [];
    $remarks = $_POST['remarks'] ?? [];
    $upsert = $pdo->prepare("
        INSERT INTO marks (exam_id, student_id, subject_id, marks_obtained, max_marks, grade, remarks, entered_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
          marks_obtained = VALUES(marks_obtained), max_marks = VALUES(max_marks),
          grade = VALUES(grade), remarks = VALUES(remarks), entered_by = VALUES(entered_by)
    ");
    $count = 0;
    foreach ($scores as $stuPk => $val) {
        $val = trim((string)$val);
        if ($val === '' || !is_numeric($val)) continue;
        $num = max(0.0, min($maxMarks, (float)$val));
        $g = calculate_grade(calc_percentage($num, $maxMarks, 2))['grade'];
        $upsert->execute([$examId, (int)$stuPk, $subjectId, $num, $maxMarks, $g, trim($remarks[$stuPk] ?? '') ?: null, (int)$user['id']]);
        $count++;
    }
    set_flash('success', "Marks saved for {$count} student(s) in {$subject['code']}.");
    redirect("teacher/marks/enter.php?exam_id={$examId}&subject_id={$subjectId}");
}

$stuStmt = $pdo->prepare("SELECT id, student_id, full_name FROM students WHERE course_id = ? AND semester = ? AND status = 'active' ORDER BY full_name");
$stuStmt->execute([(int)$subject['course_id'], (int)$subject['semester']]);
$students = $stuStmt->fetchAll();

$existing = [];
$mStmt = $pdo->prepare('SELECT student_id, marks_obtained, remarks FROM marks WHERE exam_id = ? AND subject_id = ?');
$mStmt->execute([$examId, $subjectId]);
foreach ($mStmt->fetchAll() as $row) $existing[(int)$row['student_id']] = $row;

$pageTitle = 'Enter Marks — ' . $subject['code'];
$activeNav = 'marks';
$breadcrumbs = [
    ['label' => 'Marks Entry', 'url' => 'teacher/marks/index.php'],
    ['label' => $subject['code']],
];

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas">
  <div class="card-header">
    <div>
      <h6 class="mb-0"><?= e($exam['title']) ?> &middot; <?= e($subject['code'] . ' — ' . $subject['name']) ?></h6>
      <div class="small text-muted"><?= e($subject['course_code']) ?> Sem <?= (int)$subject['semester'] ?> &middot; Max Marks: <strong><?= $maxMarks ?></strong> &middot; Pass: <strong><?= (float)$exam['pass_marks'] ?></strong></div>
    </div>
    <a href="<?= e(url('teacher/marks/index.php')) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="exam_id" value="<?= $examId ?>">
    <input type="hidden" name="subject_id" value="<?= $subjectId ?>">
    <div class="table-responsive">
      <table class="table table-saas align-middle">
        <thead><tr><th>#</th><th>Student</th><th>ID</th><th style="width:155px;">Marks (0–<?= $maxMarks ?>)</th><th class="text-center">%</th><th class="text-center">Grade</th><th>Remarks</th></tr></thead>
        <tbody>
          <?php foreach ($students as $i => $st): ?>
            <?php $sid = (int)$st['id']; ?>
            <tr>
              <td class="small text-muted"><?= $i + 1 ?></td>
              <td class="fw-semibold text-dark"><?= e($st['full_name']) ?></td>
              <td><code class="small"><?= e($st['student_id']) ?></code></td>
              <td><input type="number" step="0.5" min="0" max="<?= $maxMarks ?>" name="marks[<?= $sid ?>]" class="form-control form-control-sm mark-input tabular-nums" data-max="<?= $maxMarks ?>" value="<?= e($existing[$sid]['marks_obtained'] ?? '') ?>"></td>
              <td class="text-center small fw-semibold tabular-nums live-pct">—</td>
              <td class="text-center"><span class="badge badge-soft badge-soft-secondary live-grade">—</span></td>
              <td><input type="text" name="remarks[<?= $sid ?>]" class="form-control form-control-sm" value="<?= e($existing[$sid]['remarks'] ?? '') ?>" placeholder="Optional"></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end py-3 px-3">
      <button type="submit" class="btn btn-navy px-4"><i class="bi bi-save me-1"></i> Save Marks &amp; Calculate Grades</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
