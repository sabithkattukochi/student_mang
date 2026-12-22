<?php
/**
 * ============================================================
 * Shared Utility Functions & Helpers
 * ============================================================
 * Security helpers (escaping, CSRF), flash messages, pagination,
 * file upload validation, academic calculations (grades, GPA,
 * attendance %), auto ID generation, and notification helpers.
 */

require_once __DIR__ . '/../config/database.php';

/* ------------------------------------------------------------
 * 1. URL & Escaping Helpers
 * ------------------------------------------------------------ */

/**
 * Build an application URL relative to BASE_URL.
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return rtrim(BASE_URL, '/') . ($path !== '' ? '/' . $path : '');
}

/**
 * Escape output for HTML context to prevent XSS attacks.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect cleanly and exit script execution.
 */
function redirect(string $path): never
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

/**
 * Return current request method in uppercase.
 */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ------------------------------------------------------------
 * 2. CSRF Protection
 * ------------------------------------------------------------ */

/**
 * Retrieve (or generate) the session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden HTML input holding the CSRF token.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate submitted CSRF token using timing-safe comparison.
 */
function verify_csrf(?string $token = null): bool
{
    $token = $token ?? ($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Abort request if CSRF token is invalid.
 */
function require_csrf(string $fallbackPath = 'index.php'): void
{
    if (!verify_csrf()) {
        set_flash('danger', 'Security check failed (invalid or expired session token). Please try again.');
        redirect($fallbackPath);
    }
}

/* ------------------------------------------------------------
 * 3. Flash Messages
 * ------------------------------------------------------------ */

/**
 * Store a one-time flash notification in the session.
 * Types: success, danger, warning, info
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Fetch and clear all pending flash messages.
 */
function get_flashes(): array
{
    $flashes = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $flashes;
}

/* ------------------------------------------------------------
 * 4. Formatting & Date Helpers
 * ------------------------------------------------------------ */

function format_date(?string $date, string $format = 'd M Y'): string
{
    if (empty($date) || $date === '0000-00-00') {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '—';
}

function format_datetime(?string $datetime, string $format = 'd M Y, h:i A'): string
{
    if (empty($datetime)) {
        return '—';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '—';
}

function time_ago(?string $datetime): string
{
    if (empty($datetime)) {
        return '';
    }
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return format_date($datetime, 'd M');
}

/**
 * Resolve profile photo URL or fallback SVG avatar.
 */
function student_photo_url(?string $filename): string
{
    if (!empty($filename)) {
        $safe = basename($filename);
        if (file_exists(UPLOAD_STUDENTS_DIR . '/' . $safe)) {
            return url('uploads/students/' . $safe);
        }
    }
    return url('assets/images/default-avatar.svg');
}

/**
 * Generate initials from a full name (for avatar badges).
 */
function user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (empty($parts)) return 'U';
    $initials = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) {
        $initials .= strtoupper(substr(end($parts), 0, 1));
    }
    return $initials;
}

/* ------------------------------------------------------------
 * 5. Secure File Upload (Student Profile Photos)
 * ------------------------------------------------------------ */

/**
 * Validates and moves an uploaded student profile image.
 *
 * @return array{ok: bool, filename?: string, error?: string}
 */
function handle_student_photo_upload(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed with error code ' . (int)$file['error'] . '.'];
    }

    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['ok' => false, 'error' => 'Profile photo must be 2 MB or smaller.'];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, and WEBP images are allowed.'];
    }

    if (@getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'Uploaded file is not a valid image.'];
    }

    if (!is_dir(UPLOAD_STUDENTS_DIR)) {
        mkdir(UPLOAD_STUDENTS_DIR, 0755, true);
    }

    $filename = 'stu_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];
    $destination = UPLOAD_STUDENTS_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'error' => 'Could not save the uploaded image. Check folder permissions.'];
    }

    return ['ok' => true, 'filename' => $filename];
}

/**
 * Safely delete an old uploaded student photo file.
 */
function delete_student_photo(?string $filename): void
{
    if (empty($filename)) return;
    $path = UPLOAD_STUDENTS_DIR . '/' . basename($filename);
    if (is_file($path)) {
        @unlink($path);
    }
}

