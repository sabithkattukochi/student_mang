<?php
/**
 * ============================================================
 * Admin - Add Subject & Assign Course/Teacher
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Add Subject';
$activeNav = 'subjects';
$breadcrumbs = [
    ['label' => 'Subjects', 'url' => 'admin/subjects/index.php'],
    ['label' => 'Add Subject'],
];

$courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY code')->fetchAll();
$teachers = $pdo->query("SELECT id, employee_id, full_name FROM teachers WHERE status = 'active' ORDER BY full_name")->fetchAll();
$errors = [];

$form = [
    'code'        => '',
    'name'        => '',
    'course_id'   => (string)($_GET['course_id'] ?? ($courses[0]['id'] ?? '')),
    'semester'    => '1',
    'credits'     => '4',
    'description' => '',
    'teacher_id'  => '',
];

if (is_post()) {
    require_csrf('admin/subjects/add.php');
    foreach ($form as $k => $v) $form[$k] = trim($_POST[$k] ?? (string)$v);
    $form['code'] = strtoupper($form['code']);

    if ($form['code'] === '' || $form['name'] === '') $errors[] = 'Subject code and name are required.';
    if ((int)$form['course_id'] <= 0) $errors[] = 'Please select a course.';

    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id FROM subjects WHERE code = ?');
        $dup->execute([$form['code']]);
        if ($dup->fetch()) $errors[] = 'Subject code ' . $form['code'] . ' already exists.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO subjects (code, name, course_id, semester, credits, description) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$form['code'], $form['name'], (int)$form['course_id'], (int)$form['semester'], (int)$form['credits'], $form['description']]);
        $sid = (int)$pdo->lastInsertId();

        if ((int)$form['teacher_id'] > 0) {
            $pdo->prepare('INSERT IGNORE INTO teacher_subjects (teacher_id, subject_id, academic_year) VALUES (?, ?, ?)')
                ->execute([(int)$form['teacher_id'], $sid, '2026-27']);
        }
        $pdo->commit();
        set_flash('success', "Subject {$form['code']} created successfully.");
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
    <h6>Add New Subject</h6>
    <a href="<?= e(url('admin/subjects/index.php')) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
  <div class="card-body">
    <form method="POST" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Subject Code *</label>
          <input type="text" name="code" class="form-control text-uppercase" value="<?= e($form['code']) ?>" placeholder="e.g. MCA206" required>
        </div>
        <div class="col-md-8">
          <label class="form-label">Subject Name *</label>
          <input type="text" name="name" class="form-control" value="<?= e($form['name']) ?>" placeholder="e.g. Cloud Computing" required>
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
        <div class="col-md-2">
          <label class="form-label">Credits</label>
          <input type="number" name="credits" class="form-control" min="1" max="10" value="<?= e($form['credits']) ?>">
        </div>
        <div class="col-md-12">
          <label class="form-label">Assign Teacher (optional)</label>
          <select name="teacher_id" class="form-select">
            <option value="">-- Assign Later --</option>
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
        <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Save Subject</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
