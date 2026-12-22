<?php
/**
 * ============================================================
 * Database Connection (PDO Singleton)
 * ============================================================
 * Uses PHP Data Objects (PDO) with prepared statements enabled
 * and native prepares (emulation disabled) for strong SQL injection
 * protection.
 */

require_once __DIR__ . '/config.php';

/**
 * Returns a shared PDO instance connected to MySQL.
 *
 * @return PDO
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        $message = APP_DEBUG
            ? htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
            : 'Unable to connect to the database. Please contact the administrator.';
        die(
            '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>Database Connection Error</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
            . '</head><body class="bg-light d-flex align-items-center justify-content-center min-vh-100">'
            . '<div class="card shadow-sm border-0 p-4" style="max-width:560px;">'
            . '<h4 class="text-danger mb-2">Database Connection Error</h4>'
            . '<p class="text-muted mb-3">Could not connect to MySQL database <code>'
            . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>'
            . '<div class="alert alert-secondary small mb-3">' . $message . '</div>'
            . '<ul class="small text-muted mb-0">'
            . '<li>Make sure <strong>Apache</strong> and <strong>MySQL</strong> are running in XAMPP Control Panel.</li>'
            . '<li>Import <code>database/database.sql</code> via phpMyAdmin.</li>'
            . '<li>Verify credentials in <code>config/config.php</code>.</li>'
            . '</ul></div></body></html>'
        );
    }
}
