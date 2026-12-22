<?php
/**
 * ============================================================
 * Admin - Edit Examination
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM exams WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$exam = $stmt->fetch();

if (!$exam) {
    set_flash('danger', 'Examination not found.');
    redirect('admin/examinations/index.php');
}

$pageTitle = 'Edit Examination';
$activeNav = 'examinations';
$breadcrumbs = [
    ['label' => 'Examinations', 'url' => 'admin/examinations/index.php'],
    ['label' => $exam['title']],
];

$courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY code')->fetchAll();
$form = $exam;
$errors = [];

if (is_post()) {
    require_csrf('admin/examinations/edit.php?id=' . $id);
    foreach (['title', 'exam_type', 'course_id', 'semester', 'exam_date', 'max_marks', 'pass_marks', 'status', 'description'] as $f) {
        $form[$f] = trim($_POST[$f] ?? '');
    }
    $maxM = (float)$form['max_marks'];
    $passM = (float)$form['pass_marks'];
    if ($form['title'] === '') $errors[] = 'Title is required.';
    if ($maxM <= 0 || $passM < 0 || $passM > $maxM) $errors[] = 'Invalid max/pass marks values.';

    if (empty($errors)) {
        $pdo->prepare('UPDATE exams SET title=?, exam_type=?, course_id=?, semester=?, exam_date=?, max_marks=?, pass_marks=?, status=?, description=? WHERE id=?')
            ->execute([$form['title'], $form['exam_type'], (int)$form['course_id'], (int)$form['semester'], $form['exam_date'], $maxM, $passM, $form['status'], $form['description'], $id]);
        set_flash('success', 'Examination updated successfully.');
        redirect('admin/examinations/index.php');
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger border-0 mb-3"><ul class="mb-0 small"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul></div>
<?php endif; ?>

<div class="card-saas" style="max-width:780px;">
  <div class="card-header">
    <h6>Edit Examination</h6>
    <a href="<?= e(url('admin/examinations/index.php')) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
  <div class="card-body">
    <form method="POST" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="row g-3">
        <div class="col-md-8">
          <label class="form-label">Title *</label>
          <input type="text" name="title" class="form-control" value="<?= e($form['title']) ?>" required>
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
          <label class="form-label">Date *</label>
          <input type="date" name="exam_date" class="form-control" value="<?= e($form['exam_date']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Max Marks *</label>
          <input type="number" step="0.5" name="max_marks" class="form-control" value="<?= e($form['max_marks']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Pass Marks *</label>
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
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="2"><?= e($form['description']) ?></textarea>
        </div>
      </div>
      <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= e(url('admin/examinations/index.php')) ?>" class="btn btn-light border px-4">Cancel</a>
        <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Update Examination</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
