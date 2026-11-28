<?php
declare(strict_types=1);

/**
 * Database Configuration & Application Constants
 * Student LMS - Core PHP + MySQL (PDO)
 */

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Student LMS');
}

// MySQL Connection Settings (Default XAMPP credentials)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'student_lms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Root filesystem path
define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');

// Auto-detect Base URL so the app works from any folder (e.g., /student_lms or /)
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
    $docRootNorm = $docRoot ? rtrim(str_replace('\\', '/', $docRoot), '/') : '';
    $rootNorm = rtrim(ROOT_PATH, '/');

    $detectedBase = '';
    if ($docRootNorm !== '' && stripos($rootNorm, $docRootNorm) === 0) {
        $detectedBase = substr($rootNorm, strlen($docRootNorm));
    }
    define('BASE_URL', rtrim($detectedBase, '/'));
}

/**
 * Get singleton PDO database connection using prepared statements.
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
        $errorMsg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Connection Error</title>';
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>';
        echo '<body class="bg-light d-flex align-items-center justify-content-center min-vh-100"><div class="card shadow-sm border-0 p-4" style="max-width:560px;">';
        echo '<h4 class="text-danger mb-2">Database Connection Failed</h4>';
        echo '<p class="text-muted mb-2">Please ensure MySQL is running in XAMPP and the <code>student_lms</code> database has been imported from <code>database/student_lms.sql</code>.</p>';
        echo '<div class="alert alert-secondary small mb-0"><strong>Details:</strong> ' . $errorMsg . '</div>';
        echo '</div></body></html>';
        exit;
    }
}
