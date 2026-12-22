<?php
/**
 * ============================================================
 * Reset Password Handler
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';

$rawToken = trim($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$validRecord = null;
$pdo = get_db();

if ($rawToken !== '') {
    $tokenHash = hash('sha256', $rawToken);
    $stmt = $pdo->prepare(
        'SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at >= NOW() LIMIT 1'
    );
    $stmt->execute([$tokenHash]);
    $validRecord = $stmt->fetch();
}

if (!$validRecord) {
    $error = 'This password reset link is invalid or has expired. Please request a new one.';
}

if (is_post() && $validRecord) {
    if (!verify_csrf()) {
        $error = 'Security token expired. Please try again.';
    } else {
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirmation'] ?? '');

        if (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirm) {
            $error = 'Password confirmation does not match.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET password = ? WHERE email = ?')->execute([$hash, $validRecord['email']]);
            $pdo->prepare('UPDATE password_resets SET used = 1 WHERE id = ?')->execute([(int)$validRecord['id']]);
            $pdo->commit();

            set_flash('success', 'Your password has been reset successfully. Please sign in.');
            redirect('auth/login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password | <?= e(APP_NAME) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3" style="background:linear-gradient(135deg,#0f1f3d 0%,#1e3a6e 100%);">
  <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5" style="max-width:460px;width:100%;">
    <div class="text-center mb-4">
      <span class="brand-icon mx-auto mb-3" style="width:52px;height:52px;font-size:1.4rem;">
        <i class="bi bi-shield-check"></i>
      </span>
      <h3 class="fw-bold mb-1" style="color:var(--navy-900);">Set a new password</h3>
      <p class="text-muted small mb-0">Choose a strong password with at least 8 characters.</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger py-2 px-3 small border-0"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($validRecord): ?>
      <form method="POST" action="" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($rawToken) ?>">
        <div class="mb-3">
          <label class="form-label">New Password</label>
          <input type="password" class="form-control" name="password" minlength="8" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Confirm New Password</label>
          <input type="password" class="form-control" name="password_confirmation" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-navy w-100 py-2">Update Password</button>
      </form>
    <?php else: ?>
      <a href="<?= e(url('auth/forgot_password.php')) ?>" class="btn btn-navy w-100">Request New Reset Link</a>
    <?php endif; ?>

    <div class="text-center mt-4">
      <a href="<?= e(url('auth/login.php')) ?>" class="small fw-medium text-decoration-none">
        <i class="bi bi-arrow-left me-1"></i> Back to Sign In
      </a>
    </div>
  </div>
</body>
</html>
