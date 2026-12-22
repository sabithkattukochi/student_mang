<?php
/**
 * ============================================================
 * Admin - Edit Course
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM courses WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    set_flash('danger', 'Course not found.');
    redirect('admin/courses/index.php');
}

$pageTitle = 'Edit Course';
$activeNav = 'courses';
$breadcrumbs = [
    ['label' => 'Courses', 'url' => 'admin/courses/index.php'],
    ['label' => $course['code'], 'url' => 'admin/courses/view.php?id=' . $id],
    ['label' => 'Edit'],
];

$errors = [];
$form = $course;

if (is_post()) {
    require_csrf('admin/courses/edit.php?id=' . $id);
    foreach (['code', 'name', 'duration_years', 'total_semesters', 'department', 'description', 'status'] as $f) {
        $form[$f] = trim($_POST[$f] ?? '');
    }
    $form['code'] = strtoupper($form['code']);

    if ($form['code'] === '' || $form['name'] === '' || $form['department'] === '') {
        $errors[] = 'Code, name, and department are required.';
    }
    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id FROM courses WHERE code = ? AND id != ?');
        $dup->execute([$form['code'], $id]);
        if ($dup->fetch()) $errors[] = 'Another course already uses code ' . $form['code'] . '.';
    }
    if (empty($errors)) {
        $pdo->prepare('UPDATE courses SET code=?, name=?, duration_years=?, total_semesters=?, department=?, description=?, status=? WHERE id=?')
            ->execute([$form['code'], $form['name'], (int)$form['duration_years'], (int)$form['total_semesters'], $form['department'], $form['description'], $form['status'] === 'inactive' ? 'inactive' : 'active', $id]);
        set_flash('success', 'Course updated successfully.');
        redirect('admin/courses/view.php?id=' . $id);
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger border-0 mb-3"><ul class="mb-0 small"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul></div>
<?php endif; ?>

<div class="card-saas" style="max-width:780px;">
  <div class="card-header">
    <h6>Edit Course &mdash; <?= e($course['code']) ?></h6>
    <a href="<?= e(url('admin/courses/view.php?id=' . $id)) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
  <div class="card-body">
    <form method="POST" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Course Code *</label>
          <input type="text" name="code" class="form-control text-uppercase" value="<?= e($form['code']) ?>" required>
        </div>
        <div class="col-md-8">
          <label class="form-label">Course Name *</label>
          <input type="text" name="name" class="form-control" value="<?= e($form['name']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Department *</label>
          <input type="text" name="department" class="form-control" value="<?= e($form['department']) ?>" required>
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
          <textarea name="description" class="form-control" rows="3"><?= e($form['description']) ?></textarea>
        </div>
      </div>
      <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= e(url('admin/courses/view.php?id=' . $id)) ?>" class="btn btn-light border px-4">Cancel</a>
        <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Update Course</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
