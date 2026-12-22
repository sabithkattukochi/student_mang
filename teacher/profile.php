<?php
/**
 * ============================================================
 * Teacher - Personal Profile & Change Password
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();

$pageTitle = 'My Profile';
$activeNav = 'profile';
$breadcrumbs = [['label' => 'Profile']];

$stmt = $pdo->prepare('SELECT * FROM teachers WHERE user_id = ? LIMIT 1');
$stmt->execute([(int)$user['id']]);
$teacher = $stmt->fetch();

if (is_post()) {
    require_csrf('teacher/profile.php');
    $action = $_POST['action'] ?? '';
    if ($action === 'contact' && $teacher) {
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $pdo->prepare('UPDATE teachers SET phone = ?, address = ? WHERE id = ?')->execute([$phone, $address, (int)$teacher['id']]);
        set_flash('success', 'Contact information updated.');
    } elseif ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $hStmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $hStmt->execute([(int)$user['id']]);
        if (!password_verify($current, (string)$hStmt->fetchColumn())) {
            set_flash('danger', 'Current password is incorrect.');
        } elseif (strlen($newPass) < 8 || $newPass !== $confirm) {
            set_flash('danger', 'New password must be at least 8 characters and match confirmation.');
        } else {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($newPass, PASSWORD_DEFAULT), (int)$user['id']]);
            set_flash('success', 'Password updated successfully.');
        }
    }
    redirect('teacher/profile.php');
}

require __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-saas text-center p-4">
      <div class="avatar-circle avatar-lg mx-auto mb-3" style="background:linear-gradient(135deg,#1e3a8a,#0284c7);"><?= e(user_initials($user['name'])) ?></div>
      <h5 class="fw-bold mb-1"><?= e($teacher['full_name'] ?? $user['name']) ?></h5>
      <div class="small text-muted mb-2"><?= e($teacher['designation'] ?? 'Faculty') ?> &middot; <?= e($teacher['department'] ?? '') ?></div>
      <span class="badge badge-soft badge-soft-navy"><?= e($teacher['employee_id'] ?? '') ?></span>
      <hr>
      <div class="text-start small">
        <div class="d-flex justify-content-between mb-2"><span class="text-muted">Email</span><span class="fw-medium"><?= e($user['email']) ?></span></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted">Qualification</span><span class="fw-medium"><?= e($teacher['qualification'] ?? '—') ?></span></div>
        <div class="d-flex justify-content-between"><span class="text-muted">Joined</span><span class="fw-medium"><?= e(format_date($teacher['joining_date'] ?? null)) ?></span></div>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-saas mb-4">
      <div class="card-header"><h6>Update Contact Info</h6></div>
      <div class="card-body">
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="contact">
          <div class="row g-3">
            <div class="col-md-5"><label class="form-label">Phone Number</label><input type="text" name="phone" class="form-control" value="<?= e($teacher['phone'] ?? '') ?>"></div>
            <div class="col-md-7"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?= e($teacher['address'] ?? '') ?>"></div>
          </div>
          <div class="mt-3 text-end"><button type="submit" class="btn btn-navy px-4">Save Details</button></div>
        </form>
      </div>
    </div>
    <div class="card-saas">
      <div class="card-header"><h6>Change Password</h6></div>
      <div class="card-body">
        <form method="POST" class="needs-validation" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="password">
          <div class="row g-3">
            <div class="col-12"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" minlength="8" required></div>
            <div class="col-md-6"><label class="form-label">Confirm Password</label><input type="password" name="confirm_password" class="form-control" minlength="8" required></div>
          </div>
          <div class="mt-3 text-end"><button type="submit" class="btn btn-primary px-4">Update Password</button></div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
