<?php
/**
 * ============================================================
 * Forgot Password Interface
 * ============================================================
 * Generates a secure reset token stored in `password_resets`.
 * In a local XAMPP environment (without an SMTP server), a demo
 * reset link is displayed so the entire reset workflow can be
 * tested end-to-end.
 */

require_once __DIR__ . '/../includes/auth.php';

$error = '';
$success = '';
$demoResetUrl = '';
$emailValue = '';

if (is_post()) {
    if (!verify_csrf()) {
        $error = 'Security token expired. Please try again.';
    } else {
        $emailValue = trim($_POST['email'] ?? '');
        if ($emailValue === '' || !filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid registered email address.';
        } else {
            $pdo = get_db();
            $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE email = ? AND status = "active" LIMIT 1');
            $stmt->execute([$emailValue]);
            $found = $stmt->fetch();

            // Always show a generic message for security (no account enumeration)
            $success = 'If that email address matches an active account, a password reset link has been generated.';

            if ($found) {
                $rawToken = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $rawToken);
                $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour

                // Invalidate old tokens for this email
                $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$found['email']]);
                $pdo->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)')
                    ->execute([$found['email'], $tokenHash, $expiresAt]);

                // Show local demo link since XAMPP typically has no SMTP mail relay configured
                $demoResetUrl = url('auth/reset_password.php?token=' . urlencode($rawToken));
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password | <?= e(APP_NAME) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3" style="background:linear-gradient(135deg,#0f1f3d 0%,#1e3a6e 100%);">
  <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5" style="max-width:460px;width:100%;">
    <div class="text-center mb-4">
      <span class="brand-icon mx-auto mb-3" style="width:52px;height:52px;font-size:1.4rem;">
        <i class="bi bi-key-fill"></i>
      </span>
      <h3 class="fw-bold mb-1" style="color:var(--navy-900);">Forgot your password?</h3>
      <p class="text-muted small mb-0">Enter your institutional email to receive a password reset link.</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger py-2 px-3 small border-0"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
      <div class="alert alert-success py-2 px-3 small border-0">
        <i class="bi bi-check-circle-fill me-1"></i> <?= e($success) ?>
      </div>
      <?php if ($demoResetUrl !== '' && APP_DEBUG): ?>
        <div class="alert alert-info py-2 px-3 small border-0">
          <div class="fw-semibold mb-1"><i class="bi bi-info-circle me-1"></i>Local Development Preview</div>
          <p class="mb-2">SMTP email delivery is disabled on local XAMPP. Use the secure link below to test password reset:</p>
          <a href="<?= e($demoResetUrl) ?>" class="btn btn-sm btn-primary w-100">Reset Password Now</a>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <form method="POST" action="" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label for="email" class="form-label">Registered Email Address</label>
        <input type="email" class="form-control" id="email" name="email" value="<?= e($emailValue) ?>" placeholder="name@educore.edu" required>
      </div>
      <button type="submit" class="btn btn-navy w-100 py-2">
        <i class="bi bi-envelope-arrow-up me-1"></i> Send Reset Link
      </button>
    </form>

    <div class="text-center mt-4">
      <a href="<?= e(url('auth/login.php')) ?>" class="small fw-medium text-decoration-none">
        <i class="bi bi-arrow-left me-1"></i> Back to Sign In
      </a>
    </div>
  </div>
</body>
</html>
