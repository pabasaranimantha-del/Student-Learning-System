<?php
declare(strict_types=1);

/**
 * Course Enrollment Handler (Student Role)
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('student/courses.php');
}

verify_csrf();
$pdo = get_db();
$studentId = (int) $user['id'];
$courseId  = (int) ($_POST['course_id'] ?? 0);
$action    = (string) ($_POST['action'] ?? 'enroll');

$cStmt = $pdo->prepare("SELECT id, course_name, status FROM courses WHERE id = ? LIMIT 1");
$cStmt->execute([$courseId]);
$course = $cStmt->fetch();

if (!$course || $course['status'] !== 'active') {
    set_flash('danger', 'This course is not available for enrollment.');
    redirect('student/courses.php');
}

if ($action === 'enroll') {
    $stmt = $pdo->prepare("
        INSERT INTO enrollments (student_id, course_id, status)
        VALUES (?, ?, 'enrolled')
        ON DUPLICATE KEY UPDATE status = 'enrolled', enrolled_at = CURRENT_TIMESTAMP
    ");
    $stmt->execute([$studentId, $courseId]);
    set_flash('success', 'You have successfully enrolled in "' . $course['course_name'] . '".');
    redirect('courses/view.php?id=' . $courseId);
}

redirect('student/courses.php');
