<?php
/**
 * ============================================================
 * Admin - Student Directory (Search, Filter, Pagination)
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Student Management';
$activeNav = 'students';
$breadcrumbs = [['label' => 'Students']];

// Filters
$search = trim($_GET['q'] ?? '');
$courseId = (int)($_GET['course_id'] ?? 0);
$semester = (int)($_GET['semester'] ?? 0);
$status = trim($_GET['status'] ?? '');

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(s.full_name LIKE ? OR s.student_id LIKE ? OR s.email LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($courseId > 0) {
    $where[] = 's.course_id = ?';
    $params[] = $courseId;
}
if ($semester > 0) {
    $where[] = 's.semester = ?';
    $params[] = $semester;
}
if (in_array($status, ['active', 'graduated', 'suspended'], true)) {
    $where[] = 's.status = ?';
    $params[] = $status;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM students s {$whereSql}");
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$pg = paginate($totalItems, 10);

$sql = "
    SELECT s.*, c.code AS course_code, c.name AS course_name
    FROM students s
    INNER JOIN courses c ON c.id = s.course_id
    {$whereSql}
    ORDER BY s.created_at DESC
    LIMIT ? OFFSET ?
";
$stmt = $pdo->prepare($sql);
$idx = 1;
foreach ($params as $p) {
    $stmt->bindValue($idx++, $p);
}
$stmt->bindValue($idx++, $pg['perPage'], PDO::PARAM_INT);
$stmt->bindValue($idx, $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$students = $stmt->fetchAll();

$courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY name ASC')->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<!-- Toolbar & Filters -->
<div class="card-saas mb-3">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-4 col-lg-4">
        <label class="form-label">Search Student</label>
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
          <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Name, Student ID, or email...">
        </div>
      </div>
      <div class="col-6 col-md-3 col-lg-2">
        <label class="form-label">Course</label>
        <select name="course_id" class="form-select">
          <option value="">All Courses</option>
          <?php foreach ($courses as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2 col-lg-2">
        <label class="form-label">Semester</label>
        <select name="semester" class="form-select">
          <option value="">All</option>
          <?php for ($i = 1; $i <= 8; $i++): ?>
            <option value="<?= $i ?>" <?= $semester === $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-6 col-md-3 col-lg-2">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="">All Status</option>
          <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="graduated" <?= $status === 'graduated' ? 'selected' : '' ?>>Graduated</option>
          <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
        </select>
      </div>
      <div class="col-6 col-lg-2 d-flex gap-2">
        <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
        <a href="<?= e(url('admin/students/index.php')) ?>" class="btn btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>
  </div>
</div>

<!-- Student Table Card -->
<div class="card-saas">
  <div class="card-header">
    <div>
      <h6 class="mb-0">All Students <span class="badge badge-soft badge-soft-navy ms-1"><?= $totalItems ?></span></h6>
      <div class="small text-muted">Manage student enrollment, profiles, and academic details</div>
    </div>
    <div class="d-flex gap-2">
      <a href="<?= e(url('admin/reports/export_excel.php?type=students&course_id=' . $courseId . '&semester=' . $semester)) ?>" class="btn btn-sm btn-outline-navy">
        <i class="bi bi-file-earmark-excel text-success me-1"></i> Excel
      </a>
      <a href="<?= e(url('admin/reports/export_pdf.php?type=students&course_id=' . $courseId . '&semester=' . $semester)) ?>" class="btn btn-sm btn-outline-navy">
        <i class="bi bi-file-earmark-pdf text-danger me-1"></i> PDF
      </a>
      <a href="<?= e(url('admin/students/add.php')) ?>" class="btn btn-sm btn-navy">
        <i class="bi bi-person-plus-fill me-1"></i> Add Student
      </a>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-saas align-middle">
      <thead>
        <tr>
          <th>Student</th>
          <th>Student ID</th>
          <th>Course &amp; Sem</th>
          <th>Contact</th>
          <th>Admission</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($students)): ?>
          <tr>
            <td colspan="7">
              <div class="empty-state">
                <i class="bi bi-people"></i>
                <div class="fw-semibold text-dark mb-1">No students found</div>
                <p class="small mb-3">Try adjusting your search criteria or enroll a new student.</p>
                <a href="<?= e(url('admin/students/add.php')) ?>" class="btn btn-sm btn-navy">Add New Student</a>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($students as $st): ?>
            <?php
              $stBadge = match ($st['status']) {
                  'active'    => 'badge-soft-success',
                  'graduated' => 'badge-soft-primary',
                  default     => 'badge-soft-danger',
              };
            ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <?php if (!empty($st['photo'])): ?>
                    <img src="<?= e(student_photo_url($st['photo'])) ?>" alt="<?= e($st['full_name']) ?>" class="avatar-circle avatar-sm">
                  <?php else: ?>
                    <span class="avatar-circle avatar-sm"><?= e(user_initials($st['full_name'])) ?></span>
                  <?php endif; ?>
                  <div>
                    <a href="<?= e(url('admin/students/view.php?id=' . $st['id'])) ?>" class="fw-semibold text-dark">
                      <?= e($st['full_name']) ?>
                    </a>
                    <div class="small text-muted"><?= e($st['gender']) ?> &middot; DOB: <?= e(format_date($st['dob'], 'd M Y')) ?></div>
                  </div>
                </div>
              </td>
              <td><code class="fw-semibold text-dark"><?= e($st['student_id']) ?></code></td>
              <td>
                <span class="badge badge-soft badge-soft-navy"><?= e($st['course_code']) ?></span>
                <div class="small text-muted mt-1">Semester <?= (int)$st['semester'] ?></div>
              </td>
              <td>
                <div class="small text-dark"><?= e($st['email']) ?></div>
                <div class="small text-muted"><?= e($st['phone']) ?></div>
              </td>
              <td class="small tabular-nums"><?= e($st['admission_year']) ?></td>
              <td><span class="badge badge-soft <?= $stBadge ?>"><?= e(ucfirst($st['status'])) ?></span></td>
              <td class="text-end text-nowrap">
                <a href="<?= e(url('admin/students/view.php?id=' . $st['id'])) ?>" class="btn-action view" title="View Profile"><i class="bi bi-eye"></i></a>
                <a href="<?= e(url('admin/students/edit.php?id=' . $st['id'])) ?>" class="btn-action edit" title="Edit"><i class="bi bi-pencil"></i></a>
                <button
                  type="button"
                  class="btn-action delete"
                  title="Delete"
                  data-delete-url="<?= e(url('admin/students/delete.php')) ?>"
                  data-delete-id="<?= (int)$st['id'] ?>"
                  data-delete-title="Delete Student"
                  data-delete-message="Permanently delete <?= e($st['full_name']) ?> (<?= e($st['student_id']) ?>)? All attendance and marks records for this student will also be removed."
                >
                  <i class="bi bi-trash3"></i>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalItems > 0): ?>
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
      <span class="small text-muted">Showing <strong><?= $pg['from'] ?>–<?= $pg['to'] ?></strong> of <strong><?= $pg['total'] ?></strong> students</span>
      <?= render_pagination($pg) ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
