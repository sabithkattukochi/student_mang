<?php
/**
 * ============================================================
 * Role-Aware Sidebar Navigation Component
 * ============================================================
 */
$activeNav = $activeNav ?? 'dashboard';
$role = $user['role'] ?? 'student';
?>
<aside class="app-sidebar no-print" id="appSidebar">
  <!-- Brand Logo -->
  <a href="<?= e(url(role_dashboard_path($role))) ?>" class="sidebar-brand text-decoration-none">
    <span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>
    <span class="brand-text">
      <span class="title d-block"><?= e(APP_NAME) ?></span>
      <span class="subtitle d-block"><?= e(ucfirst($role)) ?> Portal</span>
    </span>
  </a>

  <!-- Navigation Menu -->
  <nav class="sidebar-nav">
    <?php if ($role === 'admin'): ?>
      <div class="nav-section-label">Overview</div>
      <a href="<?= e(url('admin/dashboard.php')) ?>" class="sidebar-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
      </a>

      <div class="nav-section-label">People</div>
      <a href="<?= e(url('admin/students/index.php')) ?>" class="sidebar-link <?= $activeNav === 'students' ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i><span>Students</span>
      </a>
      <a href="<?= e(url('admin/teachers/index.php')) ?>" class="sidebar-link <?= $activeNav === 'teachers' ? 'active' : '' ?>">
        <i class="bi bi-person-workspace"></i><span>Teachers</span>
      </a>

      <div class="nav-section-label">Academics</div>
      <a href="<?= e(url('admin/courses/index.php')) ?>" class="sidebar-link <?= $activeNav === 'courses' ? 'active' : '' ?>">
        <i class="bi bi-journal-bookmark-fill"></i><span>Courses</span>
      </a>
      <a href="<?= e(url('admin/subjects/index.php')) ?>" class="sidebar-link <?= $activeNav === 'subjects' ? 'active' : '' ?>">
        <i class="bi bi-book-half"></i><span>Subjects</span>
      </a>
      <a href="<?= e(url('admin/attendance/index.php')) ?>" class="sidebar-link <?= $activeNav === 'attendance' ? 'active' : '' ?>">
        <i class="bi bi-calendar2-check-fill"></i><span>Attendance</span>
      </a>
      <a href="<?= e(url('admin/examinations/index.php')) ?>" class="sidebar-link <?= $activeNav === 'examinations' ? 'active' : '' ?>">
        <i class="bi bi-award-fill"></i><span>Examinations</span>
      </a>

      <div class="nav-section-label">Analytics & System</div>
      <a href="<?= e(url('admin/reports/index.php')) ?>" class="sidebar-link <?= $activeNav === 'reports' ? 'active' : '' ?>">
        <i class="bi bi-file-earmark-bar-graph-fill"></i><span>Reports & Exports</span>
      </a>
      <a href="<?= e(url('admin/notifications/index.php')) ?>" class="sidebar-link <?= $activeNav === 'notifications' ? 'active' : '' ?>">
        <i class="bi bi-megaphone-fill"></i><span>Notifications</span>
      </a>
      <a href="<?= e(url('admin/profile.php')) ?>" class="sidebar-link <?= $activeNav === 'profile' ? 'active' : '' ?>">
        <i class="bi bi-gear-fill"></i><span>Account Settings</span>
      </a>

    <?php elseif ($role === 'teacher'): ?>
      <div class="nav-section-label">Workspace</div>
      <a href="<?= e(url('teacher/dashboard.php')) ?>" class="sidebar-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
      </a>
      <a href="<?= e(url('teacher/classes.php')) ?>" class="sidebar-link <?= $activeNav === 'classes' ? 'active' : '' ?>">
        <i class="bi bi-collection-fill"></i><span>My Courses & Classes</span>
      </a>

      <div class="nav-section-label">Teaching</div>
      <a href="<?= e(url('teacher/attendance/index.php')) ?>" class="sidebar-link <?= $activeNav === 'attendance' ? 'active' : '' ?>">
        <i class="bi bi-calendar2-check-fill"></i><span>Attendance</span>
      </a>
      <a href="<?= e(url('teacher/attendance/mark.php')) ?>" class="sidebar-link <?= $activeNav === 'mark_attendance' ? 'active' : '' ?>">
        <i class="bi bi-check2-square"></i><span>Mark Attendance</span>
      </a>
      <a href="<?= e(url('teacher/marks/index.php')) ?>" class="sidebar-link <?= $activeNav === 'marks' ? 'active' : '' ?>">
        <i class="bi bi-pencil-square"></i><span>Marks Entry</span>
      </a>
      <a href="<?= e(url('teacher/marks/performance.php')) ?>" class="sidebar-link <?= $activeNav === 'performance' ? 'active' : '' ?>">
        <i class="bi bi-graph-up-arrow"></i><span>Student Performance</span>
      </a>
      <a href="<?= e(url('teacher/attendance/report.php')) ?>" class="sidebar-link <?= $activeNav === 'reports' ? 'active' : '' ?>">
        <i class="bi bi-file-earmark-spreadsheet-fill"></i><span>Class Reports</span>
      </a>

      <div class="nav-section-label">Account</div>
      <a href="<?= e(url('teacher/profile.php')) ?>" class="sidebar-link <?= $activeNav === 'profile' ? 'active' : '' ?>">
        <i class="bi bi-person-badge-fill"></i><span>My Profile</span>
      </a>

    <?php else: ?>
      <div class="nav-section-label">Student Portal</div>
      <a href="<?= e(url('student/dashboard.php')) ?>" class="sidebar-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
      </a>
      <a href="<?= e(url('student/profile.php')) ?>" class="sidebar-link <?= $activeNav === 'profile' ? 'active' : '' ?>">
        <i class="bi bi-person-vcard-fill"></i><span>My Profile</span>
      </a>
      <a href="<?= e(url('student/attendance.php')) ?>" class="sidebar-link <?= $activeNav === 'attendance' ? 'active' : '' ?>">
        <i class="bi bi-calendar2-check-fill"></i><span>My Attendance</span>
      </a>
      <a href="<?= e(url('student/results.php')) ?>" class="sidebar-link <?= $activeNav === 'results' ? 'active' : '' ?>">
        <i class="bi bi-trophy-fill"></i><span>Exam Results</span>
      </a>

      <div class="nav-section-label">Downloads</div>
      <a href="<?= e(url('student/report_pdf.php')) ?>" class="sidebar-link">
        <i class="bi bi-file-earmark-pdf-fill"></i><span>Academic Report (PDF)</span>
      </a>
      <a href="<?= e(url('student/report_excel.php')) ?>" class="sidebar-link">
        <i class="bi bi-file-earmark-excel-fill"></i><span>Academic Report (Excel)</span>
      </a>
    <?php endif; ?>
  </nav>

  <!-- Sidebar Footer -->
  <div class="sidebar-footer">
    <a href="<?= e(url('auth/logout.php')) ?>" class="sidebar-link text-danger-emphasis mb-0" style="color:#fca5a5;">
      <i class="bi bi-box-arrow-left" style="color:#fca5a5;"></i><span>Sign Out</span>
    </a>
  </div>
</aside>
