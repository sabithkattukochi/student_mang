<?php
/**
 * ============================================================
 * Teacher - Mark / Edit Attendance (Permission-Enforced)
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();

$teacherPk = (int)$user['teacher_pk'];
$pageTitle = 'Mark Attendance';
$activeNav = 'mark_attendance';
$breadcrumbs = [
    ['label' => 'Attendance', 'url' => 'teacher/attendance/index.php'],
    ['label' => 'Mark Attendance'],
];

$subStmt = $pdo->prepare("
    SELECT s.id, s.code, s.name, s.course_id, s.semester, c.code AS course_code
    FROM teacher_subjects ts
    INNER JOIN subjects s ON s.id = ts.subject_id
    INNER JOIN courses c ON c.id = s.course_id
    WHERE ts.teacher_id = ?
    ORDER BY c.code, s.semester, s.code
");
$subStmt->execute([$teacherPk]);
$mySubjects = $subStmt->fetchAll();

$selectedSubjectId = (int)($_GET['subject_id'] ?? $_POST['subject_id'] ?? ($mySubjects[0]['id'] ?? 0));
$selectedDate = trim($_GET['date'] ?? $_POST['attendance_date'] ?? date('Y-m-d'));

// Strictly verify teacher owns selected subject
$selectedSubject = null;
foreach ($mySubjects as $s) {
    if ((int)$s['id'] === $selectedSubjectId) { $selectedSubject = $s; break; }
}

if ($selectedSubjectId > 0 && !$selectedSubject) {
    set_flash('danger', 'Permission denied: you are not assigned to that subject.');
    redirect('teacher/attendance/index.php');
}

if (is_post() && $selectedSubject) {
    require_csrf('teacher/attendance/mark.php?subject_id=' . $selectedSubjectId . '&date=' . $selectedDate);

    // Double-check DB ownership on POST
    if (!teacher_owns_subject($pdo, $teacherPk, (int)$selectedSubject['id'])) {
        set_flash('danger', 'Access denied: subject is not assigned to your account.');
        redirect('teacher/attendance/index.php');
    }

    $statuses = $_POST['status'] ?? [];
    $remarks = $_POST['remarks'] ?? [];
    $allowed = ['Present', 'Absent', 'Late', 'Excused'];

    $stmt = $pdo->prepare("
        INSERT INTO attendance (student_id, subject_id, course_id, semester, attendance_date, status, remarks, marked_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks), marked_by = VALUES(marked_by)
    ");
    $count = 0;
    foreach ($statuses as $stuPk => $st) {
        if (!in_array($st, $allowed, true)) continue;
        $rem = trim($remarks[$stuPk] ?? '') ?: null;
        $stmt->execute([(int)$stuPk, (int)$selectedSubject['id'], (int)$selectedSubject['course_id'], (int)$selectedSubject['semester'], $selectedDate, $st, $rem, (int)$user['id']]);
        $count++;
    }
    set_flash('success', "Attendance saved for {$count} students on " . format_date($selectedDate) . ".");
    redirect('teacher/attendance/mark.php?subject_id=' . $selectedSubjectId . '&date=' . urlencode($selectedDate));
}

$students = [];
$existingMap = [];
if ($selectedSubject) {
    $stStmt = $pdo->prepare("SELECT id, student_id, full_name FROM students WHERE course_id = ? AND semester = ? AND status = 'active' ORDER BY full_name");
    $stStmt->execute([(int)$selectedSubject['course_id'], (int)$selectedSubject['semester']]);
    $students = $stStmt->fetchAll();

    $exStmt = $pdo->prepare('SELECT student_id, status, remarks FROM attendance WHERE subject_id = ? AND attendance_date = ?');
    $exStmt->execute([(int)$selectedSubject['id'], $selectedDate]);
    foreach ($exStmt->fetchAll() as $row) $existingMap[(int)$row['student_id']] = $row;
}

require __DIR__ . '/../../includes/header.php';
?>

<?php if (empty($mySubjects)): ?>
  <div class="card-saas empty-state">
    <i class="bi bi-calendar-x"></i>
    <h6 class="text-dark">No Subjects Assigned</h6>
    <p class="small mb-0">Ask the administrator to assign subjects to your faculty profile before marking attendance.</p>
  </div>
<?php else: ?>
  <div class="card-saas mb-3">
    <div class="card-body">
      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-6">
          <label class="form-label">Assigned Subject</label>
          <select name="subject_id" class="form-select">
            <?php foreach ($mySubjects as $s): ?>
              <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $selectedSubjectId ? 'selected' : '' ?>>
                <?= e("[{$s['course_code']} Sem {$s['semester']}] {$s['code']} — {$s['name']}") ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Date</label>
          <input type="date" name="date" class="form-control" value="<?= e($selectedDate) ?>" max="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="col-md-3">
          <button type="submit" class="btn btn-navy w-100"><i class="bi bi-arrow-repeat me-1"></i> Load Students</button>
        </div>
      </form>
    </div>
  </div>

  <?php if ($selectedSubject): ?>
    <div class="card-saas">
      <div class="card-header">
        <div>
          <h6 class="mb-0"><?= e($selectedSubject['code'] . ' — ' . $selectedSubject['name']) ?></h6>
          <div class="small text-muted">
            <?= e($selectedSubject['course_code']) ?> Sem <?= (int)$selectedSubject['semester'] ?> &middot; <?= e(format_date($selectedDate)) ?>
            <?php if (!empty($existingMap)): ?><span class="badge badge-soft badge-soft-info ms-1">Editing saved record</span><?php endif; ?>
          </div>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-sm btn-outline-success" data-mark-all="Present">All Present</button>
          <button type="button" class="btn btn-sm btn-outline-danger" data-mark-all="Absent">All Absent</button>
        </div>
      </div>

      <?php if (empty($students)): ?>
        <div class="empty-state"><p class="small mb-0">No active students in this class.</p></div>
      <?php else: ?>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="subject_id" value="<?= $selectedSubjectId ?>">
          <input type="hidden" name="attendance_date" value="<?= e($selectedDate) ?>">
          <div class="table-responsive">
            <table class="table table-saas align-middle">
              <thead><tr><th>#</th><th>Student</th><th>Student ID</th><th style="min-width:290px;">Status</th><th>Remarks</th></tr></thead>
              <tbody>
                <?php foreach ($students as $i => $st): ?>
                  <?php $sid = (int)$st['id']; $cur = $existingMap[$sid]['status'] ?? 'Present'; $rem = $existingMap[$sid]['remarks'] ?? ''; ?>
                  <tr>
                    <td class="small text-muted"><?= $i + 1 ?></td>
                    <td class="fw-semibold text-dark"><?= e($st['full_name']) ?></td>
                    <td><code class="small"><?= e($st['student_id']) ?></code></td>
                    <td>
                      <div class="btn-group btn-group-sm att-radio-group" role="group">
                        <?php foreach (['Present'=>'success','Absent'=>'danger','Late'=>'warning','Excused'=>'info'] as $lbl=>$cls): ?>
                          <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="t_<?= $sid ?>_<?= $lbl ?>" value="<?= $lbl ?>" <?= $cur === $lbl ? 'checked' : '' ?>>
                          <label class="btn btn-outline-<?= $cls ?>" for="t_<?= $sid ?>_<?= $lbl ?>"><?= $lbl ?></label>
                        <?php endforeach; ?>
                      </div>
                    </td>
                    <td><input type="text" name="remarks[<?= $sid ?>]" class="form-control form-control-sm" value="<?= e($rem) ?>" placeholder="Optional"></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer bg-white d-flex justify-content-end gap-2 py-3 px-3">
            <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check2-circle me-1"></i> Save Attendance</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
