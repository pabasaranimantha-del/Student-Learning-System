<?php
declare(strict_types=1);

/**
 * Student: View Marks & Teacher Feedback
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('student');
$pdo = get_db();
$sid = (int) $user['id'];

$stmt = $pdo->prepare("
    SELECT r.*, a.title AS assignment_title, a.max_marks, c.course_code, c.course_name, u.full_name AS teacher_name
    FROM results r
    JOIN assignments a ON r.assignment_id = a.id
    JOIN courses c ON a.course_id = c.id
    JOIN users u ON r.teacher_id = u.id
    WHERE r.student_id = ?
    ORDER BY r.graded_at DESC
");
$stmt->execute([$sid]);
$results = $stmt->fetchAll();

$pageTitle = 'Marks & Teacher Feedback';
$activeNav = 'results';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<?php if (empty($results)): ?>
    <div class="card-lms empty-state">
        <i class="fa-solid fa-award"></i>
        <h5>No results published yet</h5>
        <p class="mb-0">Once your teacher grades your assignment submissions, your marks and feedback will appear here.</p>
    </div>
<?php else: ?>
    <div class="card-lms overflow-hidden">
        <div class="table-responsive">
            <table class="table table-lms mb-0">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Assignment</th>
                        <th>Marks</th>
                        <th>Grade</th>
                        <th>Teacher Feedback</th>
                        <th>Graded Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $r): ?>
                        <?php
                        $pct = $r['max_marks'] > 0 ? round(((float) $r['marks'] / (float) $r['max_marks']) * 100, 1) : 0;
                        $grade = calculate_grade((float) $r['marks'], (float) $r['max_marks']);
                        ?>
                        <tr>
                            <td><span class="badge bg-primary-subtle text-primary"><?= e($r['course_code']) ?></span></td>
                            <td class="fw-semibold"><?= e($r['assignment_title']) ?></td>
                            <td>
                                <span class="fw-bold text-primary"><?= e((string) $r['marks']) ?> / <?= (int) $r['max_marks'] ?></span>
                                <small class="text-muted">(<?= $pct ?>%)</small>
                            </td>
                            <td><span class="badge bg-success-subtle text-success fw-bold"><?= e($grade) ?></span></td>
                            <td class="small">
                                <?php if ($r['feedback']): ?>
                                    <div><?= nl2br(e($r['feedback'])) ?></div>
                                    <small class="text-muted">— <?= e($r['teacher_name']) ?></small>
                                <?php else: ?>
                                    <span class="text-muted">No comments</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= e(format_datetime($r['graded_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
