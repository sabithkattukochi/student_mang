<?php
/**
 * ============================================================
 * Admin Notifications Broadcast & Management
 * ============================================================
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$pageTitle = 'Notifications';
$activeNav = 'notifications';
$breadcrumbs = [['label' => 'Notifications']];

if (is_post()) {
    require_csrf('admin/notifications/index.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $type = $_POST['type'] ?? 'info';
        $targetRole = $_POST['target_role'] ?? 'all';
        $allowedTypes = ['info', 'success', 'warning', 'danger'];
        $allowedRoles = ['all', 'admin', 'teacher', 'student'];

        if ($title === '' || $message === '') {
            set_flash('danger', 'Title and message are required.');
        } elseif (!in_array($type, $allowedTypes, true) || !in_array($targetRole, $allowedRoles, true)) {
            set_flash('danger', 'Invalid notification type or target audience.');
        } else {
            create_notification($pdo, $title, $message, $type, null, $targetRole);
            set_flash('success', 'Notification broadcast successfully.');
        }
    } elseif ($action === 'delete' && !empty($_POST['id'])) {
        $pdo->prepare('DELETE FROM notifications WHERE id = ?')->execute([(int)$_POST['id']]);
        set_flash('success', 'Notification deleted.');
    }
    redirect('admin/notifications/index.php');
}

$total = (int)$pdo->query('SELECT COUNT(*) FROM notifications')->fetchColumn();
$pg = paginate($total, 12);

$stmt = $pdo->prepare("
    SELECT n.*, u.name AS recipient_name
    FROM notifications n
    LEFT JOIN users u ON u.id = n.user_id
    ORDER BY n.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $pg['perPage'], PDO::PARAM_INT);
$stmt->bindValue(2, $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-saas">
      <div class="card-header"><h6><i class="bi bi-megaphone me-1 text-primary"></i> Send Announcement</h6></div>
      <div class="card-body">
        <form method="POST" class="needs-validation" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create">
          <div class="mb-3">
            <label class="form-label">Title *</label>
            <input type="text" name="title" class="form-control" placeholder="e.g. Exam Timetable Released" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Audience</label>
            <select name="target_role" class="form-select">
              <option value="all">All Users (Everyone)</option>
              <option value="student">Students Only</option>
              <option value="teacher">Teachers Only</option>
              <option value="admin">Administrators Only</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Priority / Style</label>
            <select name="type" class="form-select">
              <option value="info">Info (Blue)</option>
              <option value="success">Success (Green)</option>
              <option value="warning">Warning (Amber)</option>
              <option value="danger">Urgent (Red)</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Message *</label>
            <textarea name="message" class="form-control" rows="4" placeholder="Write the announcement details..." required></textarea>
          </div>
          <button type="submit" class="btn btn-navy w-100">
            <i class="bi bi-send me-1"></i> Publish Notification
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-saas">
      <div class="card-header">
        <h6>All Notifications</h6>
        <span class="badge badge-soft badge-soft-navy"><?= $total ?> total</span>
      </div>
      <div class="table-responsive">
        <table class="table table-saas">
          <thead>
            <tr>
              <th>Title &amp; Message</th>
              <th>Audience</th>
              <th>Date</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($items)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">No notifications found.</td></tr>
            <?php else: ?>
              <?php foreach ($items as $n): ?>
                <tr>
                  <td>
                    <span class="badge badge-soft badge-soft-<?= e($n['type']) ?> me-1"><?= e(ucfirst($n['type'])) ?></span>
                    <strong class="text-dark"><?= e($n['title']) ?></strong>
                    <div class="small text-muted mt-1"><?= e($n['message']) ?></div>
                  </td>
                  <td>
                    <?php if ($n['recipient_name']): ?>
                      <span class="small fw-medium"><?= e($n['recipient_name']) ?></span>
                    <?php else: ?>
                      <span class="badge badge-soft badge-soft-secondary text-capitalize"><?= e($n['target_role'] ?? 'all') ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="small text-muted text-nowrap"><?= e(format_datetime($n['created_at'])) ?></td>
                  <td class="text-end">
                    <button
                      type="button"
                      class="btn-action delete"
                      title="Delete"
                      data-delete-url="<?= e(url('admin/notifications/index.php')) ?>"
                      data-delete-id="<?= (int)$n['id'] ?>"
                      data-delete-message="Delete this notification permanently?"
                    >
                      <i class="bi bi-trash3"></i>
                    </button>
                    <!-- Ensure action=delete gets sent via fallback inline form -->
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($pg['pages'] > 1): ?>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2 px-3">
          <span class="small text-muted">Showing <?= $pg['from'] ?>–<?= $pg['to'] ?> of <?= $pg['total'] ?></span>
          <?= render_pagination($pg) ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
// Ensure global delete modal passes action=delete on this page
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('globalDeleteForm');
  if (form) {
    const act = document.createElement('input');
    act.type = 'hidden';
    act.name = 'action';
    act.value = 'delete';
    form.appendChild(act);
  }
});
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
