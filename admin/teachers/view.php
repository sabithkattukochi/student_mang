<?php
/**
 * ============================================================
 * Admin - Teacher Profile View
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT t.*, u.last_login FROM teachers t INNER JOIN users u ON u.id = t.user_id WHERE t.id = ? LIMIT 1');
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    set_flash('danger', 'Teacher not found.');
    redirect('admin/teachers/index.php');
}

$pageTitle = $teacher['full_name'];
$activeNav = 'teachers';
$breadcrumbs = [
    ['label' => 'Teachers', 'url' => 'admin/teachers/index.php'],
    ['label' => $teacher['employee_id']],
];

$assignedStmt = $pdo->prepare("
    SELECT s.*, c.code AS course_code, c.name AS course_name, ts.academic_year
    FROM teacher_subjects ts
    INNER JOIN subjects s ON s.id = ts.subject_id
    INNER JOIN courses c ON c.id = s.course_id
    WHERE ts.teacher_id = ?
    ORDER BY c.code, s.semester, s.code
");
$assignedStmt->execute([$id]);
$assigned = $assignedStmt->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="navy-banner mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
      <div class="avatar-circle avatar-xl" style="background:linear-gradient(135deg,#2563eb,#0ea5e9);"><?= e(user_initials($teacher['full_name'])) ?></div>
      <div>
        <div class="d-flex align-items-center gap-2">
          <h2 class="fw-bold mb-0"><?= e($teacher['full_name']) ?></h2>
          <span class="badge bg-light text-dark"><?= e($teacher['employee_id']) ?></span>
        </div>
        <div style="color:#dbeafe;"><?= e($teacher['designation']) ?> &middot; <?= e($teacher['department']) ?></div>
        <div class="small mt-1" style="color:#bfdbfe;"><?= e($teacher['qualification']) ?></div>
      </div>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= e(url('admin/teachers/assign.php?id=' . $id)) ?>" class="btn btn-light btn-sm fw-semibold">
        <i class="bi bi-link-45deg me-1"></i> Assign Subjects
      </a>
      <a href="<?= e(url('admin/teachers/edit.php?id=' . $id)) ?>" class="btn btn-outline-light btn-sm">
        <i class="bi bi-pencil me-1"></i> Edit
      </a>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-saas h-100">
      <div class="card-header"><h6>Faculty Details</h6></div>
      <div class="card-body">
        <dl class="row small mb-0">
          <dt class="col-5 text-muted mb-2">Email</dt>
          <dd class="col-7 mb-2 text-break"><?= e($teacher['email']) ?></dd>
          <dt class="col-5 text-muted mb-2">Phone</dt>
          <dd class="col-7 mb-2"><?= e($teacher['phone']) ?></dd>
          <dt class="col-5 text-muted mb-2">Gender</dt>
          <dd class="col-7 mb-2"><?= e($teacher['gender']) ?></dd>
          <dt class="col-5 text-muted mb-2">Joined</dt>
          <dd class="col-7 mb-2"><?= e(format_date($teacher['joining_date'])) ?></dd>
          <dt class="col-5 text-muted mb-2">Last Login</dt>
          <dd class="col-7 mb-2"><?= e(format_datetime($teacher['last_login'])) ?></dd>
          <dt class="col-12 text-muted mt-2 mb-1">Address</dt>
          <dd class="col-12 mb-0"><?= e($teacher['address'] ?: '—') ?></dd>
        </dl>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-saas h-100">
      <div class="card-header">
        <h6>Assigned Subjects <span class="badge badge-soft badge-soft-navy ms-1"><?= count($assigned) ?></span></h6>
        <a href="<?= e(url('admin/teachers/assign.php?id=' . $id)) ?>" class="btn btn-sm btn-outline-navy">Manage Assignments</a>
      </div>
      <div class="table-responsive">
        <table class="table table-saas">
          <thead>
            <tr>
              <th>Code</th>
              <th>Subject</th>
              <th>Course / Sem</th>
              <th class="text-center">Credits</th>
              <th>Year</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($assigned)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">No subjects assigned yet.</td></tr>
            <?php else: ?>
              <?php foreach ($assigned as $a): ?>
                <tr>
                  <td><code><?= e($a['code']) ?></code></td>
                  <td class="fw-semibold"><?= e($a['name']) ?></td>
                  <td><span class="badge badge-soft badge-soft-navy"><?= e($a['course_code']) ?></span> Sem <?= (int)$a['semester'] ?></td>
                  <td class="text-center"><?= (int)$a['credits'] ?></td>
                  <td class="small text-muted"><?= e($a['academic_year']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
