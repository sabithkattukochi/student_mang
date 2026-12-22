<?php
/**
 * ============================================================
 * Admin - Teacher Directory
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Teacher Management';
$activeNav = 'teachers';
$breadcrumbs = [['label' => 'Teachers']];

$search = trim($_GET['q'] ?? '');
$dept = trim($_GET['department'] ?? '');

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(t.full_name LIKE ? OR t.employee_id LIKE ? OR t.email LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($dept !== '') {
    $where[] = 't.department = ?';
    $params[] = $dept;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM teachers t {$whereSql}");
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$pg = paginate($totalItems, 10);

$sql = "
    SELECT t.*,
           (SELECT COUNT(*) FROM teacher_subjects ts WHERE ts.teacher_id = t.id) AS subject_count
    FROM teachers t
    {$whereSql}
    ORDER BY t.full_name ASC
    LIMIT ? OFFSET ?
";
$stmt = $pdo->prepare($sql);
$idx = 1;
foreach ($params as $p) $stmt->bindValue($idx++, $p);
$stmt->bindValue($idx++, $pg['perPage'], PDO::PARAM_INT);
$stmt->bindValue($idx, $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$teachers = $stmt->fetchAll();

$departments = $pdo->query('SELECT DISTINCT department FROM teachers ORDER BY department')->fetchAll(PDO::FETCH_COLUMN);

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas mb-3">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label">Search Teacher</label>
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
          <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Name, Employee ID, or email...">
        </div>
      </div>
      <div class="col-md-4">
        <label class="form-label">Department</label>
        <select name="department" class="form-select">
          <option value="">All Departments</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= e($d) ?>" <?= $dept === $d ? 'selected' : '' ?>><?= e($d) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
        <a href="<?= e(url('admin/teachers/index.php')) ?>" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="card-saas">
  <div class="card-header">
    <div>
      <h6 class="mb-0">Faculty Directory <span class="badge badge-soft badge-soft-navy ms-1"><?= $totalItems ?></span></h6>
      <div class="small text-muted">Add faculty, update profiles, and assign subjects</div>
    </div>
    <a href="<?= e(url('admin/teachers/add.php')) ?>" class="btn btn-sm btn-navy">
      <i class="bi bi-person-plus-fill me-1"></i> Add Teacher
    </a>
  </div>

  <div class="table-responsive">
    <table class="table table-saas align-middle">
      <thead>
        <tr>
          <th>Teacher</th>
          <th>Employee ID</th>
          <th>Department &amp; Role</th>
          <th>Subjects</th>
          <th>Joined</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($teachers)): ?>
          <tr><td colspan="7"><div class="empty-state"><i class="bi bi-person-workspace"></i><p class="mb-0 small">No teachers found.</p></div></td></tr>
        <?php else: ?>
          <?php foreach ($teachers as $t): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="avatar-circle avatar-sm" style="background:linear-gradient(135deg,#1e3a8a,#0284c7);"><?= e(user_initials($t['full_name'])) ?></span>
                  <div>
                    <a href="<?= e(url('admin/teachers/view.php?id=' . $t['id'])) ?>" class="fw-semibold text-dark"><?= e($t['full_name']) ?></a>
                    <div class="small text-muted"><?= e($t['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><code class="fw-semibold"><?= e($t['employee_id']) ?></code></td>
              <td>
                <div class="fw-medium text-dark small"><?= e($t['department']) ?></div>
                <div class="text-muted" style="font-size:0.75rem;"><?= e($t['designation']) ?></div>
              </td>
              <td>
                <a href="<?= e(url('admin/teachers/assign.php?id=' . $t['id'])) ?>" class="badge badge-soft badge-soft-primary text-decoration-none">
                  <?= (int)$t['subject_count'] ?> assigned
                </a>
              </td>
              <td class="small text-muted"><?= e(format_date($t['joining_date'])) ?></td>
              <td>
                <span class="badge badge-soft <?= $t['status'] === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' ?>">
                  <?= e(ucfirst($t['status'])) ?>
                </span>
              </td>
              <td class="text-end text-nowrap">
                <a href="<?= e(url('admin/teachers/assign.php?id=' . $t['id'])) ?>" class="btn-action" title="Assign Subjects"><i class="bi bi-link-45deg"></i></a>
                <a href="<?= e(url('admin/teachers/view.php?id=' . $t['id'])) ?>" class="btn-action view" title="View Profile"><i class="bi bi-eye"></i></a>
                <a href="<?= e(url('admin/teachers/edit.php?id=' . $t['id'])) ?>" class="btn-action edit" title="Edit"><i class="bi bi-pencil"></i></a>
                <button
                  type="button"
                  class="btn-action delete"
                  title="Delete"
                  data-delete-url="<?= e(url('admin/teachers/delete.php')) ?>"
                  data-delete-id="<?= (int)$t['id'] ?>"
                  data-delete-title="Delete Teacher"
                  data-delete-message="Permanently delete <?= e($t['full_name']) ?> (<?= e($t['employee_id']) ?>)?"
                ><i class="bi bi-trash3"></i></button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalItems > 0): ?>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2 px-3">
      <span class="small text-muted">Showing <strong><?= $pg['from'] ?>–<?= $pg['to'] ?></strong> of <strong><?= $pg['total'] ?></strong></span>
      <?= render_pagination($pg) ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
