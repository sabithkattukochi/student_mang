<?php
/**
 * ============================================================
 * Admin - Course Management List
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Course Management';
$activeNav = 'courses';
$breadcrumbs = [['label' => 'Courses']];

$search = trim($_GET['q'] ?? '');
$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE c.name LIKE ? OR c.code LIKE ? OR c.department LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM courses c {$where}");
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$pg = paginate($totalItems, 12);

$sql = "
    SELECT c.*,
           (SELECT COUNT(*) FROM students s WHERE s.course_id = c.id) AS student_count,
           (SELECT COUNT(*) FROM subjects sub WHERE sub.course_id = c.id) AS subject_count
    FROM courses c
    {$where}
    ORDER BY c.code ASC
    LIMIT ? OFFSET ?
";
$stmt = $pdo->prepare($sql);
$idx = 1;
foreach ($params as $p) $stmt->bindValue($idx++, $p);
$stmt->bindValue($idx++, $pg['perPage'], PDO::PARAM_INT);
$stmt->bindValue($idx, $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$courses = $stmt->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas mb-3">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-8">
        <label class="form-label">Search Courses</label>
        <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search by code, name, or department...">
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-search me-1"></i> Search</button>
        <a href="<?= e(url('admin/courses/index.php')) ?>" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
        <a href="<?= e(url('admin/courses/add.php')) ?>" class="btn btn-primary text-nowrap"><i class="bi bi-plus-lg me-1"></i> Add Course</a>
      </div>
    </form>
  </div>
</div>

<div class="row g-3">
  <?php if (empty($courses)): ?>
    <div class="col-12">
      <div class="card-saas empty-state">
        <i class="bi bi-journal-bookmark"></i>
        <p class="mb-2">No courses found.</p>
        <a href="<?= e(url('admin/courses/add.php')) ?>" class="btn btn-sm btn-navy">Create First Course</a>
      </div>
    </div>
  <?php else: ?>
    <?php foreach ($courses as $c): ?>
      <div class="col-md-6 col-xl-4">
        <div class="card-saas h-100 d-flex flex-column">
          <div class="card-body flex-grow-1">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="badge badge-soft badge-soft-navy fs-6 px-3 py-1"><?= e($c['code']) ?></span>
              <span class="badge badge-soft <?= $c['status'] === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= e(ucfirst($c['status'])) ?></span>
            </div>
            <h6 class="fw-bold text-dark mb-1">
              <a href="<?= e(url('admin/courses/view.php?id=' . $c['id'])) ?>" class="text-dark"><?= e($c['name']) ?></a>
            </h6>
            <div class="small text-muted mb-3"><?= e($c['department']) ?></div>
            <p class="small text-muted mb-3" style="min-height:38px;"><?= e(substr((string)($c['description'] ?: 'No description provided.'), 0, 100)) ?></p>

            <div class="row g-2 text-center border-top pt-3 small">
              <div class="col-4">
                <div class="fw-bold text-dark"><?= (int)$c['duration_years'] ?> Yrs</div>
                <div class="text-muted" style="font-size:0.72rem;"><?= (int)$c['total_semesters'] ?> Sem</div>
              </div>
              <div class="col-4 border-start">
                <div class="fw-bold text-dark"><?= (int)$c['student_count'] ?></div>
                <div class="text-muted" style="font-size:0.72rem;">Students</div>
              </div>
              <div class="col-4 border-start">
                <div class="fw-bold text-dark"><?= (int)$c['subject_count'] ?></div>
                <div class="text-muted" style="font-size:0.72rem;">Subjects</div>
              </div>
            </div>
          </div>
          <div class="card-footer bg-light border-top d-flex justify-content-between align-items-center py-2 px-3">
            <a href="<?= e(url('admin/courses/view.php?id=' . $c['id'])) ?>" class="small fw-semibold">View Details <i class="bi bi-arrow-right"></i></a>
            <div class="d-flex gap-1">
              <a href="<?= e(url('admin/courses/edit.php?id=' . $c['id'])) ?>" class="btn-action edit" title="Edit"><i class="bi bi-pencil"></i></a>
              <button
                type="button"
                class="btn-action delete"
                title="Delete"
                data-delete-url="<?= e(url('admin/courses/delete.php')) ?>"
                data-delete-id="<?= (int)$c['id'] ?>"
                data-delete-title="Delete Course"
                data-delete-message="Delete course <?= e($c['code']) ?> (<?= e($c['name']) ?>)? Courses with enrolled students cannot be deleted."
              ><i class="bi bi-trash3"></i></button>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php if ($pg['pages'] > 1): ?>
  <div class="d-flex justify-content-end mt-3"><?= render_pagination($pg) ?></div>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
