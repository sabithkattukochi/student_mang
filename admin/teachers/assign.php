<?php
/**
 * ============================================================
 * Admin - Assign Subjects to Teacher
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$id = (int)($_GET['id'] ?? $_POST['teacher_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM teachers WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    set_flash('danger', 'Teacher not found.');
    redirect('admin/teachers/index.php');
}

$pageTitle = 'Assign Subjects';
$activeNav = 'teachers';
$breadcrumbs = [
    ['label' => 'Teachers', 'url' => 'admin/teachers/index.php'],
    ['label' => $teacher['full_name'], 'url' => 'admin/teachers/view.php?id=' . $id],
    ['label' => 'Assign Subjects'],
];

if (is_post()) {
    require_csrf('admin/teachers/assign.php?id=' . $id);
    $subjectIds = array_map('intval', $_POST['subject_ids'] ?? []);
    $academicYear = trim($_POST['academic_year'] ?? '2026-27');

    try {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM teacher_subjects WHERE teacher_id = ?')->execute([$id]);
        if (!empty($subjectIds)) {
            $ins = $pdo->prepare('INSERT IGNORE INTO teacher_subjects (teacher_id, subject_id, academic_year) VALUES (?, ?, ?)');
            foreach ($subjectIds as $sid) {
                if ($sid > 0) $ins->execute([$id, $sid, $academicYear ?: '2026-27']);
            }
        }
        $pdo->commit();
        set_flash('success', 'Subject assignments updated for ' . $teacher['full_name'] . '.');
        redirect('admin/teachers/view.php?id=' . $id);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', 'Failed to save assignments.');
    }
}

$currentStmt = $pdo->prepare('SELECT subject_id FROM teacher_subjects WHERE teacher_id = ?');
$currentStmt->execute([$id]);
$currentIds = array_map('intval', $currentStmt->fetchAll(PDO::FETCH_COLUMN));

$subjects = $pdo->query("
    SELECT s.*, c.code AS course_code, c.name AS course_name
    FROM subjects s
    INNER JOIN courses c ON c.id = s.course_id
    ORDER BY c.code, s.semester, s.code
")->fetchAll();

// Group by course
$grouped = [];
foreach ($subjects as $s) {
    $grouped[$s['course_code'] . ' — ' . $s['course_name']][] = $s;
}

require __DIR__ . '/../../includes/header.php';
?>

<div class="card-saas">
  <div class="card-header">
    <div>
      <h6 class="mb-0">Assign Subjects to <?= e($teacher['full_name']) ?></h6>
      <div class="small text-muted">Teachers can mark attendance and enter marks only for their assigned subjects.</div>
    </div>
    <a href="<?= e(url('admin/teachers/view.php?id=' . $id)) ?>" class="btn btn-sm btn-outline-navy"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
  <div class="card-body">
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="teacher_id" value="<?= $id ?>">

      <div class="row mb-3">
        <div class="col-md-4">
          <label class="form-label">Academic Year</label>
          <input type="text" name="academic_year" class="form-control" value="2026-27" placeholder="e.g. 2026-27">
        </div>
      </div>

      <?php foreach ($grouped as $courseLabel => $list): ?>
        <div class="border rounded-3 mb-3 overflow-hidden">
          <div class="bg-light px-3 py-2 fw-bold small text-dark border-bottom">
            <i class="bi bi-journal-bookmark text-primary me-1"></i> <?= e($courseLabel) ?>
          </div>
          <div class="p-3 row g-2">
            <?php foreach ($list as $sub): ?>
              <?php $checked = in_array((int)$sub['id'], $currentIds, true); ?>
              <div class="col-md-6 col-xl-4">
                <label class="d-flex align-items-start gap-2 p-2 border rounded-2 h-100 <?= $checked ? 'border-primary bg-primary-subtle' : '' ?>" style="cursor:pointer;">
                  <input type="checkbox" name="subject_ids[]" value="<?= (int)$sub['id'] ?>" class="form-check-input mt-1" <?= $checked ? 'checked' : '' ?>>
                  <span>
                    <span class="fw-semibold small d-block text-dark"><?= e($sub['name']) ?></span>
                    <span class="text-muted" style="font-size:0.74rem;"><?= e($sub['code']) ?> &middot; Sem <?= (int)$sub['semester'] ?> &middot; <?= (int)$sub['credits'] ?> Credits</span>
                  </span>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>

      <div class="d-flex justify-content-end gap-2 mt-3">
        <a href="<?= e(url('admin/teachers/index.php')) ?>" class="btn btn-light border px-4">Cancel</a>
        <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check-lg me-1"></i> Save Assignments</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
