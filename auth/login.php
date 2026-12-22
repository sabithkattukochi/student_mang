<?php
/**
 * ============================================================
 * Login Page (Administrator, Teacher, Student)
 * ============================================================
 */

require_once __DIR__ . '/../includes/auth.php';

// Redirect already signed-in users
if ($existing = current_user()) {
    redirect(role_dashboard_path($existing['role']));
}

$error = '';
$emailValue = '';

if (is_post()) {
    if (!verify_csrf()) {
        $error = 'Security token expired. Please refresh the page and try again.';
    } else {
        $emailValue = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($emailValue === '' || $password === '') {
            $error = 'Please enter both your email address and password.';
        } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $pdo = get_db();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$emailValue]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password'])) {
                $error = 'Invalid email address or password. Please try again.';
            } elseif ($user['status'] !== 'active') {
                $error = 'Your account has been deactivated. Please contact the administrator.';
            } else {
                login_user($user);
                set_flash('success', 'Welcome back, ' . $user['name'] . '!');
                redirect(role_dashboard_path($user['role']));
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
  <title>Sign In | <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="auth-wrapper">
  <!-- Left Hero Panel -->
  <section class="auth-hero">
    <div>
      <div class="d-flex align-items-center gap-3 mb-5">
        <span class="brand-icon" style="width:46px;height:46px;font-size:1.35rem;">
          <i class="bi bi-mortarboard-fill"></i>
        </span>
        <div>
          <div class="fs-5 fw-bold text-white lh-sm"><?= e(APP_NAME) ?></div>
          <div class="small" style="color:#93c5fd;"><?= e(INSTITUTION_NAME) ?></div>
        </div>
      </div>

      <h1 class="display-6 fw-bold mb-3" style="max-width:480px;line-height:1.18;">
        Unified Academic &amp; Campus Management Platform
      </h1>
      <p class="mb-4" style="color:#cbd5e1;max-width:470px;font-size:0.98rem;line-height:1.6;">
        Streamline student records, faculty assignments, daily attendance, examination grading, and analytical reports from one secure dashboard.
      </p>

      <div class="row g-3 mt-3" style="max-width:490px;">
        <div class="col-6">
          <div class="p-3 rounded-3" style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.12);">
            <i class="bi bi-shield-lock-fill text-info fs-5 mb-2 d-block"></i>
            <div class="fw-semibold small text-white">Role-Based Access</div>
            <div style="font-size:0.75rem;color:#cbd5e1;">Dedicated Admin, Teacher &amp; Student portals</div>
          </div>
        </div>
        <div class="col-6">
          <div class="p-3 rounded-3" style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.12);">
            <i class="bi bi-graph-up-arrow text-info fs-5 mb-2 d-block"></i>
            <div class="fw-semibold small text-white">Live Analytics</div>
            <div style="font-size:0.75rem;color:#cbd5e1;">Real-time attendance, grades &amp; PDF/Excel exports</div>
          </div>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center small pt-4" style="color:#94a3b8;border-top:1px solid rgba(255,255,255,0.1);">
      <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?></span>
      <span>PHP 8 &middot; MySQL &middot; Bootstrap 5</span>
    </div>
  </section>

  <!-- Right Login Form Panel -->
  <section class="auth-panel">
    <div class="auth-card">
      <div class="d-flex d-lg-none align-items-center gap-2 mb-4">
        <span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>
        <span class="fw-bold fs-5 text-dark"><?= e(APP_NAME) ?></span>
      </div>

      <h2 class="fw-bold mb-1" style="color:var(--navy-900);">Sign in to your account</h2>
      <p class="text-muted mb-4">Enter your institutional email and password to continue.</p>

      <?php foreach (get_flashes() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> py-2 px-3 small border-0 mb-3">
          <?= e($flash['message']) ?>
        </div>
      <?php endforeach; ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 px-3 small border-0 d-flex align-items-center gap-2 mb-3">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="" class="needs-validation" novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
          <label for="loginEmail" class="form-label">Email Address</label>
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
            <input
              type="email"
              class="form-control border-start-0"
              id="loginEmail"
              name="email"
              value="<?= e($emailValue) ?>"
              placeholder="name@educore.edu"
              required
              autofocus
            >
          </div>
          <div class="invalid-feedback">Please enter a valid email address.</div>
        </div>

        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center">
            <label for="loginPassword" class="form-label mb-1">Password</label>
            <a href="<?= e(url('auth/forgot_password.php')) ?>" class="small fw-medium mb-1">Forgot password?</a>
          </div>
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
            <input
              type="password"
              class="form-control border-start-0 border-end-0"
              id="loginPassword"
              name="password"
              placeholder="Enter your password"
              required
            >
            <button class="btn btn-outline-secondary border border-start-0 bg-light" type="button" data-toggle-password="#loginPassword" aria-label="Show password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-navy w-100 py-2 mt-2">
          <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </button>
      </form>

      <!-- Demo Quick-Fill Accounts -->
      <div class="mt-4 pt-4 border-top">
        <div class="small fw-semibold text-muted text-uppercase mb-2" style="letter-spacing:0.05em;font-size:0.7rem;">
          Quick Demo Accounts (click to fill)
        </div>
        <div class="d-grid gap-2">
          <div class="demo-chip d-flex justify-content-between align-items-center" data-demo-email="admin@educore.edu" data-demo-pass="Admin@123">
            <div>
              <span class="badge badge-soft badge-soft-navy me-1">Admin</span>
              <span class="text-dark fw-medium">admin@educore.edu</span>
            </div>
            <code class="small text-muted">Admin@123</code>
          </div>
          <div class="demo-chip d-flex justify-content-between align-items-center" data-demo-email="ananya.sharma@educore.edu" data-demo-pass="Teacher@123">
            <div>
              <span class="badge badge-soft badge-soft-primary me-1">Teacher</span>
              <span class="text-dark fw-medium">ananya.sharma@educore.edu</span>
            </div>
            <code class="small text-muted">Teacher@123</code>
          </div>
          <div class="demo-chip d-flex justify-content-between align-items-center" data-demo-email="aarav.patel@educore.edu" data-demo-pass="Student@123">
            <div>
              <span class="badge badge-soft badge-soft-success me-1">Student</span>
              <span class="text-dark fw-medium">aarav.patel@educore.edu</span>
            </div>
            <code class="small text-muted">Student@123</code>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
