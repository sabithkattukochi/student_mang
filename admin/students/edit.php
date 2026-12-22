<?php
/**
 * ============================================================
 * Admin - Edit Student Details
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM students WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('danger', 'Student record not found.');
    redirect('admin/students/index.php');
}

$pageTitle = 'Edit Student';
$activeNav = 'students';
$breadcrumbs = [
    ['label' => 'Students', 'url' => 'admin/students/index.php'],
    ['label' => $student['student_id'], 'url' => 'admin/students/view.php?id=' . $id],
    ['label' => 'Edit'],
];

$courses = $pdo->query("SELECT id, code, name FROM courses ORDER BY name ASC")->fetchAll();
$errors = [];
$form = $student;

if (is_post()) {
    require_csrf('admin/students/edit.php?id=' . $id);

    $fields = ['full_name', 'dob', 'gender', 'email', 'phone', 'address', 'course_id', 'semester', 'admission_year', 'status'];
    foreach ($fields as $f) {
        $form[$f] = trim($_POST[$f] ?? '');
    }
    $newPassword = (string)($_POST['new_password'] ?? '');

    if ($form['full_name'] === '') $errors[] = 'Full name is required.';
    if ($form['dob'] === '' || !strtotime($form['dob'])) $errors[] = 'Valid date of birth is required.';
    if (!in_array($form['gender'], ['Male', 'Female', 'Other'], true)) $errors[] = 'Invalid gender.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email address is required.';
    if ($form['phone'] === '') $errors[] = 'Phone number is required.';
    if ($form['address'] === '') $errors[] = 'Address is required.';
    if ((int)$form['course_id'] <= 0) $errors[] = 'Please select a course.';
    if ((int)$form['semester'] < 1 || (int)$form['semester'] > 12) $errors[] = 'Invalid semester.';
    if ($newPassword !== '' && strlen($newPassword) < 8) $errors[] = 'New password must be at least 8 characters long.';

    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $dup->execute([$form['email'], (int)$student['user_id']]);
        if ($dup->fetch()) {
            $errors[] = 'Another account already uses this email address.';
        }
    }

    $newPhoto = $student['photo'];
    $uploadedNew = false;
    if (empty($errors) && isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = handle_student_photo_upload($_FILES['photo']);
        if (!$upload['ok']) {
            $errors[] = $upload['error'];
        } else {
            $newPhoto = $upload['filename'];
            $uploadedNew = true;
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $pdo->prepare("
                UPDATE students SET
                  full_name = ?, dob = ?, gender = ?, email = ?, phone = ?, address = ?,
                  photo = ?, course_id = ?, semester = ?, admission_year = ?, status = ?
                WHERE id = ?
            ")->execute([
                $form['full_name'],
                $form['dob'],
                $form['gender'],
                $form['email'],
                $form['phone'],
                $form['address'],
                $newPhoto,
                (int)$form['course_id'],
                (int)$form['semester'],
                (int)$form['admission_year'],
                in_array($form['status'], ['active', 'graduated', 'suspended'], true) ? $form['status'] : 'active',
                $id,
            ]);

            $userStatus = $form['status'] === 'suspended' ? 'inactive' : 'active';
            if ($newPassword !== '') {
                $pdo->prepare('UPDATE users SET name = ?, email = ?, status = ?, password = ? WHERE id = ?')
                    ->execute([$form['full_name'], $form['email'], $userStatus, password_hash($newPassword, PASSWORD_DEFAULT), (int)$student['user_id']]);
            } else {
                $pdo->prepare('UPDATE users SET name = ?, email = ?, status = ? WHERE id = ?')
                    ->execute([$form['full_name'], $form['email'], $userStatus, (int)$student['user_id']]);
            }

            $pdo->commit();

            if ($uploadedNew && !empty($student['photo'])) {
                delete_student_photo($student['photo']);
            }

            set_flash('success', 'Student profile updated successfully.');
            redirect('admin/students/view.php?id=' . $id);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($uploadedNew) delete_student_photo($newPhoto);
            $errors[] = 'Failed to update record: ' . (APP_DEBUG ? $e->getMessage() : 'Database error.');
        }
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-3">
    <ul class="mb-0 small">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card-saas p-4 text-center mb-3">
        <img src="<?= e(student_photo_url($student['photo'])) ?>" id="photoPreview" alt="" class="avatar-circle avatar-xl mx-auto mb-3">
        <div class="fw-bold text-dark"><?= e($student['student_id']) ?></div>
        <p class="small text-muted mb-3">Upload a new photo to replace the current one (max 2 MB).</p>
        <input type="file" name="photo" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" data-preview-target="#photoPreview">
      </div>

      <div class="card-saas p-4">
        <h6 class="fw-bold mb-2">Reset Portal Password</h6>
        <label class="form-label">New Password (optional)</label>
        <input type="password" name="new_password" class="form-control" minlength="8" placeholder="Leave blank to keep current">
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card-saas">
        <div class="card-header">
          <h6>Edit Profile &mdash; <?= e($student['full_name']) ?></h6>
          <a href="<?= e(url('admin/students/view.php?id=' . $id)) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Full Name *</label>
              <input type="text" name="full_name" class="form-control" value="<?= e($form['full_name']) ?>" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Date of Birth *</label>
              <input type="date" name="dob" class="form-control" value="<?= e($form['dob']) ?>" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Gender *</label>
              <select name="gender" class="form-select" required>
                <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                  <option value="<?= $g ?>" <?= $form['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address *</label>
              <input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone Number *</label>
              <input type="text" name="phone" class="form-control" value="<?= e($form['phone']) ?>" required>
            </div>
            <div class="col-12">
              <label class="form-label">Address *</label>
              <textarea name="address" class="form-control" rows="2" required><?= e($form['address']) ?></textarea>
            </div>

            <div class="col-12"><hr class="my-1"></div>

            <div class="col-md-5">
              <label class="form-label">Course *</label>
              <select name="course_id" class="form-select" required>
                <?php foreach ($courses as $c): ?>
                  <option value="<?= (int)$c['id'] ?>" <?= (int)$form['course_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['code'] . ' - ' . $c['name']) ?>
                  </option>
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
              <label class="form-label">Adm. Year *</label>
              <input type="number" name="admission_year" class="form-control" min="2000" max="<?= (int)date('Y') + 1 ?>" value="<?= e($form['admission_year']) ?>" required>
            </div>
            <div class="col-md-2">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="graduated" <?= $form['status'] === 'graduated' ? 'selected' : '' ?>>Graduated</option>
                <option value="suspended" <?= $form['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
              </select>
            </div>
          </div>

          <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
            <a href="<?= e(url('admin/students/view.php?id=' . $id)) ?>" class="btn btn-light border px-4">Cancel</a>
            <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Update Student</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
