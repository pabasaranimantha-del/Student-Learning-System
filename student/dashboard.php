<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('student');
$pdo = get_db();
$sid = (int) $user['id'];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE student_id = ? AND status = 'enrolled'");
$stmt->execute([$sid]);
$enrolledCount = (int) $stmt->fetchColumn();

$availableCount = (int) $pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'active'")->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM assignments a
    JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = ? AND e.status = 'enrolled'
    LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
    WHERE s.id IS NULL
");
$stmt->execute([$sid, $sid]);
$pendingAssignCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT ROUND(AVG((r.marks / a.max_marks) * 100), 1) FROM results r JOIN assignments a ON r.assignment_id = a.id WHERE r.student_id = ?');
$stmt->execute([$sid]);
$avgPct = $stmt->fetchColumn();

// Upcoming assignments
$upStmt = $pdo->prepare("
    SELECT a.*, c.course_code, c.course_name, s.status AS sub_status
    FROM assignments a
    JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = ? AND e.status = 'enrolled'
    JOIN courses c ON a.course_id = c.id
    LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
    ORDER BY a.due_date ASC LIMIT 5
");
$upStmt->execute([$sid, $sid]);
$upcomingAssignments = $upStmt->fetchAll();

// Recent results
$resStmt = $pdo->prepare("
    SELECT r.*, a.title AS assignment_title, a.max_marks, c.course_code
    FROM results r
    JOIN assignments a ON r.assignment_id = a.id
    JOIN courses c ON a.course_id = c.id
    WHERE r.student_id = ?
    ORDER BY r.graded_at DESC LIMIT 4
");
$resStmt->execute([$sid]);
$recentResults = $resStmt->fetchAll();

$pageTitle = 'Student Dashboard';
$activeNav = 'dashboard';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">My Enrolled Courses</div>
                <div class="fs-3 fw-bold text-primary"><?= $enrolledCount ?></div>
            </div>
            <div class="stat-icon bg-primary-subtle text-primary"><i class="fa-solid fa-book-open-reader"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">Available Courses</div>
                <div class="fs-3 fw-bold text-info"><?= $availableCount ?></div>
            </div>
            <div class="stat-icon bg-info-subtle text-info"><i class="fa-solid fa-compass"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">Pending Assignments</div>
                <div class="fs-3 fw-bold text-warning"><?= $pendingAssignCount ?></div>
            </div>
            <div class="stat-icon bg-warning-subtle text-warning"><i class="fa-solid fa-hourglass-half"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">Average Score</div>
                <div class="fs-3 fw-bold text-success"><?= $avgPct !== null ? e((string) $avgPct) . '%' : 'N/A' ?></div>
            </div>
            <div class="stat-icon bg-success-subtle text-success"><i class="fa-solid fa-award"></i></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-lms h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-file-arrow-up text-primary me-2"></i>Course Assignments</h6>
                <a href="<?= e(base_url('student/assignments.php')) ?>" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-lms mb-0">
                    <thead>
                        <tr>
                            <th>Assignment</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($upcomingAssignments)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">Enroll in a course to see assignments.</td></tr>
                        <?php else: ?>
                            <?php foreach ($upcomingAssignments as $ua): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary me-1"><?= e($ua['course_code']) ?></span>
                                        <a href="<?= e(base_url('assignments/view.php?id=' . (int) $ua['id'])) ?>" class="fw-medium text-decoration-none">
                                            <?= e($ua['title']) ?>
                                        </a>
                                    </td>
                                    <td class="small text-muted"><?= e(format_datetime($ua['due_date'], 'M d, h:i A')) ?></td>
                                    <td>
                                        <?php if ($ua['sub_status']): ?>
                                            <span class="badge bg-success-subtle text-success text-capitalize"><?= e($ua['sub_status']) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning">Not Submitted</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-lms h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-award text-primary me-2"></i>Recent Marks &amp; Feedback</h6>
                <a href="<?= e(base_url('student/results.php')) ?>" class="btn btn-sm btn-outline-primary">All Results</a>
            </div>
            <div class="p-3">
                <?php if (empty($recentResults)): ?>
                    <p class="text-muted small mb-0">No graded assignments yet.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($recentResults as $rr): ?>
                            <div class="border rounded-3 p-3 bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge bg-primary-subtle text-primary"><?= e($rr['course_code']) ?></span>
                                    <span class="badge bg-success text-white"><?= e((string) $rr['marks']) ?> / <?= (int) $rr['max_marks'] ?></span>
                                </div>
                                <div class="fw-semibold small"><?= e($rr['assignment_title']) ?></div>
                                <?php if ($rr['feedback']): ?>
                                    <div class="text-muted small mt-1">"<?= e(mb_strimwidth($rr['feedback'], 0, 90, '...')) ?>"</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
