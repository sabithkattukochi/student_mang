<?php
/**
 * ============================================================
 * Admin - Add Teacher
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Add Teacher';
$activeNav = 'teachers';
$breadcrumbs = [
    ['label' => 'Teachers', 'url' => 'admin/teachers/index.php'],
    ['label' => 'Add Teacher'],
];

$nextEmpId = generate_teacher_id($pdo);
$errors = [];
$form = [
    'full_name'     => '',
    'email'         => '',
    'phone'         => '',
    'gender'        => 'Male',
    'qualification' => '',
    'department'    => 'Computer Science',
    'designation'   => 'Assistant Professor',
    'joining_date'  => date('Y-m-d'),
    'address'       => '',
    'status'        => 'active',
];

if (is_post()) {
    require_csrf('admin/teachers/add.php');
    foreach ($form as $k => $v) $form[$k] = trim($_POST[$k] ?? (string)$v);
    $password = (string)($_POST['password'] ?? '');

    if ($form['full_name'] === '') $errors[] = 'Full name is required.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ($form['phone'] === '') $errors[] = 'Phone number is required.';
    if ($form['qualification'] === '') $errors[] = 'Qualification is required.';
    if ($form['department'] === '') $errors[] = 'Department is required.';
    if ($form['joining_date'] === '') $errors[] = 'Joining date is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters long.';

    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $dup->execute([$form['email']]);
        if ($dup->fetch()) $errors[] = 'An account with this email already exists.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $empId = generate_teacher_id($pdo);
            $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'teacher', ?)")
                ->execute([$form['full_name'], $form['email'], password_hash($password, PASSWORD_DEFAULT), $form['status']]);
            $uid = (int)$pdo->lastInsertId();

            $pdo->prepare("
                INSERT INTO teachers
                  (user_id, employee_id, full_name, email, phone, gender, qualification, department, designation, joining_date, address, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $uid, $empId, $form['full_name'], $form['email'], $form['phone'], $form['gender'],
                $form['qualification'], $form['department'], $form['designation'], $form['joining_date'],
                $form['address'], $form['status'],
            ]);
            $tid = (int)$pdo->lastInsertId();
            $pdo->commit();

            set_flash('success', "Teacher {$form['full_name']} added ({$empId}). Now assign subjects.");
            redirect('admin/teachers/assign.php?id=' . $tid);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Failed to add teacher: ' . (APP_DEBUG ? $e->getMessage() : 'Database error.');
        }
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger border-0 mb-3"><ul class="mb-0 small"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul></div>
<?php endif; ?>

<div class="card-saas">
  <div class="card-header">
    <h6>Add Faculty Member <span class="badge badge-soft badge-soft-navy ms-2">Auto ID: <?= e($nextEmpId) ?></span></h6>
    <a href="<?= e(url('admin/teachers/index.php')) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
  <div class="card-body">
    <form method="POST" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Full Name *</label>
          <input type="text" name="full_name" class="form-control" value="<?= e($form['full_name']) ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-select">
            <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
              <option value="<?= $g ?>" <?= $form['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Joining Date *</label>
          <input type="date" name="joining_date" class="form-control" value="<?= e($form['joining_date']) ?>" required>
        </div>

        <div class="col-md-6">
          <label class="form-label">Email Address *</label>
          <input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Phone Number *</label>
          <input type="text" name="phone" class="form-control" value="<?= e($form['phone']) ?>" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Department *</label>
          <input type="text" name="department" class="form-control" value="<?= e($form['department']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Designation *</label>
          <input type="text" name="designation" class="form-control" value="<?= e($form['designation']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Qualification *</label>
          <input type="text" name="qualification" class="form-control" value="<?= e($form['qualification']) ?>" placeholder="e.g. M.Tech, Ph.D." required>
        </div>

        <div class="col-md-8">
          <label class="form-label">Address</label>
          <input type="text" name="address" class="form-control" value="<?= e($form['address']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Initial Password *</label>
          <input type="password" name="password" class="form-control" value="Teacher@123" minlength="8" required>
        </div>
      </div>

      <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= e(url('admin/teachers/index.php')) ?>" class="btn btn-light border px-4">Cancel</a>
        <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Save Teacher</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
