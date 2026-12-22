<?php
/**
 * ============================================================
 * Admin - Edit Teacher Details
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM teachers WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    set_flash('danger', 'Teacher record not found.');
    redirect('admin/teachers/index.php');
}

$pageTitle = 'Edit Teacher';
$activeNav = 'teachers';
$breadcrumbs = [
    ['label' => 'Teachers', 'url' => 'admin/teachers/index.php'],
    ['label' => $teacher['employee_id'], 'url' => 'admin/teachers/view.php?id=' . $id],
    ['label' => 'Edit'],
];

$errors = [];
$form = $teacher;

if (is_post()) {
    require_csrf('admin/teachers/edit.php?id=' . $id);
    $fields = ['full_name', 'email', 'phone', 'gender', 'qualification', 'department', 'designation', 'joining_date', 'address', 'status'];
    foreach ($fields as $f) $form[$f] = trim($_POST[$f] ?? '');
    $newPass = (string)($_POST['new_password'] ?? '');

    if ($form['full_name'] === '') $errors[] = 'Full name is required.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ($newPass !== '' && strlen($newPass) < 8) $errors[] = 'New password must be at least 8 characters.';

    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $dup->execute([$form['email'], (int)$teacher['user_id']]);
        if ($dup->fetch()) $errors[] = 'Email is already in use by another account.';
    }

    if (empty($errors)) {
        $statusVal = in_array($form['status'], ['active', 'inactive'], true) ? $form['status'] : 'active';
        try {
            $pdo->beginTransaction();
            $pdo->prepare("
                UPDATE teachers SET
                  full_name=?, email=?, phone=?, gender=?, qualification=?, department=?, designation=?, joining_date=?, address=?, status=?
                WHERE id=?
            ")->execute([
                $form['full_name'], $form['email'], $form['phone'], $form['gender'], $form['qualification'],
                $form['department'], $form['designation'], $form['joining_date'], $form['address'], $statusVal, $id,
            ]);
            if ($newPass !== '') {
                $pdo->prepare('UPDATE users SET name=?, email=?, status=?, password=? WHERE id=?')
                    ->execute([$form['full_name'], $form['email'], $statusVal, password_hash($newPass, PASSWORD_DEFAULT), (int)$teacher['user_id']]);
            } else {
                $pdo->prepare('UPDATE users SET name=?, email=?, status=? WHERE id=?')
                    ->execute([$form['full_name'], $form['email'], $statusVal, (int)$teacher['user_id']]);
            }
            $pdo->commit();
            set_flash('success', 'Teacher record updated successfully.');
            redirect('admin/teachers/view.php?id=' . $id);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Database error: ' . (APP_DEBUG ? $e->getMessage() : 'Could not update teacher.');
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
    <h6>Edit Teacher &mdash; <?= e($teacher['full_name']) ?></h6>
    <a href="<?= e(url('admin/teachers/view.php?id=' . $id)) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
  <div class="card-body">
    <form method="POST" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $id ?>">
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
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $form['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Email *</label>
          <input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Phone *</label>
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
          <input type="text" name="qualification" class="form-control" value="<?= e($form['qualification']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Joining Date *</label>
          <input type="date" name="joining_date" class="form-control" value="<?= e($form['joining_date']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Address</label>
          <input type="text" name="address" class="form-control" value="<?= e($form['address']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Reset Password (optional)</label>
          <input type="password" name="new_password" class="form-control" minlength="8" placeholder="Leave blank to keep current">
        </div>
      </div>
      <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= e(url('admin/teachers/view.php?id=' . $id)) ?>" class="btn btn-light border px-4">Cancel</a>
        <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Update Teacher</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
