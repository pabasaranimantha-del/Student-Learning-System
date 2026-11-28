<?php
declare(strict_types=1);

/**
 * Student: View Assignments, Submit Files, Check Submission Status
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('student');
$pdo = get_db();
$sid = (int) $user['id'];

$stmt = $pdo->prepare("
    SELECT a.*, c.course_code, c.course_name,
           s.id AS submission_id, s.submission_file, s.submission_text, s.status AS sub_status, s.submitted_at,
           r.marks, r.feedback
    FROM assignments a
    JOIN courses c ON a.course_id = c.id
    JOIN enrollments e ON e.course_id = c.id AND e.student_id = ? AND e.status = 'enrolled'
    LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
    LEFT JOIN results r ON r.submission_id = s.id
    ORDER BY a.due_date ASC
");
$stmt->execute([$sid, $sid]);
$assignments = $stmt->fetchAll();

$pageTitle = 'My Assignments';
$activeNav = 'assignments';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<?php if (empty($assignments)): ?>
    <div class="card-lms empty-state">
        <i class="fa-solid fa-file-arrow-up"></i>
        <h5>No assignments yet</h5>
        <p class="mb-0">Assignments from your enrolled courses will appear here.</p>
    </div>
<?php else: ?>
    <div class="card-lms overflow-hidden">
        <div class="table-responsive">
            <table class="table table-lms mb-0">
                <thead>
                    <tr>
                        <th>Assignment</th>
                        <th>Course</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Marks</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $a): ?>
                        <?php
                        $aid = (int) $a['id'];
                        $isPastDue = strtotime($a['due_date']) < time();
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($a['title']) ?></div>
                                <?php if ($a['instruction_file']): ?>
                                    <a href="<?= e(base_url('assignments/download.php?assignment_id=' . $aid)) ?>" class="small text-decoration-none">
                                        <i class="fa-solid fa-paperclip me-1"></i>Download Instructions
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-primary-subtle text-primary"><?= e($a['course_code']) ?></span></td>
                            <td class="small">
                                <span class="<?= $isPastDue && !$a['sub_status'] ? 'text-danger fw-semibold' : '' ?>">
                                    <?= e(format_datetime($a['due_date'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($a['sub_status'] === 'graded'): ?>
                                    <span class="badge bg-success-subtle text-success">Graded</span>
                                <?php elseif ($a['sub_status'] === 'late'): ?>
                                    <span class="badge bg-danger-subtle text-danger">Submitted Late</span>
                                <?php elseif ($a['sub_status'] === 'submitted'): ?>
                                    <span class="badge bg-info-subtle text-info">Submitted</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($a['marks'] !== null): ?>
                                    <span class="fw-bold text-success"><?= e((string) $a['marks']) ?> / <?= (int) $a['max_marks'] ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">- / <?= (int) $a['max_marks'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= e(base_url('assignments/view.php?id=' . $aid)) ?>" class="btn btn-sm btn-primary">
                                    <?= $a['submission_id'] ? 'View / Resubmit' : 'Submit Work' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
