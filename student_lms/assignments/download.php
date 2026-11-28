<?php
declare(strict_types=1);

/**
 * Authenticated Assignment Instruction & Submission File Download
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_login();
$pdo = get_db();

if (isset($_GET['assignment_id'])) {
    $aid = (int) $_GET['assignment_id'];
    $stmt = $pdo->prepare('SELECT instruction_file, title, course_id, teacher_id FROM assignments WHERE id = ? LIMIT 1');
    $stmt->execute([$aid]);
    $row = $stmt->fetch();

    if (!$row || !$row['instruction_file']) {
        http_response_code(404);
        exit('Instruction file not found.');
    }

    $allowed = ($user['role'] === 'admin')
        || ($user['role'] === 'teacher' && (int) $row['teacher_id'] === (int) $user['id']);

    if (!$allowed && $user['role'] === 'student') {
        $chk = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? AND status = 'enrolled' LIMIT 1");
        $chk->execute([(int) $user['id'], (int) $row['course_id']]);
        $allowed = (bool) $chk->fetch();
    }

    if (!$allowed) {
        http_response_code(403);
        exit('Access denied.');
    }

    $filePath = UPLOAD_PATH . '/assignments/' . basename($row['instruction_file']);
    $ext = pathinfo($filePath, PATHINFO_EXTENSION);
    $downloadName = (preg_replace('/[^a-zA-Z0-9_-]+/', '_', $row['title']) ?: 'instructions') . '.' . $ext;
} elseif (isset($_GET['submission_id'])) {
    $sid = (int) $_GET['submission_id'];
    $stmt = $pdo->prepare("
        SELECT s.submission_file, s.student_id, a.teacher_id, a.title
        FROM submissions s
        JOIN assignments a ON s.assignment_id = a.id
        WHERE s.id = ? LIMIT 1
    ");
    $stmt->execute([$sid]);
    $row = $stmt->fetch();

    if (!$row || !$row['submission_file']) {
        http_response_code(404);
        exit('Submission file not found.');
    }

    $allowed = ($user['role'] === 'admin')
        || ($user['role'] === 'teacher' && (int) $row['teacher_id'] === (int) $user['id'])
        || ($user['role'] === 'student' && (int) $row['student_id'] === (int) $user['id']);

    if (!$allowed) {
        http_response_code(403);
        exit('Access denied.');
    }

    $filePath = UPLOAD_PATH . '/submissions/' . basename($row['submission_file']);
    $ext = pathinfo($filePath, PATHINFO_EXTENSION);
    $downloadName = 'submission_' . $sid . '.' . $ext;
} else {
    http_response_code(400);
    exit('Invalid download request.');
}

if (!is_file($filePath)) {
    http_response_code(404);
    exit('File missing on server.');
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
exit;
