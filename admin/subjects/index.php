<?php
/**
 * ============================================================
 * Admin - Subject Management List
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Subject Management';
$activeNav = 'subjects';
$breadcrumbs = [['label' => 'Subjects']];

$search = trim($_GET['q'] ?? '');
$courseId = (int)($_GET['course_id'] ?? 0);
$semester = (int)($_GET['semester'] ?? 0);

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(s.name LIKE ? OR s.code LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like);
}
if ($courseId > 0) { $where[] = 's.course_id = ?'; $params[] = $courseId; }
if ($semester > 0) { $where[] = 's.semester = ?'; $params[] = $semester; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM subjects s {$whereSql}");
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$pg = paginate($totalItems, 12);

$sql = "
    SELECT s.*, c.code AS course_code, c.name AS course_name,
           GROUP_CONCAT(t.full_name ORDER BY t.full_name SEPARATOR ', ') AS teacher_names
    FROM subjects s
    INNER JOIN courses c ON c.id = s.course_id
    LEFT JOIN teacher_subjects ts ON ts.subject_id = s.id
    LEFT JOIN teachers t ON t.id = ts.teacher_id
    {$whereSql}
    GROUP BY s.id
    ORDER BY c.code, s.semester, s.code
    LIMIT ? OFFSET ?
";
$stmt = $pdo->prepare($sql);
$idx = 1;
foreach ($params as $p) $stmt->bindValue($idx++, $p);
$stmt->bindValue($idx++, $pg['perPage'], PDO::PARAM_INT);
$stmt->bindValue($idx, $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$subjects = $stmt->fetchAll();

$courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY code')->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas mb-3">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label">Search Subject</label>
        <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Subject name or code...">
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label">Course</label>
        <select name="course_id" class="form-select">
          <option value="">All Courses</option>
          <?php foreach ($courses as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label">Semester</label>
        <select name="semester" class="form-select">
          <option value="">All</option>
          <?php for ($i = 1; $i <= 8; $i++): ?>
            <option value="<?= $i ?>" <?= $semester === $i ? 'selected' : '' ?>>Sem <?= $i ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
        <a href="<?= e(url('admin/subjects/index.php')) ?>" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
        <a href="<?= e(url('admin/subjects/add.php')) ?>" class="btn btn-primary text-nowrap"><i class="bi bi-plus-lg"></i> Add</a>
      </div>
    </form>
  </div>
</div>

<div class="card-saas">
  <div class="card-header">
    <h6>All Subjects <span class="badge badge-soft badge-soft-navy ms-1"><?= $totalItems ?></span></h6>
    <a href="<?= e(url('admin/subjects/add.php')) ?>" class="btn btn-sm btn-navy"><i class="bi bi-plus-lg me-1"></i> Add Subject</a>
  </div>
  <div class="table-responsive">
    <table class="table table-saas align-middle">
      <thead>
        <tr>
          <th>Code</th>
          <th>Subject Name</th>
          <th>Course / Semester</th>
          <th class="text-center">Credits</th>
          <th>Assigned Teacher(s)</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($subjects)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No subjects found.</td></tr>
        <?php else: ?>
          <?php foreach ($subjects as $s): ?>
            <tr>
              <td><code class="fw-semibold"><?= e($s['code']) ?></code></td>
              <td>
                <div class="fw-semibold text-dark"><?= e($s['name']) ?></div>
                <?php if ($s['description']): ?>
                  <div class="small text-muted text-truncate" style="max-width:290px;"><?= e($s['description']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge badge-soft badge-soft-navy"><?= e($s['course_code']) ?></span>
                <span class="small text-muted ms-1">Sem <?= (int)$s['semester'] ?></span>
              </td>
              <td class="text-center fw-semibold"><?= (int)$s['credits'] ?></td>
              <td>
                <?php if ($s['teacher_names']): ?>
                  <span class="small text-dark"><?= e($s['teacher_names']) ?></span>
                <?php else: ?>
                  <span class="badge badge-soft badge-soft-warning">Unassigned</span>
                <?php endif; ?>
              </td>
              <td class="text-end text-nowrap">
                <a href="<?= e(url('admin/subjects/edit.php?id=' . $s['id'])) ?>" class="btn-action edit" title="Edit"><i class="bi bi-pencil"></i></a>
                <button
                  type="button"
                  class="btn-action delete"
                  title="Delete"
                  data-delete-url="<?= e(url('admin/subjects/delete.php')) ?>"
                  data-delete-id="<?= (int)$s['id'] ?>"
                  data-delete-title="Delete Subject"
                  data-delete-message="Delete subject <?= e($s['code']) ?> (<?= e($s['name']) ?>)?"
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
      <span class="small text-muted">Showing <?= $pg['from'] ?>–<?= $pg['to'] ?> of <?= $pg['total'] ?></span>
      <?= render_pagination($pg) ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
