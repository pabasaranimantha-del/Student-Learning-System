<?php
declare(strict_types=1);

/**
 * Shared Helper Functions: Escaping, Flash Messages, File Uploads,
 * Pagination, Video Embedding, and Notifications.
 */

/**
 * Build an application URL relative to BASE_URL.
 */
function base_url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return BASE_URL === '' ? '/' : BASE_URL . '/';
    }
    return BASE_URL . '/' . $clean;
}

/**
 * Escape HTML output to prevent XSS attacks.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect cleanly and stop execution.
 */
function redirect(string $path): void
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . base_url($path));
    }
    exit;
}

/**
 * Store a one-time flash message in the session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear flash messages.
 */
function get_flashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($messages) ? $messages : [];
}

/**
 * Render Bootstrap 5 alerts for flash messages.
 */
function display_flash(): void
{
    $flashes = get_flashes();
    foreach ($flashes as $flash) {
        $type = $flash['type'] ?? 'info';
        $allowed = ['success', 'danger', 'warning', 'info', 'primary'];
        if (!in_array($type, $allowed, true)) {
            $type = 'info';
        }
        $icon = match ($type) {
            'success' => 'fa-circle-check',
            'danger'  => 'fa-circle-exclamation',
            'warning' => 'fa-triangle-exclamation',
            default   => 'fa-circle-info',
        };
        echo '<div class="alert alert-' . $type . ' alert-dismissible fade show shadow-sm border-0 d-flex align-items-center" role="alert">';
        echo '<i class="fa-solid ' . $icon . ' me-2 fs-5"></i>';
        echo '<div>' . e($flash['message'] ?? '') . '</div>';
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
    }
}

/**
 * Return user avatar URL or fallback SVG.
 */
function avatar_url(?string $filename): string
{
    if ($filename && is_file(UPLOAD_PATH . '/profiles/' . basename($filename))) {
        return base_url('uploads/profiles/' . rawurlencode(basename($filename)));
    }
    return base_url('assets/images/default-avatar.svg');
}

/**
 * Return course cover image URL or fallback SVG.
 */
function course_image_url(?string $filename): string
{
    if ($filename && is_file(UPLOAD_PATH . '/courses/' . basename($filename))) {
        return base_url('uploads/courses/' . rawurlencode(basename($filename)));
    }
    return base_url('assets/images/default-course.svg');
}

/**
 * Secure file upload handler with MIME type, extension, and size validation.
 *
 * @return array{success:bool, filename?:string, error?:string}
 */
function handle_file_upload(
    array $file,
    string $subFolder,
    array $allowedExtensions,
    array $allowedMimeTypes,
    int $maxSizeBytes = 10485760
): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'No file was uploaded.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload failed with error code ' . (int) $file['error'] . '.'];
    }

    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxSizeBytes) {
        $maxMb = round($maxSizeBytes / 1048576, 1);
        return ['success' => false, 'error' => "File size must be greater than 0 and under {$maxMb} MB."];
    }

    $originalName = (string) ($file['name'] ?? '');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions, true)) {
        return ['success' => false, 'error' => 'Invalid file type. Allowed extensions: ' . implode(', ', $allowedExtensions)];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['success' => false, 'error' => 'Invalid upload source.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    if (!in_array($detectedMime, $allowedMimeTypes, true)) {
        return ['success' => false, 'error' => "File content MIME type ({$detectedMime}) is not permitted."];
    }

    $targetDir = UPLOAD_PATH . '/' . trim($subFolder, '/');
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return ['success' => false, 'error' => 'Unable to create upload directory.'];
    }

    $newFilename = bin2hex(random_bytes(12)) . '.' . $ext;
    $destination = $targetDir . '/' . $newFilename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        return ['success' => false, 'error' => 'Failed to save uploaded file.'];
    }

    return ['success' => true, 'filename' => $newFilename];
}

/**
 * Delete an uploaded file safely if it exists.
 */
