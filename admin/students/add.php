<?php
/**
 * ============================================================
 * Admin - Add New Student
 * ============================================================
 * Auto-generates Student ID, validates input & profile photo,
 * creates a linked login account in `users`, and inserts the
 * student record inside a database transaction.
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Add Student';
$activeNav = 'students';
$breadcrumbs = [
    ['label' => 'Students', 'url' => 'admin/students/index.php'],
    ['label' => 'Add Student'],
];

$courses = $pdo->query("SELECT id, code, name, total_semesters FROM courses WHERE status = 'active' ORDER BY name ASC")->fetchAll();
$errors = [];

$form = [
    'full_name'      => '',
    'dob'            => '',
    'gender'         => 'Male',
    'email'          => '',
    'phone'          => '',
    'address'        => '',
    'course_id'      => $courses[0]['id'] ?? '',
    'semester'       => '1',
    'admission_year' => date('Y'),
    'status'         => 'active',
];

$nextIdPreview = generate_student_id($pdo, (int)$form['admission_year']);

if (is_post()) {
    require_csrf('admin/students/add.php');

    foreach ($form as $k => $v) {
        $form[$k] = trim($_POST[$k] ?? (string)$v);
    }
    $password = (string)($_POST['password'] ?? '');

    if ($form['full_name'] === '') $errors[] = 'Full name is required.';
    if ($form['dob'] === '' || !strtotime($form['dob'])) $errors[] = 'Valid date of birth is required.';
    if (!in_array($form['gender'], ['Male', 'Female', 'Other'], true)) $errors[] = 'Please select a valid gender.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email address is required.';
    if ($form['phone'] === '') $errors[] = 'Phone number is required.';
    if ($form['address'] === '') $errors[] = 'Address is required.';
    if ((int)$form['course_id'] <= 0) $errors[] = 'Please select a course.';
    if ((int)$form['semester'] < 1 || (int)$form['semester'] > 12) $errors[] = 'Please select a valid semester.';
    $admYear = (int)$form['admission_year'];
    if ($admYear < 2000 || $admYear > ((int)date('Y') + 1)) $errors[] = 'Please enter a valid admission year.';
    if (strlen($password) < 8) $errors[] = 'Portal password must be at least 8 characters long.';

    // Duplicate email check across both users and students
    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $dup->execute([$form['email']]);
        if ($dup->fetch()) {
            $errors[] = 'An account with this email address already exists.';
        }
    }

    // Handle photo upload
    $photoFilename = null;
    if (empty($errors) && isset($_FILES['photo'])) {
        $upload = handle_student_photo_upload($_FILES['photo']);
        if (!$upload['ok']) {
            $errors[] = $upload['error'];
        } else {
            $photoFilename = $upload['filename'];
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $studentId = generate_student_id($pdo, $admYear);

            $userStmt = $pdo->prepare(
                "INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'student', ?)"
            );
            $userStatus = $form['status'] === 'suspended' ? 'inactive' : 'active';
            $userStmt->execute([
                $form['full_name'],
                $form['email'],
                password_hash($password, PASSWORD_DEFAULT),
                $userStatus,
            ]);
            $newUserId = (int)$pdo->lastInsertId();

            $stuStmt = $pdo->prepare("
                INSERT INTO students
                  (user_id, student_id, full_name, dob, gender, email, phone, address, photo, course_id, semester, admission_year, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stuStmt->execute([
                $newUserId,
                $studentId,
                $form['full_name'],
                $form['dob'],
                $form['gender'],
                $form['email'],
                $form['phone'],
                $form['address'],
                $photoFilename,
                (int)$form['course_id'],
                (int)$form['semester'],
                $admYear,
                in_array($form['status'], ['active', 'graduated', 'suspended'], true) ? $form['status'] : 'active',
            ]);
            $newStuPk = (int)$pdo->lastInsertId();

            create_notification(
                $pdo,
                'New Student Enrolled',
                $form['full_name'] . ' (' . $studentId . ') has been added to the system.',
                'success',
                null,
                'admin',
                'admin/students/view.php?id=' . $newStuPk
            );
            create_notification(
                $pdo,
                'Welcome to ' . APP_NAME,
                'Your student portal account (' . $studentId . ') is now active.',
                'info',
                $newUserId,
                null,
                'student/profile.php'
            );

            $pdo->commit();
            set_flash('success', "Student {$form['full_name']} added successfully with ID {$studentId}.");
            redirect('admin/students/view.php?id=' . $newStuPk);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($photoFilename) delete_student_photo($photoFilename);
            $errors[] = 'Failed to save student record: ' . (APP_DEBUG ? $e->getMessage() : 'Database error.');
        }
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-3">
    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please fix the following errors:</div>
    <ul class="mb-0 small">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
  <?= csrf_field() ?>
  <div class="row g-4">
    <!-- Left Photo & Account Summary -->
    <div class="col-lg-4">
      <div class="card-saas p-4 text-center mb-3">
        <img
          src="<?= e(url('assets/images/default-avatar.svg')) ?>"
          id="photoPreview"
          alt="Preview"
          class="avatar-circle avatar-xl mx-auto mb-3"
        >
        <div class="fw-bold text-dark mb-1">Profile Photo</div>
        <p class="text-muted small mb-3">JPG, PNG, or WEBP. Max 2 MB.</p>
        <input type="file" name="photo" id="photoInput" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" data-preview-target="#photoPreview">
      </div>

      <div class="card-saas p-4">
        <h6 class="fw-bold text-dark mb-2"><i class="bi bi-upc-scan me-1 text-primary"></i> Auto-Generated ID</h6>
        <div class="p-2 px-3 bg-light border rounded-3 mb-3">
          <code class="fs-6 fw-bold text-primary"><?= e($nextIdPreview) ?></code>
          <div class="small text-muted">Generated automatically on save</div>
        </div>

        <label class="form-label">Initial Portal Password *</label>
        <div class="input-group">
          <input type="password" name="password" id="studentPass" class="form-control" minlength="8" value="Student@123" required>
          <button type="button" class="btn btn-outline-secondary" data-toggle-password="#studentPass"><i class="bi bi-eye"></i></button>
        </div>
        <div class="form-text">Default demo password pre-filled; advise student to change it after login.</div>
      </div>
    </div>

    <!-- Right Details Form -->
    <div class="col-lg-8">
      <div class="card-saas">
        <div class="card-header">
          <h6>Student Personal &amp; Academic Details</h6>
          <a href="<?= e(url('admin/students/index.php')) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Full Name *</label>
              <input type="text" name="full_name" class="form-control" value="<?= e($form['full_name']) ?>" placeholder="e.g. Riya Sharma" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Date of Birth *</label>
              <input type="date" name="dob" class="form-control" value="<?= e($form['dob']) ?>" max="<?= date('Y-m-d') ?>" required>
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
              <input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>" placeholder="student@educore.edu" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone Number *</label>
              <input type="text" name="phone" class="form-control" value="<?= e($form['phone']) ?>" placeholder="+91 9876543210" required>
            </div>

            <div class="col-12">
              <label class="form-label">Residential Address *</label>
              <textarea name="address" class="form-control" rows="2" placeholder="Street, City, State, PIN" required><?= e($form['address']) ?></textarea>
            </div>

            <div class="col-12"><hr class="my-1"></div>

            <div class="col-md-5">
              <label class="form-label">Course *</label>
              <select name="course_id" class="form-select" required>
                <option value="">Select Course</option>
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
              <label class="form-label">Admission Year *</label>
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
            <a href="<?= e(url('admin/students/index.php')) ?>" class="btn btn-light border px-4">Cancel</a>
            <button type="submit" class="btn btn-navy px-4">
              <i class="bi bi-check-lg me-1"></i> Save Student
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
