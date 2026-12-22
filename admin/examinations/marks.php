<?php
/**
 * ============================================================
 * Admin - Enter / Edit Bulk Student Marks
 * ============================================================
 * Automatically computes percentage and letter grade on save
 * (plus live JS preview while typing).
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$examId = (int)($_GET['id'] ?? $_POST['exam_id'] ?? 0);
$exStmt = $pdo->prepare('SELECT e.*, c.code AS course_code, c.name AS course_name FROM exams e INNER JOIN courses c ON c.id = e.course_id WHERE e.id = ? LIMIT 1');
$exStmt->execute([$examId]);
$exam = $exStmt->fetch();

if (!$exam) {
    set_flash('danger', 'Examination not found.');
    redirect('admin/examinations/index.php');
}

$subStmt = $pdo->prepare('SELECT id, code, name FROM subjects WHERE course_id = ? AND semester = ? ORDER BY code');
$subStmt->execute([(int)$exam['course_id'], (int)$exam['semester']]);
$subjects = $subStmt->fetchAll();

$subjectId = (int)($_GET['subject_id'] ?? $_POST['subject_id'] ?? ($subjects[0]['id'] ?? 0));
$maxMarks = (float)$exam['max_marks'];

if (is_post() && $subjectId > 0) {
    require_csrf('admin/examinations/marks.php?id=' . $examId . '&subject_id=' . $subjectId);
    $scores = $_POST['marks'] ?? [];
    $remarks = $_POST['remarks'] ?? [];

    $upsert = $pdo->prepare("
        INSERT INTO marks (exam_id, student_id, subject_id, marks_obtained, max_marks, grade, remarks, entered_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
          marks_obtained = VALUES(marks_obtained),
          max_marks = VALUES(max_marks),
          grade = VALUES(grade),
          remarks = VALUES(remarks),
          entered_by = VALUES(entered_by)
    ");

    $saved = 0;
    foreach ($scores as $stuPk => $val) {
        $val = trim((string)$val);
        if ($val === '' || !is_numeric($val)) continue;
        $num = max(0.0, min($maxMarks, (float)$val));
        $pct = calc_percentage($num, $maxMarks, 2);
        $g = calculate_grade($pct)['grade'];
        $rem = trim($remarks[$stuPk] ?? '') ?: null;
        $upsert->execute([$examId, (int)$stuPk, $subjectId, $num, $maxMarks, $g, $rem, (int)$user['id']]);
        $saved++;
    }

    set_flash('success', "Saved marks for {$saved} student(s). Grades calculated automatically.");
    redirect('admin/examinations/marks.php?id=' . $examId . '&subject_id=' . $subjectId);
}

$stuStmt = $pdo->prepare("SELECT id, student_id, full_name FROM students WHERE course_id = ? AND semester = ? AND status = 'active' ORDER BY full_name");
$stuStmt->execute([(int)$exam['course_id'], (int)$exam['semester']]);
$students = $stuStmt->fetchAll();

$existing = [];
if ($subjectId > 0) {
    $mStmt = $pdo->prepare('SELECT student_id, marks_obtained, remarks, grade FROM marks WHERE exam_id = ? AND subject_id = ?');
    $mStmt->execute([$examId, $subjectId]);
    foreach ($mStmt->fetchAll() as $row) $existing[(int)$row['student_id']] = $row;
}

$pageTitle = 'Enter Marks';
$activeNav = 'examinations';
$breadcrumbs = [
    ['label' => 'Examinations', 'url' => 'admin/examinations/index.php'],
    ['label' => $exam['title'], 'url' => 'admin/examinations/results.php?id=' . $examId],
    ['label' => 'Marks Entry'],
];

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas mb-3">
  <div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <h5 class="fw-bold text-dark mb-1"><?= e($exam['title']) ?></h5>
        <div class="small text-muted">
          <span class="badge badge-soft badge-soft-navy"><?= e($exam['course_code']) ?></span>
          Semester <?= (int)$exam['semester'] ?> &middot; Max Marks: <strong><?= $maxMarks ?></strong> &middot; Pass Marks: <strong><?= (float)$exam['pass_marks'] ?></strong>
        </div>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= e(url('admin/examinations/results.php?id=' . $examId)) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-bar-chart me-1"></i> View Results</a>
      </div>
    </div>

    <?php if (!empty($subjects)): ?>
      <form method="GET" class="row g-2 mt-3 align-items-end">
        <input type="hidden" name="id" value="<?= $examId ?>">
        <div class="col-md-6">
          <label class="form-label">Select Subject</label>
          <select name="subject_id" class="form-select" onchange="this.form.submit()">
            <?php foreach ($subjects as $s): ?>
              <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $subjectId ? 'selected' : '' ?>>
                <?= e($s['code'] . ' — ' . $s['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="card-saas">
  <div class="card-header">
    <h6>Student Marks Entry</h6>
    <span class="small text-muted">Percentages &amp; grades update live as you type</span>
  </div>
  <?php if (empty($subjects)): ?>
    <div class="empty-state"><i class="bi bi-book"></i><p class="small mb-0">No subjects found for this course &amp; semester.</p></div>
  <?php elseif (empty($students)): ?>
    <div class="empty-state"><i class="bi bi-people"></i><p class="small mb-0">No active students enrolled in this class.</p></div>
  <?php else: ?>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="exam_id" value="<?= $examId ?>">
      <input type="hidden" name="subject_id" value="<?= $subjectId ?>">
      <div class="table-responsive">
        <table class="table table-saas align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Student</th>
              <th>Student ID</th>
              <th style="width:160px;">Marks (0–<?= $maxMarks ?>)</th>
              <th class="text-center" style="width:100px;">%</th>
              <th class="text-center" style="width:90px;">Grade</th>
              <th>Remarks</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $i => $st): ?>
              <?php
                $sid = (int)$st['id'];
                $val = $existing[$sid]['marks_obtained'] ?? '';
                $rem = $existing[$sid]['remarks'] ?? '';
              ?>
              <tr>
                <td class="text-muted small"><?= $i + 1 ?></td>
                <td class="fw-semibold text-dark"><?= e($st['full_name']) ?></td>
                <td><code class="small"><?= e($st['student_id']) ?></code></td>
                <td>
                  <input
                    type="number"
                    step="0.5"
                    min="0"
                    max="<?= $maxMarks ?>"
                    name="marks[<?= $sid ?>]"
                    class="form-control form-control-sm mark-input tabular-nums"
                    data-max="<?= $maxMarks ?>"
                    value="<?= e($val) ?>"
                    placeholder="Enter marks"
                  >
                </td>
                <td class="text-center fw-semibold small tabular-nums live-pct">—</td>
                <td class="text-center"><span class="badge badge-soft badge-soft-secondary live-grade">—</span></td>
                <td><input type="text" name="remarks[<?= $sid ?>]" class="form-control form-control-sm" value="<?= e($rem) ?>" placeholder="Optional note"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="card-footer bg-white d-flex justify-content-end gap-2 py-3 px-3">
        <a href="<?= e(url('admin/examinations/index.php')) ?>" class="btn btn-light border px-4">Cancel</a>
        <button type="submit" class="btn btn-navy px-4"><i class="bi bi-save me-1"></i> Save Marks &amp; Grades</button>
      </div>
    </form>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
