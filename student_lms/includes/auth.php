<?php
declare(strict_types=1);

/**
 * Authentication, Session Management, CSRF Protection, and RBAC Helpers
 */

require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Generate or return the current session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Return hidden HTML input containing the CSRF token.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate submitted CSRF token on POST requests.
 */
function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $stored = (string) ($_SESSION['csrf_token'] ?? '');
    if ($submitted === '' || $stored === '' || !hash_equals($stored, $submitted)) {
        http_response_code(403);
        set_flash('danger', 'Security verification failed (invalid CSRF token). Please try again.');
        $ref = $_SERVER['HTTP_REFERER'] ?? base_url('index.php');
        header('Location: ' . $ref);
        exit;
    }
}

/**
 * Check if a user is logged in.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * Fetch currently logged-in user row from database (cached per request).
 */
function current_user(): ?array
{
    static $cachedUser = null;
    static $checked = false;

    if ($checked) {
        return $cachedUser;
    }
    $checked = true;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, full_name, email, role, phone, bio, profile_image, status, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        logout_user();
        return null;
    }

    $cachedUser = $user;
    return $cachedUser;
}

/**
 * Log a user in and regenerate session ID to prevent session fixation.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = (string) $user['role'];
    $_SESSION['user_name'] = (string) $user['full_name'];
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

/**
 * Log out and destroy session cleanly.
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
 * Require authentication; redirect to login page otherwise.
 */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        set_flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
    return $user;
}

/**
 * Require one of the allowed user roles (RBAC).
 *
 * @param string|array $roles
 */
function require_role(string|array $roles): array
{
    $user = require_login();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array($user['role'], $allowed, true)) {
        set_flash('danger', 'Access denied: You do not have permission to view that page.');
        redirect(dashboard_path_for_role($user['role']));
    }
    return $user;
}

/**
 * Return default dashboard path for a role.
 */
function dashboard_path_for_role(string $role): string
{
    return match ($role) {
        'admin'   => 'admin/dashboard.php',
        'teacher' => 'teacher/dashboard.php',
        default   => 'student/dashboard.php',
    };
}
