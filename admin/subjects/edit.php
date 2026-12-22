<?php
/**
 * ============================================================
 * Admin - Edit Subject & Primary Teacher Assignment
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM subjects WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$subject = $stmt->fetch();

if (!$subject) {
    set_flash('danger', 'Subject not found.');
    redirect('admin/subjects/index.php');
}

$pageTitle = 'Edit Subject';
$activeNav = 'subjects';
$breadcrumbs = [
    ['label' => 'Subjects', 'url' => 'admin/subjects/index.php'],
    ['label' => $subject['code']],
];

$curTeacherStmt = $pdo->prepare('SELECT teacher_id FROM teacher_subjects WHERE subject_id = ? LIMIT 1');
$curTeacherStmt->execute([$id]);
$currentTeacherId = (int)$curTeacherStmt->fetchColumn();

$courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY code')->fetchAll();
$teachers = $pdo->query("SELECT id, employee_id, full_name FROM teachers WHERE status = 'active' ORDER BY full_name")->fetchAll();
$errors = [];
$form = $subject;
$form['teacher_id'] = $currentTeacherId;

if (is_post()) {
    require_csrf('admin/subjects/edit.php?id=' . $id);
    foreach (['code', 'name', 'course_id', 'semester', 'credits', 'description', 'teacher_id'] as $f) {
        $form[$f] = trim($_POST[$f] ?? '');
    }
    $form['code'] = strtoupper($form['code']);

    if ($form['code'] === '' || $form['name'] === '') $errors[] = 'Code and name are required.';
    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id FROM subjects WHERE code = ? AND id != ?');
        $dup->execute([$form['code'], $id]);
        if ($dup->fetch()) $errors[] = 'Subject code already exists.';
    }
    if (empty($errors)) {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE subjects SET code=?, name=?, course_id=?, semester=?, credits=?, description=? WHERE id=?')
            ->execute([$form['code'], $form['name'], (int)$form['course_id'], (int)$form['semester'], (int)$form['credits'], $form['description'], $id]);

        $pdo->prepare('DELETE FROM teacher_subjects WHERE subject_id = ?')->execute([$id]);
        if ((int)$form['teacher_id'] > 0) {
            $pdo->prepare('INSERT INTO teacher_subjects (teacher_id, subject_id, academic_year) VALUES (?, ?, ?)')
                ->execute([(int)$form['teacher_id'], $id, '2026-27']);
        }
        $pdo->commit();
        set_flash('success', 'Subject updated successfully.');
        redirect('admin/subjects/index.php');
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger border-0 mb-3"><ul class="mb-0 small"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul></div>
<?php endif; ?>

<div class="card-saas" style="max-width:780px;">
  <div class="card-header">
    <h6>Edit Subject &mdash; <?= e($subject['code']) ?></h6>
    <a href="<?= e(url('admin/subjects/index.php')) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
  <div class="card-body">
    <form method="POST" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Subject Code *</label>
          <input type="text" name="code" class="form-control text-uppercase" value="<?= e($form['code']) ?>" required>
        </div>
        <div class="col-md-8">
          <label class="form-label">Subject Name *</label>
          <input type="text" name="name" class="form-control" value="<?= e($form['name']) ?>" required>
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
          <select name="semester" class="form-select" required>
            <?php for ($i = 1; $i <= 8; $i++): ?>
              <option value="<?= $i ?>" <?= (int)$form['semester'] === $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Credits</label>
          <input type="number" name="credits" class="form-control" min="1" max="10" value="<?= e($form['credits']) ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Assigned Teacher</label>
          <select name="teacher_id" class="form-select">
            <option value="">-- Unassigned --</option>
            <?php foreach ($teachers as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= (int)$form['teacher_id'] === (int)$t['id'] ? 'selected' : '' ?>>
                <?= e($t['full_name'] . ' (' . $t['employee_id'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="2"><?= e($form['description']) ?></textarea>
        </div>
      </div>
      <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= e(url('admin/subjects/index.php')) ?>" class="btn btn-light border px-4">Cancel</a>
        <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Update Subject</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
