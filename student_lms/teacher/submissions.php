<?php
declare(strict_types=1);

/**
 * Teacher: View Student Submissions, Give Marks & Provide Feedback
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();
$tid = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submissionId = (int) ($_POST['submission_id'] ?? 0);
    $marks        = (float) ($_POST['marks'] ?? -1);
    $feedback     = trim((string) ($_POST['feedback'] ?? ''));

    // Verify ownership of the assignment
    $chk = $pdo->prepare("
        SELECT s.id, s.assignment_id, s.student_id, a.max_marks
        FROM submissions s
        JOIN assignments a ON s.assignment_id = a.id
        WHERE s.id = ? AND a.teacher_id = ?
        LIMIT 1
    ");
    $chk->execute([$submissionId, $tid]);
    $sub = $chk->fetch();

    if (!$sub) {
        set_flash('danger', 'Submission not found or access denied.');
        redirect('teacher/submissions.php');
    }

    if ($marks < 0 || $marks > (float) $sub['max_marks']) {
        set_flash('danger', 'Marks must be between 0 and ' . (int) $sub['max_marks'] . '.');
        redirect('teacher/submissions.php');
    }

    // Insert or update result
    $existingRes = $pdo->prepare('SELECT id FROM results WHERE submission_id = ?');
    $existingRes->execute([$submissionId]);
    if ($existingRes->fetch()) {
        $upd = $pdo->prepare('UPDATE results SET marks = ?, feedback = ?, teacher_id = ?, graded_at = NOW() WHERE submission_id = ?');
        $upd->execute([$marks, $feedback !== '' ? $feedback : null, $tid, $submissionId]);
    } else {
        $ins = $pdo->prepare('INSERT INTO results (submission_id, assignment_id, student_id, teacher_id, marks, feedback) VALUES (?, ?, ?, ?, ?, ?)');
        $ins->execute([$submissionId, $sub['assignment_id'], $sub['student_id'], $tid, $marks, $feedback !== '' ? $feedback : null]);
    }

    $pdo->prepare("UPDATE submissions SET status = 'graded' WHERE id = ?")->execute([$submissionId]);
    set_flash('success', 'Marks and feedback saved successfully.');
    redirect('teacher/submissions.php');
}

$aFilter = (int) ($_GET['assignment_id'] ?? 0);
$aListStmt = $pdo->prepare('SELECT id, title FROM assignments WHERE teacher_id = ? ORDER BY created_at DESC');
$aListStmt->execute([$tid]);
$myAssignments = $aListStmt->fetchAll();

$where = 'a.teacher_id = ?';
$params = [$tid];
if ($aFilter > 0) {
    $where .= ' AND a.id = ?';
    $params[] = $aFilter;
}

$stmt = $pdo->prepare("
    SELECT s.*, a.title AS assignment_title, a.max_marks, c.course_code,
           u.full_name AS student_name, u.email AS student_email,
           r.marks, r.feedback, r.graded_at
    FROM submissions s
    JOIN assignments a ON s.assignment_id = a.id
    JOIN courses c ON a.course_id = c.id
    JOIN users u ON s.student_id = u.id
    LEFT JOIN results r ON r.submission_id = s.id
    WHERE {$where}
    ORDER BY s.submitted_at DESC
");
$stmt->execute($params);
$submissions = $stmt->fetchAll();

$pageTitle = 'Student Submissions & Grading';
$activeNav = 'submissions';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-lms p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <form method="get" style="max-width:360px; width:100%;">
        <select name="assignment_id" class="form-select" onchange="this.form.submit()">
            <option value="0">All Assignments</option>
            <?php foreach ($myAssignments as $ma): ?>
                <option value="<?= (int) $ma['id'] ?>" <?= $aFilter === (int) $ma['id'] ? 'selected' : '' ?>><?= e($ma['title']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <span class="text-muted small">Total Submissions: <strong><?= count($submissions) ?></strong></span>
</div>

<div class="card-lms overflow-hidden">
    <div class="table-responsive">
        <table class="table table-lms mb-0">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Assignment</th>
                    <th>File / Notes</th>
                    <th>Submitted</th>
                    <th>Status / Marks</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($submissions)): ?>
                    <tr><td colspan="6" class="empty-state"><i class="fa-solid fa-clipboard-check d-block"></i>No student submissions yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($submissions as $s): ?>
                        <?php $sid = (int) $s['id']; ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($s['student_name']) ?></div>
                                <small class="text-muted"><?= e($s['student_email']) ?></small>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary me-1"><?= e($s['course_code']) ?></span>
                                <div class="small fw-medium"><?= e($s['assignment_title']) ?></div>
                            </td>
                            <td class="small">
                                <?php if ($s['submission_file']): ?>
                                    <a href="<?= e(base_url('assignments/download.php?submission_id=' . $sid)) ?>" class="btn btn-sm btn-outline-primary mb-1">
                                        <i class="fa-solid fa-download me-1"></i>Download File
                                    </a>
                                <?php endif; ?>
                                <?php if ($s['submission_text']): ?>
                                    <div class="text-muted"><?= e(mb_strimwidth($s['submission_text'], 0, 60, '...')) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= e(format_datetime($s['submitted_at'])) ?></td>
                            <td>
                                <?php if ($s['status'] === 'graded'): ?>
                                    <span class="badge bg-success-subtle text-success"><?= e((string) $s['marks']) ?> / <?= (int) $s['max_marks'] ?></span>
                                <?php elseif ($s['status'] === 'late'): ?>
                                    <span class="badge bg-danger-subtle text-danger">Late</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning">Pending Review</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#gradeModal<?= $sid ?>">
                                    <i class="fa-solid fa-award me-1"></i><?= $s['status'] === 'graded' ? 'Update Grade' : 'Give Marks' ?>
                                </button>
                            </td>
                        </tr>

                        <div class="modal fade" id="gradeModal<?= $sid ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="post" class="modal-content">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="submission_id" value="<?= $sid ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Grade Submission</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="small text-muted mb-2">
                                            <strong>Student:</strong> <?= e($s['student_name']) ?><br>
                                            <strong>Assignment:</strong> <?= e($s['assignment_title']) ?>
                                        </p>
                                        <?php if ($s['submission_text']): ?>
                                            <div class="p-2 bg-light rounded border small mb-3">
                                                <strong>Student Notes:</strong><br><?= nl2br(e($s['submission_text'])) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="mb-3">
                                            <label class="form-label">Marks (0 - <?= (int) $s['max_marks'] ?>) *</label>
                                            <input type="number" step="0.5" min="0" max="<?= (int) $s['max_marks'] ?>" name="marks" class="form-control" value="<?= e((string) ($s['marks'] ?? '')) ?>" required>
                                        </div>
                                        <div class="mb-0">
                                            <label class="form-label">Teacher Feedback</label>
                                            <textarea name="feedback" class="form-control" rows="4" placeholder="Write constructive feedback for the student..."><?= e($s['feedback'] ?? '') ?></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Save Marks &amp; Feedback</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