/* ------------------------------------------------------------
 * 6. Auto-Generated IDs
 * ------------------------------------------------------------ */

/**
 * Generate the next unique Student ID, e.g. STU20260001
 */
function generate_student_id(PDO $pdo, ?int $admissionYear = null): string
{
    $year = $admissionYear ?: (int)date('Y');
    $prefix = 'STU' . $year;

    $stmt = $pdo->prepare(
        'SELECT student_id FROM students WHERE student_id LIKE ? ORDER BY student_id DESC LIMIT 1'
    );
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();

    $seq = 1;
    if ($last && preg_match('/(\d{4})$/', $last, $m)) {
        $seq = (int)$m[1] + 1;
    }

    return sprintf('%s%04d', $prefix, $seq);
}

/**
 * Generate the next unique Teacher Employee ID, e.g. TCH0001
 */
function generate_teacher_id(PDO $pdo): string
{
    $stmt = $pdo->query("SELECT employee_id FROM teachers WHERE employee_id LIKE 'TCH%' ORDER BY employee_id DESC LIMIT 1");
    $last = $stmt->fetchColumn();

    $seq = 1;
    if ($last && preg_match('/(\d+)$/', $last, $m)) {
        $seq = (int)$m[1] + 1;
    }

    return sprintf('TCH%04d', $seq);
}

/* ------------------------------------------------------------
 * 7. Academic Calculations (Grades, GPA, Attendance %)
 * ------------------------------------------------------------ */

/**
 * Convert percentage into letter grade, label, badge class, and grade point (10-pt scale).
 */
function calculate_grade(float $percentage): array
{
    if ($percentage >= 90) {
        return ['grade' => 'A+', 'label' => 'Outstanding', 'point' => 10.0, 'badge' => 'success', 'passed' => true];
    }
    if ($percentage >= 80) {
        return ['grade' => 'A',  'label' => 'Excellent',   'point' => 9.0,  'badge' => 'success', 'passed' => true];
    }
    if ($percentage >= 70) {
        return ['grade' => 'B+', 'label' => 'Very Good',   'point' => 8.0,  'badge' => 'primary', 'passed' => true];
    }
    if ($percentage >= 60) {
        return ['grade' => 'B',  'label' => 'Good',        'point' => 7.0,  'badge' => 'primary', 'passed' => true];
    }
    if ($percentage >= 50) {
        return ['grade' => 'C',  'label' => 'Average',     'point' => 6.0,  'badge' => 'warning', 'passed' => true];
    }
    if ($percentage >= 40) {
        return ['grade' => 'D',  'label' => 'Pass',        'point' => 5.0,  'badge' => 'warning', 'passed' => true];
    }
    return ['grade' => 'F', 'label' => 'Fail', 'point' => 0.0, 'badge' => 'danger', 'passed' => false];
}

/**
 * Calculate percentage safely avoiding division by zero.
 */
function calc_percentage(float $part, float $total, int $decimals = 2): float
{
    if ($total <= 0) {
        return 0.0;
    }
    return round(($part / $total) * 100, $decimals);
}

/**
 * Semantic Bootstrap badge class for attendance percentage.
 */
function attendance_badge_class(float $pct): string
{
    if ($pct >= 85) return 'success';
    if ($pct >= 75) return 'primary';
    if ($pct >= 60) return 'warning';
    return 'danger';
}

/* ------------------------------------------------------------
 * 8. Pagination Helper
 * ------------------------------------------------------------ */

/**
 * Calculate pagination parameters.
 */
function paginate(int $totalItems, int $perPage = DEFAULT_PER_PAGE, ?int $currentPage = null): array
{
    $currentPage = $currentPage ?? max(1, (int)($_GET['page'] ?? 1));
    $totalPages = max(1, (int)ceil($totalItems / max(1, $perPage)));
    $currentPage = min($currentPage, $totalPages);
    $offset = ($currentPage - 1) * $perPage;

    return [
        'total'   => $totalItems,
        'perPage' => $perPage,
        'page'    => $currentPage,
        'pages'   => $totalPages,
        'offset'  => $offset,
        'from'    => $totalItems > 0 ? $offset + 1 : 0,
        'to'      => min($offset + $perPage, $totalItems),
    ];
}

