<?php
declare(strict_types=1);

/**
 * Assignment View & Student Submission Interface
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_login();
$pdo = get_db();

$assignmentId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT a.*, c.course_code, c.course_name, u.full_name AS teacher_name
    FROM assignments a
    JOIN courses c ON a.course_id = c.id
    JOIN users u ON a.teacher_id = u.id
    WHERE a.id = ? LIMIT 1
");
$stmt->execute([$assignmentId]);
$assignment = $stmt->fetch();

if (!$assignment) {
    set_flash('danger', 'Assignment not found.');
    redirect(dashboard_path_for_role($user['role']));
}

// Access check
$allowed = false;
if ($user['role'] === 'admin') {
    $allowed = true;
} elseif ($user['role'] === 'teacher' && (int) $assignment['teacher_id'] === (int) $user['id']) {
    $allowed = true;
} elseif ($user['role'] === 'student') {
    $chk = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? AND status = 'enrolled' LIMIT 1");
    $chk->execute([(int) $user['id'], (int) $assignment['course_id']]);
    $allowed = (bool) $chk->fetch();
}

if (!$allowed) {
    set_flash('danger', 'You do not have access to this assignment.');
    redirect(dashboard_path_for_role($user['role']));
}

$submission = null;
$result = null;
if ($user['role'] === 'student') {
    $sStmt = $pdo->prepare('SELECT * FROM submissions WHERE assignment_id = ? AND student_id = ? LIMIT 1');
    $sStmt->execute([$assignmentId, (int) $user['id']]);
    $submission = $sStmt->fetch();
    if ($submission) {
        $rStmt = $pdo->prepare('SELECT * FROM results WHERE submission_id = ? LIMIT 1');
        $rStmt->execute([(int) $submission['id']]);
        $result = $rStmt->fetch();
    }
}

$pageTitle = $assignment['title'];
$activeNav = 'assignments';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="mb-3">
    <a href="<?= e(base_url('courses/view.php?id=' . (int) $assignment['course_id'])) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to <?= e($assignment['course_code']) ?>
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-lms p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-primary-subtle text-primary"><?= e($assignment['course_code']) ?> - <?= e($assignment['course_name']) ?></span>
                <span class="badge bg-info-subtle text-info">Max Marks: <?= (int) $assignment['max_marks'] ?></span>
            </div>
            <h4 class="fw-bold mb-2"><?= e($assignment['title']) ?></h4>
            <p class="small text-muted mb-3">
                <i class="fa-solid fa-chalkboard-user me-1"></i><?= e($assignment['teacher_name']) ?> &bull;
                <i class="fa-regular fa-calendar me-1"></i>Due: <strong><?= e(format_datetime($assignment['due_date'])) ?></strong>
            </p>
            <hr>
            <h6 class="fw-bold">Instructions</h6>
            <p class="text-muted"><?= nl2br(e($assignment['description'])) ?></p>

            <?php if ($assignment['instruction_file']): ?>
                <a href="<?= e(base_url('assignments/download.php?assignment_id=' . $assignmentId)) ?>" class="btn btn-outline-primary">
                    <i class="fa-solid fa-download me-1"></i> Download Instruction File
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <?php if ($user['role'] === 'student'): ?>
            <div class="card-lms p-4">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-file-arrow-up text-primary me-2"></i>Your Submission</h5>

                <?php if ($submission): ?>
                    <div class="p-3 bg-light rounded-3 border mb-3 small">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold">Current Status:</span>
                            <span class="badge bg-success-subtle text-success text-capitalize"><?= e($submission['status']) ?></span>
                        </div>
                        <div class="text-muted mb-2">Submitted on <?= e(format_datetime($submission['submitted_at'])) ?></div>
                        <?php if ($submission['submission_file']): ?>
                            <a href="<?= e(base_url('assignments/download.php?submission_id=' . (int) $submission['id'])) ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-download me-1"></i>Download Uploaded File
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($result): ?>
                    <div class="alert alert-success border-0 shadow-sm mb-3">
                        <div class="fw-bold mb-1">
                            Marks: <?= e((string) $result['marks']) ?> / <?= (int) $assignment['max_marks'] ?>
                            (Grade: <?= e(calculate_grade((float) $result['marks'], (float) $assignment['max_marks'])) ?>)
                        </div>
                        <?php if ($result['feedback']): ?>
                            <div class="small"><strong>Teacher Feedback:</strong> <?= nl2br(e($result['feedback'])) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(base_url('assignments/submit.php')) ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="assignment_id" value="<?= $assignmentId ?>">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Upload Work File (PDF, DOC, DOCX, ZIP, TXT, Image - Max 15MB)</label>
                        <input type="file" name="submission_file" class="form-control" accept=".pdf,.doc,.docx,.zip,.txt,.png,.jpg,.jpeg">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Notes / Answer Text</label>
                        <textarea name="submission_text" class="form-control" rows="4" placeholder="Add comments or paste your answer here..."><?= e($submission['submission_text'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fa-solid fa-paper-plane me-1"></i> <?= $submission ? 'Update Submission' : 'Submit Assignment' ?>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="card-lms p-4">
                <h5 class="fw-bold mb-2">Instructor Controls</h5>
                <p class="text-muted small">Review student submissions, assign marks, and provide feedback.</p>
                <?php if ($user['role'] === 'teacher'): ?>
                    <a href="<?= e(base_url('teacher/submissions.php?assignment_id=' . $assignmentId)) ?>" class="btn btn-primary w-100">
                        <i class="fa-solid fa-clipboard-check me-1"></i> Grade Submissions
                    </a>
                <?php else: ?>
                    <a href="<?= e(base_url('admin/assignments.php')) ?>" class="btn btn-outline-primary w-100">Manage All Assignments</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