function delete_uploaded_file(?string $filename, string $subFolder): void
{
    if (!$filename) {
        return;
    }
    $safeName = basename($filename);
    $path = UPLOAD_PATH . '/' . trim($subFolder, '/') . '/' . $safeName;
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Compute pagination metadata.
 */
function paginate(int $totalRows, int $perPage = 10, int $currentPage = 1): array
{
    $perPage = max(1, $perPage);
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;

    return [
        'total_rows'   => $totalRows,
        'per_page'     => $perPage,
        'current_page' => $currentPage,
        'total_pages'  => $totalPages,
        'offset'       => $offset,
    ];
}

/**
 * Render Bootstrap 5 pagination links preserving query parameters.
 */
function render_pagination(array $pagination, string $path, array $queryParams = []): string
{
    if ($pagination['total_pages'] <= 1) {
        return '';
    }

    $current = $pagination['current_page'];
    $total = $pagination['total_pages'];

    $buildUrl = static function (int $page) use ($path, $queryParams): string {
        $params = array_merge($queryParams, ['page' => $page]);
        return base_url($path) . '?' . http_build_query($params);
    };

    $html = '<nav aria-label="Page navigation"><ul class="pagination pagination-sm justify-content-end mb-0">';

    $prevDisabled = $current <= 1 ? ' disabled' : '';
    $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . e($buildUrl(max(1, $current - 1))) . '">&laquo;</a></li>';

    $start = max(1, $current - 2);
    $end = min($total, $current + 2);
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $current ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($buildUrl($i)) . '">' . $i . '</a></li>';
    }

    $nextDisabled = $current >= $total ? ' disabled' : '';
    $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . e($buildUrl(min($total, $current + 1))) . '">&raquo;</a></li>';
    $html .= '</ul></nav>';

    return $html;
}

/**
 * Convert YouTube / Vimeo URLs to embeddable iframe URLs, or return null if direct video/external.
 */
function parse_video_embed(?string $url): ?array
{
    $url = trim((string) $url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }

    $parts = parse_url($url);
    $host = strtolower((string) ($parts['host'] ?? ''));

    // YouTube
    if (str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be')) {
        $videoId = '';
        if (str_contains($host, 'youtu.be')) {
            $videoId = trim((string) ($parts['path'] ?? ''), '/');
        } else {
            parse_str((string) ($parts['query'] ?? ''), $query);
            if (!empty($query['v'])) {
                $videoId = (string) $query['v'];
            } elseif (preg_match('#/(embed|shorts)/([a-zA-Z0-9_-]+)#', (string) ($parts['path'] ?? ''), $m)) {
                $videoId = $m[2];
            }
        }
        if ($videoId !== '' && preg_match('/^[a-zA-Z0-9_-]{6,20}$/', $videoId)) {
            return ['type' => 'iframe', 'src' => 'https://www.youtube.com/embed/' . $videoId];
        }
    }

    // Vimeo
    if (str_contains($host, 'vimeo.com') && preg_match('#/(\d+)#', (string) ($parts['path'] ?? ''), $m)) {
        return ['type' => 'iframe', 'src' => 'https://player.vimeo.com/video/' . $m[1]];
    }

    // Direct video file
    if (preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $url)) {
        return ['type' => 'video', 'src' => $url];
    }

    return ['type' => 'link', 'src' => $url];
}

/**
 * Format datetime nicely.
 */
function format_datetime(?string $dt, string $format = 'M d, Y h:i A'): string
{
    if (!$dt) {
        return '-';
    }
    try {
        return (new DateTime($dt))->format($format);
    } catch (Exception) {
        return e($dt);
    }
}

/**
 * Compute letter grade from percentage.
 */
function calculate_grade(float $marks, float $maxMarks): string
{
    if ($maxMarks <= 0) {
        return 'N/A';
    }
    $pct = ($marks / $maxMarks) * 100;
    return match (true) {
        $pct >= 85 => 'A+',
        $pct >= 75 => 'A',
        $pct >= 65 => 'B',
        $pct >= 55 => 'C',
        $pct >= 40 => 'S',
        default    => 'F',
    };
}

/**
 * Fetch real-time notifications for the logged-in user based on role.
 */