/**
 * Render clean Bootstrap 5 pagination links preserving query parameters.
 */
function render_pagination(array $pg, array $extraParams = []): string
{
    if ($pg['pages'] <= 1) {
        return '';
    }

    $params = array_merge($_GET, $extraParams);
    $buildUrl = static function (int $page) use ($params): string {
        $params['page'] = $page;
        return '?' . http_build_query($params);
    };

    $html = '<nav aria-label="Pagination"><ul class="pagination pagination-sm mb-0">';
    $prevDisabled = $pg['page'] <= 1 ? ' disabled' : '';
    $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . e($buildUrl(max(1, $pg['page'] - 1))) . '"><i class="bi bi-chevron-left"></i></a></li>';

    $start = max(1, $pg['page'] - 2);
    $end = min($pg['pages'], $pg['page'] + 2);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($buildUrl(1)) . '">1</a></li>';
        if ($start > 2) $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $pg['page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($buildUrl($i)) . '">' . $i . '</a></li>';
    }

    if ($end < $pg['pages']) {
        if ($end < $pg['pages'] - 1) $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        $html .= '<li class="page-item"><a class="page-link" href="' . e($buildUrl($pg['pages'])) . '">' . $pg['pages'] . '</a></li>';
    }

    $nextDisabled = $pg['page'] >= $pg['pages'] ? ' disabled' : '';
    $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . e($buildUrl(min($pg['pages'], $pg['page'] + 1))) . '"><i class="bi bi-chevron-right"></i></a></li>';
    $html .= '</ul></nav>';

    return $html;
}

/* ------------------------------------------------------------
 * 9. Notification Helpers
 * ------------------------------------------------------------ */

/**
 * Create a notification targeted to a user, a role, or all users.
 */
function create_notification(
    PDO $pdo,
    string $title,
    string $message,
    string $type = 'info',
    ?int $userId = null,
    ?string $targetRole = null,
    ?string $link = null
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, target_role, title, message, type, link) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $targetRole, $title, $message, $type, $link]);
}

/**
 * Fetch unread notification count and latest items for the active user.
 */
function get_user_notifications(PDO $pdo, int $userId, string $role, int $limit = 6): array
{
    $countStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM notifications
         WHERE is_read = 0 AND (user_id = ? OR (user_id IS NULL AND (target_role = ? OR target_role = 'all')))"
    );
    $countStmt->execute([$userId, $role]);
    $unreadCount = (int)$countStmt->fetchColumn();

    $listStmt = $pdo->prepare(
        "SELECT * FROM notifications
         WHERE user_id = ? OR (user_id IS NULL AND (target_role = ? OR target_role = 'all'))
         ORDER BY created_at DESC
         LIMIT ?"
    );
    $listStmt->bindValue(1, $userId, PDO::PARAM_INT);
    $listStmt->bindValue(2, $role, PDO::PARAM_STR);
    $listStmt->bindValue(3, $limit, PDO::PARAM_INT);
    $listStmt->execute();

    return [
        'unread' => $unreadCount,
        'items'  => $listStmt->fetchAll(),
    ];
}

/* ------------------------------------------------------------
 * 10. Teacher Assignment Check Helper
 * ------------------------------------------------------------ */

/**
 * Check whether a teacher is assigned to teach a specific subject.
 */
function teacher_owns_subject(PDO $pdo, int $teacherId, int $subjectId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM teacher_subjects WHERE teacher_id = ? AND subject_id = ? LIMIT 1');
    $stmt->execute([$teacherId, $subjectId]);
    return (bool)$stmt->fetchColumn();
}

/**
 * Check whether an Excel-safe CSV/HTML cell needs neutralization against formula injection.
 */
function safe_excel_text(mixed $value): string
{
    $str = (string)($value ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
        $str = "'" . $str;
    }
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
