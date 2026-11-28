<?php
declare(strict_types=1);

/**
 * Authenticated Lesson PDF Download Handler
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_login();
$pdo = get_db();

$lessonId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT l.pdf_file, l.title, l.course_id, c.teacher_id
    FROM lessons l
    JOIN courses c ON l.course_id = c.id
    WHERE l.id = ? LIMIT 1
");
$stmt->execute([$lessonId]);
$lesson = $stmt->fetch();

if (!$lesson || !$lesson['pdf_file']) {
    http_response_code(404);
    exit('Lesson material not found.');
}

$allowed = false;
if ($user['role'] === 'admin') {
    $allowed = true;
} elseif ($user['role'] === 'teacher' && (int) $lesson['teacher_id'] === (int) $user['id']) {
    $allowed = true;
} elseif ($user['role'] === 'student') {
    $chk = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? AND status = 'enrolled' LIMIT 1");
    $chk->execute([(int) $user['id'], (int) $lesson['course_id']]);
    $allowed = (bool) $chk->fetch();
}

if (!$allowed) {
    http_response_code(403);
    exit('Access denied.');
}

$filePath = UPLOAD_PATH . '/lessons/' . basename($lesson['pdf_file']);
if (!is_file($filePath)) {
    http_response_code(404);
    exit('File missing on server.');
}

$safeTitle = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $lesson['title']) ?: 'lesson';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $safeTitle . '.pdf"');
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
exit;