function get_user_notifications(PDO $pdo, array $user): array
{
    $items = [];
    $role = $user['role'] ?? 'student';
    $userId = (int) ($user['id'] ?? 0);

    // Recent announcements relevant to role
    if ($role === 'admin') {
        $stmt = $pdo->query("SELECT id, title, created_at FROM announcements ORDER BY created_at DESC LIMIT 4");
        foreach ($stmt->fetchAll() as $row) {
            $items[] = [
                'icon'  => 'fa-bullhorn text-primary',
                'title' => $row['title'],
                'meta'  => 'Announcement · ' . format_datetime($row['created_at'], 'M d'),
                'url'   => base_url('admin/announcements.php'),
            ];
        }
    } elseif ($role === 'teacher') {
        // Pending ungraded submissions
        $stmt = $pdo->prepare("
            SELECT s.id, u.full_name, a.title, s.submitted_at
            FROM submissions s
            JOIN assignments a ON s.assignment_id = a.id
            JOIN users u ON s.student_id = u.id
            WHERE a.teacher_id = ? AND s.status != 'graded'
            ORDER BY s.submitted_at DESC LIMIT 3
        ");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $row) {
            $items[] = [
                'icon'  => 'fa-file-circle-check text-warning',
                'title' => $row['full_name'] . ' submitted ' . $row['title'],
                'meta'  => 'Needs grading · ' . format_datetime($row['submitted_at'], 'M d'),
                'url'   => base_url('teacher/submissions.php'),
            ];
        }

        $stmtAnn = $pdo->query("SELECT title, created_at FROM announcements WHERE target_role IN ('all','teacher') ORDER BY created_at DESC LIMIT 2");
        foreach ($stmtAnn->fetchAll() as $row) {
            $items[] = [
                'icon'  => 'fa-bullhorn text-primary',
                'title' => $row['title'],
                'meta'  => 'Announcement · ' . format_datetime($row['created_at'], 'M d'),
                'url'   => base_url('teacher/announcements.php'),
            ];
        }
    } else {
        // Student: upcoming assignments & recent results & announcements
        $stmtDue = $pdo->prepare("
            SELECT a.id, a.title, a.due_date
            FROM assignments a
            JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = ? AND e.status = 'enrolled'
            LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
            WHERE s.id IS NULL AND a.due_date >= NOW()
            ORDER BY a.due_date ASC LIMIT 2
        ");
        $stmtDue->execute([$userId, $userId]);
        foreach ($stmtDue->fetchAll() as $row) {
            $items[] = [
                'icon'  => 'fa-clock text-danger',
                'title' => 'Due: ' . $row['title'],
                'meta'  => 'Due ' . format_datetime($row['due_date'], 'M d, h:i A'),
                'url'   => base_url('assignments/view.php?id=' . (int) $row['id']),
            ];
        }

        $stmtRes = $pdo->prepare("
            SELECT a.title, r.marks, a.max_marks, r.graded_at
            FROM results r
            JOIN assignments a ON r.assignment_id = a.id
            WHERE r.student_id = ?
            ORDER BY r.graded_at DESC LIMIT 2
        ");
        $stmtRes->execute([$userId]);
        foreach ($stmtRes->fetchAll() as $row) {
            $items[] = [
                'icon'  => 'fa-award text-success',
                'title' => 'Graded: ' . $row['title'] . ' (' . $row['marks'] . '/' . $row['max_marks'] . ')',
                'meta'  => format_datetime($row['graded_at'], 'M d'),
                'url'   => base_url('student/results.php'),
            ];
        }

        $stmtAnn = $pdo->prepare("
            SELECT title, created_at
            FROM announcements
            WHERE target_role IN ('all', 'student')
              AND (course_id IS NULL OR course_id IN (SELECT course_id FROM enrollments WHERE student_id = ? AND status = 'enrolled'))
            ORDER BY created_at DESC LIMIT 2
        ");
        $stmtAnn->execute([$userId]);
        foreach ($stmtAnn->fetchAll() as $row) {
            $items[] = [
                'icon'  => 'fa-bullhorn text-primary',
                'title' => $row['title'],
                'meta'  => 'Announcement · ' . format_datetime($row['created_at'], 'M d'),
                'url'   => base_url('student/announcements.php'),
            ];
        }
    }

    return $items;
}
