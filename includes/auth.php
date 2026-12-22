<?php
/**
 * ============================================================
 * Authentication & Role-Based Access Control (RBAC)
 * ============================================================
 */

require_once __DIR__ . '/functions.php';

/**
 * Check if a user is currently authenticated.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

/**
 * Fetch the currently authenticated user's profile (cached per request).
 */
function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }
    if (!is_logged_in()) {
        $cached = null;
        return null;
    }

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, name, email, role, status, last_login, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        logout_user();
        $cached = null;
        return null;
    }

    // Enrich with role-specific record IDs
    $user['student_pk'] = null;
    $user['teacher_pk'] = null;
    $user['photo'] = null;
    $user['identifier'] = ucfirst($user['role']);

    if ($user['role'] === 'student') {
        $s = $pdo->prepare('SELECT id, student_id, photo, course_id, semester FROM students WHERE user_id = ? LIMIT 1');
        $s->execute([$user['id']]);
        if ($row = $s->fetch()) {
            $user['student_pk'] = (int)$row['id'];
            $user['identifier'] = $row['student_id'];
            $user['photo'] = $row['photo'];
            $user['course_id'] = (int)$row['course_id'];
            $user['semester'] = (int)$row['semester'];
        }
    } elseif ($user['role'] === 'teacher') {
        $t = $pdo->prepare('SELECT id, employee_id, department, designation FROM teachers WHERE user_id = ? LIMIT 1');
        $t->execute([$user['id']]);
        if ($row = $t->fetch()) {
            $user['teacher_pk'] = (int)$row['id'];
            $user['identifier'] = $row['employee_id'];
            $user['department'] = $row['department'];
            $user['designation'] = $row['designation'];
        }
    }

    $cached = $user;
    return $cached;
}

/**
 * Return the dashboard path for a given role.
 */
function role_dashboard_path(string $role): string
{
    return match ($role) {
        'admin'   => 'admin/dashboard.php',
        'teacher' => 'teacher/dashboard.php',
        'student' => 'student/dashboard.php',
        default   => 'auth/login.php',
    };
}

/**
 * Log in a user by setting session variables safely.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['logged_in_at'] = time();

    $pdo = get_db();
    $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([(int)$user['id']]);
}

/**
 * Destroy the current session securely.
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Require the visitor to be logged in.
 */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please sign in to access that page.');
        redirect('auth/login.php');
    }
    return $user;
}

/**
 * Require the visitor to have one of the specified roles.
 */
function require_role(string|array $roles): array
{
    $user = require_login();
    $allowed = is_array($roles) ? $roles : [$roles];

    if (!in_array($user['role'], $allowed, true)) {
        set_flash('danger', 'Access denied: you do not have permission to view that section.');
        redirect(role_dashboard_path($user['role']));
    }

    return $user;
}
