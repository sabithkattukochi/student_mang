<?php
/**
 * ============================================================
 * Admin - Examination Management List
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Examination Management';
$activeNav = 'examinations';
$breadcrumbs = [['label' => 'Examinations']];

$courseId = (int)($_GET['course_id'] ?? 0);
$status = trim($_GET['status'] ?? '');

$where = [];
$params = [];
if ($courseId > 0) { $where[] = 'e.course_id = ?'; $params[] = $courseId; }
if (in_array($status, ['scheduled', 'ongoing', 'completed'], true)) { $where[] = 'e.status = ?'; $params[] = $status; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
    SELECT e.*, c.code AS course_code, c.name AS course_name,
           (SELECT COUNT(*) FROM marks m WHERE m.exam_id = e.id) AS marks_count
    FROM exams e
    INNER JOIN courses c ON c.id = e.course_id
    {$whereSql}
    ORDER BY e.exam_date DESC
");
$stmt->execute($params);
$exams = $stmt->fetchAll();

$courses = $pdo->query('SELECT id, code FROM courses ORDER BY code')->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas mb-3">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label">Course</label>
        <select name="course_id" class="form-select">
          <option value="">All Courses</option>
          <?php foreach ($courses as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="">All Status</option>
          <option value="scheduled" <?= $status === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
          <option value="ongoing" <?= $status === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
          <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
        <a href="<?= e(url('admin/examinations/index.php')) ?>" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
        <a href="<?= e(url('admin/examinations/add.php')) ?>" class="btn btn-primary text-nowrap"><i class="bi bi-plus-lg me-1"></i> New Exam</a>
      </div>
    </form>
  </div>
</div>

<div class="card-saas">
  <div class="card-header">
    <h6>All Examinations <span class="badge badge-soft badge-soft-navy ms-1"><?= count($exams) ?></span></h6>
    <a href="<?= e(url('admin/examinations/add.php')) ?>" class="btn btn-sm btn-navy"><i class="bi bi-plus-lg me-1"></i> Create Examination</a>
  </div>
  <div class="table-responsive">
    <table class="table table-saas align-middle">
      <thead>
        <tr>
          <th>Examination Title</th>
          <th>Course / Sem</th>
          <th>Type</th>
          <th>Date</th>
          <th class="text-center">Max / Pass</th>
          <th class="text-center">Entries</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($exams)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No examinations found.</td></tr>
        <?php else: ?>
          <?php foreach ($exams as $ex): ?>
            <?php $stCls = match($ex['status']) { 'completed'=>'success', 'ongoing'=>'warning', default=>'primary' }; ?>
            <tr>
              <td>
                <a href="<?= e(url('admin/examinations/results.php?id=' . $ex['id'])) ?>" class="fw-semibold text-dark"><?= e($ex['title']) ?></a>
                <?php if ($ex['description']): ?>
                  <div class="small text-muted text-truncate" style="max-width:260px;"><?= e($ex['description']) ?></div>
                <?php endif; ?>
              </td>
              <td><span class="badge badge-soft badge-soft-navy"><?= e($ex['course_code']) ?></span> <span class="small text-muted">Sem <?= (int)$ex['semester'] ?></span></td>
              <td class="small"><?= e($ex['exam_type']) ?></td>
              <td class="small text-nowrap"><?= e(format_date($ex['exam_date'])) ?></td>
              <td class="text-center small tabular-nums"><?= (float)$ex['max_marks'] ?> / <?= (float)$ex['pass_marks'] ?></td>
              <td class="text-center"><span class="badge badge-soft badge-soft-secondary"><?= (int)$ex['marks_count'] ?></span></td>
              <td><span class="badge badge-soft badge-soft-<?= $stCls ?>"><?= e(ucfirst($ex['status'])) ?></span></td>
              <td class="text-end text-nowrap">
                <a href="<?= e(url('admin/examinations/marks.php?id=' . $ex['id'])) ?>" class="btn btn-sm btn-outline-primary py-0 px-2 me-1" title="Enter Marks">
                  <i class="bi bi-pencil-square"></i> Marks
                </a>
                <a href="<?= e(url('admin/examinations/results.php?id=' . $ex['id'])) ?>" class="btn-action view" title="Results"><i class="bi bi-bar-chart"></i></a>
                <a href="<?= e(url('admin/examinations/edit.php?id=' . $ex['id'])) ?>" class="btn-action edit" title="Edit"><i class="bi bi-pencil"></i></a>
                <button
                  type="button"
                  class="btn-action delete"
                  title="Delete"
                  data-delete-url="<?= e(url('admin/examinations/delete.php')) ?>"
                  data-delete-id="<?= (int)$ex['id'] ?>"
                  data-delete-title="Delete Examination"
                  data-delete-message="Delete <?= e($ex['title']) ?> and all associated student marks?"
                ><i class="bi bi-trash3"></i></button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
