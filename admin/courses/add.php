<?php
/**
 * ============================================================
 * Admin - Add Course
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Add Course';
$activeNav = 'courses';
$breadcrumbs = [
    ['label' => 'Courses', 'url' => 'admin/courses/index.php'],
    ['label' => 'Add Course'],
];

$errors = [];
$form = ['code' => '', 'name' => '', 'duration_years' => '3', 'total_semesters' => '6', 'department' => '', 'description' => '', 'status' => 'active'];

if (is_post()) {
    require_csrf('admin/courses/add.php');
    foreach ($form as $k => $v) $form[$k] = trim($_POST[$k] ?? (string)$v);
    $form['code'] = strtoupper($form['code']);

    if ($form['code'] === '') $errors[] = 'Course code is required.';
    if ($form['name'] === '') $errors[] = 'Course name is required.';
    if ($form['department'] === '') $errors[] = 'Department is required.';
    if ((int)$form['duration_years'] < 1 || (int)$form['duration_years'] > 6) $errors[] = 'Duration must be between 1 and 6 years.';
    if ((int)$form['total_semesters'] < 1 || (int)$form['total_semesters'] > 12) $errors[] = 'Total semesters must be between 1 and 12.';

    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id FROM courses WHERE code = ?');
        $dup->execute([$form['code']]);
        if ($dup->fetch()) $errors[] = 'A course with code ' . $form['code'] . ' already exists.';
    }

    if (empty($errors)) {
        $pdo->prepare('INSERT INTO courses (code, name, duration_years, total_semesters, department, description, status) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$form['code'], $form['name'], (int)$form['duration_years'], (int)$form['total_semesters'], $form['department'], $form['description'], $form['status']]);
        set_flash('success', "Course {$form['code']} created successfully.");
        redirect('admin/courses/index.php');
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger border-0 mb-3"><ul class="mb-0 small"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul></div>
<?php endif; ?>

<div class="card-saas" style="max-width:780px;">
  <div class="card-header">
    <h6>Create New Course</h6>
    <a href="<?= e(url('admin/courses/index.php')) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
  <div class="card-body">
    <form method="POST" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Course Code *</label>
          <input type="text" name="code" class="form-control text-uppercase" value="<?= e($form['code']) ?>" placeholder="e.g. MCA" required>
        </div>
        <div class="col-md-8">
          <label class="form-label">Course Name *</label>
          <input type="text" name="name" class="form-control" value="<?= e($form['name']) ?>" placeholder="e.g. Master of Computer Applications" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Department *</label>
          <input type="text" name="department" class="form-control" value="<?= e($form['department']) ?>" placeholder="Computer Science" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Duration (Years) *</label>
          <input type="number" name="duration_years" class="form-control" min="1" max="6" value="<?= e($form['duration_years']) ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Total Semesters *</label>
          <input type="number" name="total_semesters" class="form-control" min="1" max="12" value="<?= e($form['total_semesters']) ?>" required>
        </div>
        <div class="col-md-2">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $form['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3" placeholder="Brief summary of the program curriculum..."><?= e($form['description']) ?></textarea>
        </div>
      </div>
      <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= e(url('admin/courses/index.php')) ?>" class="btn btn-light border px-4">Cancel</a>
        <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Save Course</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
