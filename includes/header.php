<?php
/**
 * ============================================================
 * Reusable Layout Header & Top Navigation Bar
 * ============================================================
 * Expected variables before including:
 *   $user       (array)  Current authenticated user
 *   $pageTitle  (string) Page heading & <title>
 *   $activeNav  (string) Key matching sidebar link highlight
 *   $breadcrumbs (array) Optional [['label' => '...', 'url' => '...'], ...]
 */

$pageTitle = $pageTitle ?? 'Dashboard';
$activeNav = $activeNav ?? 'dashboard';
$breadcrumbs = $breadcrumbs ?? [];
$pdo = get_db();
$notifData = get_user_notifications($pdo, (int)$user['id'], $user['role'], 6);
$avatarSrc = $user['role'] === 'student' && !empty($user['photo'])
    ? student_photo_url($user['photo'])
    : '';
$profileUrl = match ($user['role']) {
    'admin'   => url('admin/profile.php'),
    'teacher' => url('teacher/profile.php'),
    default   => url('student/profile.php'),
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap 5.3 CSS & Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

  <!-- Custom Design System -->
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">

  <!-- Chart.js (available to dashboards and reports) -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="app-wrapper">

  <?php require __DIR__ . '/sidebar.php'; ?>

  <!-- Mobile Sidebar Backdrop -->
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <div class="app-main">
    <!-- Top Navigation Bar -->
    <header class="app-topbar no-print">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <button type="button" class="icon-btn d-lg-none" id="sidebarToggle" aria-label="Toggle Menu">
          <i class="bi bi-list fs-5"></i>
        </button>
        <div class="topbar-title text-truncate">
          <h1 class="text-truncate"><?= e($pageTitle) ?></h1>
          <?php if (!empty($breadcrumbs)): ?>
            <nav aria-label="breadcrumb" class="d-none d-sm-block">
              <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url(role_dashboard_path($user['role']))) ?>">Home</a></li>
                <?php foreach ($breadcrumbs as $crumb): ?>
                  <?php if (!empty($crumb['url'])): ?>
                    <li class="breadcrumb-item"><a href="<?= e(url($crumb['url'])) ?>"><?= e($crumb['label']) ?></a></li>
                  <?php else: ?>
                    <li class="breadcrumb-item active" aria-current="page"><?= e($crumb['label']) ?></li>
                  <?php endif; ?>
                <?php endforeach; ?>
              </ol>
            </nav>
          <?php endif; ?>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 gap-md-3">
        <!-- Date Pill -->
        <span class="badge bg-light text-secondary border d-none d-md-inline-flex align-items-center gap-1 px-3 py-2 fw-medium">
          <i class="bi bi-calendar3"></i> <?= e(date('D, d M Y')) ?>
        </span>

        <!-- Notifications Dropdown -->
        <div class="dropdown">
          <button type="button" class="icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
            <i class="bi bi-bell fs-6"></i>
            <?php if ($notifData['unread'] > 0): ?>
              <span class="notif-badge"><?= $notifData['unread'] > 9 ? '9+' : $notifData['unread'] ?></span>
            <?php endif; ?>
          </button>
          <div class="dropdown-menu dropdown-menu-end notif-dropdown">
            <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom bg-light">
              <span class="fw-bold small text-dark">Notifications (<?= $notifData['unread'] ?>)</span>
              <?php if ($notifData['unread'] > 0): ?>
                <form method="POST" action="<?= e(url('notifications/mark_read.php')) ?>" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="all">
                  <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? '') ?>">
                  <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none small fw-semibold">Mark all read</button>
                </form>
              <?php endif; ?>
            </div>
            <div style="max-height:310px; overflow-y:auto;">
              <?php if (empty($notifData['items'])): ?>
                <div class="text-center py-4 text-muted small">
                  <i class="bi bi-bell-slash fs-4 d-block mb-1 text-secondary"></i>
                  No notifications yet
                </div>
              <?php else: ?>
                <?php foreach ($notifData['items'] as $n): ?>
                  <?php
                    $dotColor = match ($n['type']) {
                        'success' => 'text-success',
                        'warning' => 'text-warning',
                        'danger'  => 'text-danger',
                        default   => 'text-primary',
                    };
                    $nLink = !empty($n['link']) ? url($n['link']) : '#';
                  ?>
                  <a href="<?= e($nLink) ?>" class="notif-item <?= !$n['is_read'] ? 'unread' : '' ?>">
                    <div class="d-flex align-items-start gap-2">
                      <i class="bi bi-circle-fill <?= $dotColor ?> mt-1" style="font-size:0.5rem;"></i>
                      <div class="flex-grow-1 min-w-0">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                          <span class="fw-semibold small text-dark text-truncate"><?= e($n['title']) ?></span>
                          <span class="text-muted" style="font-size:0.68rem; white-space:nowrap;"><?= e(time_ago($n['created_at'])) ?></span>
                        </div>
                        <div class="text-muted small mt-1" style="font-size:0.78rem; line-height:1.35;"><?= e($n['message']) ?></div>
                      </div>
                    </div>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
            <?php if ($user['role'] === 'admin'): ?>
              <div class="px-3 py-2 border-top bg-light text-center">
                <a href="<?= e(url('admin/notifications/index.php')) ?>" class="small fw-semibold">Manage all notifications</a>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- User Profile Dropdown -->
        <div class="dropdown">
          <button type="button" class="btn btn-light border d-flex align-items-center gap-2 py-1 ps-1 pe-2 pe-md-3 rounded-pill" data-bs-toggle="dropdown" aria-expanded="false">
            <?php if ($avatarSrc): ?>
              <img src="<?= e($avatarSrc) ?>" alt="<?= e($user['name']) ?>" class="avatar-circle avatar-sm">
            <?php else: ?>
              <span class="avatar-circle avatar-sm"><?= e(user_initials($user['name'])) ?></span>
            <?php endif; ?>
            <span class="d-none d-md-block text-start lh-sm">
              <span class="d-block fw-semibold text-dark small"><?= e($user['name']) ?></span>
              <span class="d-block text-muted text-capitalize" style="font-size:0.7rem;"><?= e($user['role']) ?></span>
            </span>
            <i class="bi bi-chevron-down small text-muted d-none d-md-inline"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" style="min-width:210px;">
            <li class="px-3 py-2 border-bottom">
              <div class="fw-semibold small text-dark"><?= e($user['name']) ?></div>
              <div class="text-muted small text-truncate"><?= e($user['email']) ?></div>
              <span class="badge badge-soft badge-soft-navy mt-1"><?= e($user['identifier']) ?></span>
            </li>
            <li><a class="dropdown-item py-2 small" href="<?= e($profileUrl) ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
            <li><a class="dropdown-item py-2 small" href="<?= e(url(role_dashboard_path($user['role']))) ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
            <li><hr class="dropdown-divider my-1"></li>
            <li>
              <a class="dropdown-item py-2 small text-danger" href="<?= e(url('auth/logout.php')) ?>">
                <i class="bi bi-box-arrow-right me-2"></i>Sign Out
              </a>
            </li>
          </ul>
        </div>
      </div>
    </header>

    <!-- Main Workspace -->
    <main class="app-content">
      <?php foreach (get_flashes() as $flash): ?>
        <?php
          $alertIcon = match ($flash['type']) {
              'success' => 'bi-check-circle-fill',
              'danger'  => 'bi-exclamation-triangle-fill',
              'warning' => 'bi-exclamation-circle-fill',
              default   => 'bi-info-circle-fill',
          };
        ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show alert-auto-dismiss d-flex align-items-center gap-2 shadow-sm border-0 mb-3 no-print" role="alert">
          <i class="bi <?= $alertIcon ?> fs-5"></i>
          <div><?= e($flash['message']) ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endforeach; ?>
