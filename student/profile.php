<?php
/**
 * ============================================================
 * Student - Personal Profile, Course Details & Change Password
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('student');
$pdo = get_db();

$stuPk = (int)$user['student_pk'];
$pageTitle = 'My Profile';
$activeNav = 'profile';
$breadcrumbs = [['label' => 'Profile']];

$stmt = $pdo->prepare("
    SELECT s.*, c.code AS course_code, c.name AS course_name, c.duration_years, c.total_semesters, c.department
    FROM students s INNER JOIN courses c ON c.id = s.course_id
    WHERE s.id = ? LIMIT 1
");
$stmt->execute([$stuPk]);
$student = $stmt->fetch();

if (is_post()) {
    require_csrf('student/profile.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $hStmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $hStmt->execute([(int)$user['id']]);
        if (!password_verify($current, (string)$hStmt->fetchColumn())) {
            set_flash('danger', 'Current password is incorrect.');
        } elseif (strlen($newPass) < 8) {
            set_flash('danger', 'New password must be at least 8 characters long.');
        } elseif ($newPass !== $confirm) {
            set_flash('danger', 'New password and confirmation do not match.');
        } else {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), (int)$user['id']]);
            set_flash('success', 'Your password has been updated successfully.');
        }
    }
    redirect('student/profile.php');
}

require __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-saas text-center p-4">
      <?php if (!empty($student['photo'])): ?>
        <img src="<?= e(student_photo_url($student['photo'])) ?>" alt="" class="avatar-circle avatar-xl mx-auto mb-3">
      <?php else: ?>
        <div class="avatar-circle avatar-xl mx-auto mb-3"><?= e(user_initials($student['full_name'])) ?></div>
      <?php endif; ?>
      <h5 class="fw-bold mb-1"><?= e($student['full_name']) ?></h5>
      <div class="small text-muted mb-2"><?= e($student['email']) ?></div>
      <span class="badge badge-soft badge-soft-navy mb-2"><?= e($student['student_id']) ?></span>
      <span class="badge badge-soft badge-soft-success"><?= e(ucfirst($student['status'])) ?></span>
      <hr>
      <div class="text-start small">
        <div class="d-flex justify-content-between mb-2"><span class="text-muted">Course</span><span class="fw-semibold"><?= e($student['course_code']) ?></span></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted">Semester</span><span class="fw-semibold">Semester <?= (int)$student['semester'] ?> / <?= (int)$student['total_semesters'] ?></span></div>
        <div class="d-flex justify-content-between"><span class="text-muted">Admission Year</span><span class="fw-semibold"><?= e($student['admission_year']) ?></span></div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-saas mb-4">
      <div class="card-header">
        <h6>Personal &amp; Academic Details</h6>
        <span class="small text-muted">Contact admin to correct official records</span>
      </div>
      <div class="card-body">
        <div class="row g-3 small">
          <div class="col-md-6"><span class="text-muted d-block">Full Name</span><strong class="text-dark fs-6"><?= e($student['full_name']) ?></strong></div>
          <div class="col-md-6"><span class="text-muted d-block">Student ID</span><code class="fs-6 fw-bold"><?= e($student['student_id']) ?></code></div>
          <div class="col-md-4"><span class="text-muted d-block">Date of Birth</span><strong class="text-dark"><?= e(format_date($student['dob'])) ?></strong></div>
          <div class="col-md-4"><span class="text-muted d-block">Gender</span><strong class="text-dark"><?= e($student['gender']) ?></strong></div>
          <div class="col-md-4"><span class="text-muted d-block">Phone Number</span><strong class="text-dark"><?= e($student['phone']) ?></strong></div>
          <div class="col-md-8"><span class="text-muted d-block">Program / Course</span><strong class="text-dark"><?= e($student['course_name']) ?> (<?= (int)$student['duration_years'] ?> Years)</strong></div>
          <div class="col-md-4"><span class="text-muted d-block">Department</span><strong class="text-dark"><?= e($student['department']) ?></strong></div>
          <div class="col-12"><span class="text-muted d-block">Residential Address</span><strong class="text-dark"><?= e($student['address']) ?></strong></div>
        </div>
      </div>
    </div>

    <div class="card-saas">
      <div class="card-header"><h6><i class="bi bi-shield-lock me-1 text-primary"></i> Change Password</h6></div>
      <div class="card-body">
        <form method="POST" class="needs-validation" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="password">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Current Password *</label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">New Password *</label>
              <input type="password" name="new_password" class="form-control" minlength="8" placeholder="Minimum 8 characters" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Confirm New Password *</label>
              <input type="password" name="confirm_password" class="form-control" minlength="8" required>
            </div>
          </div>
          <div class="mt-3 text-end">
            <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Update Password</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
