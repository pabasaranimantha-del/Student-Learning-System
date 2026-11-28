<?php
declare(strict_types=1);

/**
 * Student Assignment Submission Handler
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('student/assignments.php');
}

verify_csrf();
$pdo = get_db();
$studentId = (int) $user['id'];
$assignmentId = (int) ($_POST['assignment_id'] ?? 0);
$notes = trim((string) ($_POST['submission_text'] ?? ''));

$aStmt = $pdo->prepare('SELECT id, course_id, due_date FROM assignments WHERE id = ? LIMIT 1');
$aStmt->execute([$assignmentId]);
$assignment = $aStmt->fetch();

if (!$assignment) {
    set_flash('danger', 'Assignment not found.');
    redirect('student/assignments.php');
}

// Verify enrollment
$eStmt = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? AND status = 'enrolled' LIMIT 1");
$eStmt->execute([$studentId, (int) $assignment['course_id']]);
if (!$eStmt->fetch()) {
    set_flash('danger', 'You are not enrolled in this course.');
    redirect('student/assignments.php');
}

// Fetch existing submission if any
$existingStmt = $pdo->prepare('SELECT id, submission_file FROM submissions WHERE assignment_id = ? AND student_id = ? LIMIT 1');
$existingStmt->execute([$assignmentId, $studentId]);
$existing = $existingStmt->fetch();

$subFile = $existing ? $existing['submission_file'] : null;

if (!empty($_FILES['submission_file']['name'])) {
    $upload = handle_file_upload(
        $_FILES['submission_file'],
        'submissions',
        ['pdf', 'doc', 'docx', 'zip', 'txt', 'png', 'jpg', 'jpeg'],
        [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip-compressed',
            'text/plain',
            'image/png',
            'image/jpeg',
        ],
        15728640 // 15MB
    );
    if (!$upload['success']) {
        set_flash('danger', $upload['error']);
        redirect('assignments/view.php?id=' . $assignmentId);
    }
    if ($subFile) {
        delete_uploaded_file($subFile, 'submissions');
    }
    $subFile = $upload['filename'];
}

if (!$subFile && $notes === '') {
    set_flash('danger', 'Please upload a file or enter submission notes.');
    redirect('assignments/view.php?id=' . $assignmentId);
}

$status = (time() > strtotime($assignment['due_date'])) ? 'late' : 'submitted';

if ($existing) {
    $upd = $pdo->prepare('UPDATE submissions SET submission_file = ?, submission_text = ?, status = ?, submitted_at = NOW() WHERE id = ?');
    $upd->execute([$subFile, $notes !== '' ? $notes : null, $status, (int) $existing['id']]);
} else {
    $ins = $pdo->prepare('INSERT INTO submissions (assignment_id, student_id, submission_file, submission_text, status) VALUES (?, ?, ?, ?, ?)');
    $ins->execute([$assignmentId, $studentId, $subFile, $notes !== '' ? $notes : null, $status]);
}

set_flash('success', 'Assignment submitted successfully!');
redirect('assignments/view.php?id=' . $assignmentId);
