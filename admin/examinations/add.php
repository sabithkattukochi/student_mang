<?php
/**
 * ============================================================
 * Admin - Create Examination
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Create Examination';
$activeNav = 'examinations';
$breadcrumbs = [
    ['label' => 'Examinations', 'url' => 'admin/examinations/index.php'],
    ['label' => 'Create'],
];

$courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY code')->fetchAll();
$errors = [];
$form = [
    'title'       => '',
    'exam_type'   => 'Mid-Term',
    'course_id'   => $courses[0]['id'] ?? '',
    'semester'    => '2',
    'exam_date'   => date('Y-m-d'),
    'max_marks'   => '100',
    'pass_marks'  => '40',
    'status'      => 'scheduled',
    'description' => '',
];

if (is_post()) {
    require_csrf('admin/examinations/add.php');
    foreach ($form as $k => $v) $form[$k] = trim($_POST[$k] ?? (string)$v);
    $maxM = (float)$form['max_marks'];
    $passM = (float)$form['pass_marks'];

    if ($form['title'] === '') $errors[] = 'Examination title is required.';
    if ((int)$form['course_id'] <= 0) $errors[] = 'Course is required.';
    if ($maxM <= 0) $errors[] = 'Maximum marks must be greater than zero.';
    if ($passM < 0 || $passM > $maxM) $errors[] = 'Pass marks must be between 0 and maximum marks.';

    if (empty($errors)) {
        $pdo->prepare("
            INSERT INTO exams (title, exam_type, course_id, semester, exam_date, max_marks, pass_marks, status, description, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $form['title'], $form['exam_type'], (int)$form['course_id'], (int)$form['semester'],
            $form['exam_date'], $maxM, $passM, $form['status'], $form['description'], (int)$user['id'],
        ]);
        $exId = (int)$pdo->lastInsertId();
        create_notification($pdo, 'Examination Scheduled', $form['title'] . ' is scheduled for ' . format_date($form['exam_date']) . '.', 'info', null, 'student', 'student/results.php');
        set_flash('success', 'Examination created successfully.');
        redirect('admin/examinations/marks.php?id=' . $exId);
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger border-0 mb-3"><ul class="mb-0 small"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul></div>
<?php endif; ?>

<div class="card-saas" style="max-width:780px;">
  <div class="card-header">
    <h6>Schedule New Examination</h6>
    <a href="<?= e(url('admin/examinations/index.php')) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
  <div class="card-body">
    <form method="POST" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-8">
          <label class="form-label">Examination Title *</label>
          <input type="text" name="title" class="form-control" value="<?= e($form['title']) ?>" placeholder="e.g. MCA Final Examination 2026" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Exam Type</label>
          <select name="exam_type" class="form-select">
            <?php foreach (['Internal', 'Mid-Term', 'Final', 'Practical'] as $tp): ?>
              <option value="<?= $tp ?>" <?= $form['exam_type'] === $tp ? 'selected' : '' ?>><?= $tp ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label">Course *</label>
          <select name="course_id" class="form-select" required>
            <?php foreach ($courses as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= (int)$form['course_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['code'] . ' - ' . $c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Semester *</label>
          <select name="semester" class="form-select">
            <?php for ($i = 1; $i <= 8; $i++): ?>
              <option value="<?= $i ?>" <?= (int)$form['semester'] === $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Exam Date *</label>
          <input type="date" name="exam_date" class="form-control" value="<?= e($form['exam_date']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Max Marks per Subject *</label>
          <input type="number" step="0.5" name="max_marks" class="form-control" value="<?= e($form['max_marks']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Passing Marks *</label>
          <input type="number" step="0.5" name="pass_marks" class="form-control" value="<?= e($form['pass_marks']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="scheduled" <?= $form['status'] === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
            <option value="ongoing" <?= $form['status'] === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
            <option value="completed" <?= $form['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Description / Instructions</label>
          <textarea name="description" class="form-control" rows="2"><?= e($form['description']) ?></textarea>
        </div>
      </div>
      <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= e(url('admin/examinations/index.php')) ?>" class="btn btn-light border px-4">Cancel</a>
        <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Create Examination</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
