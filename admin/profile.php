<?php
/**
 * ============================================================
 * Admin Profile & Password Settings
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Account Settings';
$activeNav = 'profile';
$breadcrumbs = [['label' => 'Account Settings']];

if (is_post()) {
    require_csrf('admin/profile.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Please provide a valid name and email address.');
        } else {
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
            $dup->execute([$email, $user['id']]);
            if ($dup->fetch()) {
                set_flash('danger', 'That email address is already in use by another account.');
            } else {
                $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?')->execute([$name, $email, $user['id']]);
                $_SESSION['user_name'] = $name;
                set_flash('success', 'Profile details updated successfully.');
            }
        }
    } elseif ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $hash = (string)$stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            set_flash('danger', 'Current password is incorrect.');
        } elseif (strlen($newPass) < 8) {
            set_flash('danger', 'New password must be at least 8 characters long.');
        } elseif ($newPass !== $confirm) {
            set_flash('danger', 'New password and confirmation do not match.');
        } else {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), $user['id']]);
            set_flash('success', 'Password changed successfully.');
        }
    }
    redirect('admin/profile.php');
}

require __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-saas text-center p-4">
      <div class="avatar-circle avatar-lg mx-auto mb-3"><?= e(user_initials($user['name'])) ?></div>
      <h5 class="fw-bold mb-1"><?= e($user['name']) ?></h5>
      <p class="text-muted small mb-2"><?= e($user['email']) ?></p>
      <span class="badge badge-soft badge-soft-navy">System Administrator</span>
      <hr class="my-3">
      <div class="text-start small text-muted">
        <div class="d-flex justify-content-between mb-2">
          <span>Account Status</span>
          <span class="badge badge-soft badge-soft-success">Active</span>
        </div>
        <div class="d-flex justify-content-between mb-2">
          <span>Last Login</span>
          <span class="text-dark fw-medium"><?= e(format_datetime($user['last_login'])) ?></span>
        </div>
        <div class="d-flex justify-content-between">
          <span>Member Since</span>
          <span class="text-dark fw-medium"><?= e(format_date($user['created_at'])) ?></span>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-saas mb-4">
      <div class="card-header"><h6>Profile Information</h6></div>
      <div class="card-body">
        <form method="POST" class="needs-validation" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="profile">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Full Name</label>
              <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address</label>
              <input type="email" name="email" class="form-control" value="<?= e($user['email']) ?>" required>
            </div>
          </div>
          <div class="mt-3 text-end">
            <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Save Changes</button>
          </div>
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
            <div class="col-md-12">
              <label class="form-label">Current Password</label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">New Password</label>
              <input type="password" name="new_password" class="form-control" minlength="8" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Confirm New Password</label>
              <input type="password" name="confirm_password" class="form-control" minlength="8" required>
            </div>
          </div>
          <div class="mt-3 text-end">
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-shield-lock me-1"></i> Update Password</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
