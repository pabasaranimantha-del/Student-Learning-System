<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();
$tid = (int) $user['id'];

$stmt = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE teacher_id = ?');
$stmt->execute([$tid]);
$myCoursesCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT e.student_id) FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.teacher_id = ? AND e.status = 'enrolled'");
$stmt->execute([$tid]);
$myStudentsCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM assignments WHERE teacher_id = ?');
$stmt->execute([$tid]);
$myAssignmentsCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM submissions s JOIN assignments a ON s.assignment_id = a.id WHERE a.teacher_id = ? AND s.status != 'graded'");
$stmt->execute([$tid]);
$pendingGradingCount = (int) $stmt->fetchColumn();

$pendingStmt = $pdo->prepare("
    SELECT s.id, s.submitted_at, s.status, a.title AS assignment_title, a.max_marks, c.course_code, u.full_name AS student_name
    FROM submissions s
    JOIN assignments a ON s.assignment_id = a.id
    JOIN courses c ON a.course_id = c.id
    JOIN users u ON s.student_id = u.id
    WHERE a.teacher_id = ? AND s.status != 'graded'
    ORDER BY s.submitted_at DESC LIMIT 6
");
$pendingStmt->execute([$tid]);
$pendingSubmissions = $pendingStmt->fetchAll();

$coursesStmt = $pdo->prepare("
    SELECT c.*, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS student_count,
           (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count
    FROM courses c WHERE c.teacher_id = ? ORDER BY c.created_at DESC LIMIT 4
");
$coursesStmt->execute([$tid]);
$myCourses = $coursesStmt->fetchAll();

$pageTitle = 'Teacher Dashboard';
$activeNav = 'dashboard';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">My Courses</div>
                <div class="fs-3 fw-bold text-primary"><?= $myCoursesCount ?></div>
            </div>
            <div class="stat-icon bg-primary-subtle text-primary"><i class="fa-solid fa-book-open"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">Enrolled Students</div>
                <div class="fs-3 fw-bold text-info"><?= $myStudentsCount ?></div>
            </div>
            <div class="stat-icon bg-info-subtle text-info"><i class="fa-solid fa-users"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">Assignments</div>
                <div class="fs-3 fw-bold text-success"><?= $myAssignmentsCount ?></div>
            </div>
            <div class="stat-icon bg-success-subtle text-success"><i class="fa-solid fa-file-pen"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">Needs Grading</div>
                <div class="fs-3 fw-bold text-warning"><?= $pendingGradingCount ?></div>
            </div>
            <div class="stat-icon bg-warning-subtle text-warning"><i class="fa-solid fa-clipboard-check"></i></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-lms h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-clipboard-list text-primary me-2"></i>Pending Student Submissions</h6>
                <a href="<?= e(base_url('teacher/submissions.php')) ?>" class="btn btn-sm btn-primary">Grade Submissions</a>
            </div>
            <div class="table-responsive">
                <table class="table table-lms mb-0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Assignment</th>
                            <th>Status</th>
                            <th>Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pendingSubmissions)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">All caught up! No ungraded submissions.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pendingSubmissions as $ps): ?>
                                <tr>
                                    <td class="fw-medium"><?= e($ps['student_name']) ?></td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary me-1"><?= e($ps['course_code']) ?></span>
                                        <span class="small"><?= e($ps['assignment_title']) ?></span>
                                    </td>
                                    <td><span class="badge <?= $ps['status'] === 'late' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning' ?> text-capitalize"><?= e($ps['status']) ?></span></td>
                                    <td class="small text-muted"><?= e(format_datetime($ps['submitted_at'], 'M d, h:i A')) ?></td>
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
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-book text-primary me-2"></i>My Courses</h6>
                <a href="<?= e(base_url('teacher/courses.php')) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
            </div>
            <div class="p-3">
                <?php if (empty($myCourses)): ?>
                    <p class="text-muted small mb-0">You have not created any courses yet.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($myCourses as $mc): ?>
                            <a href="<?= e(base_url('courses/view.php?id=' . (int) $mc['id'])) ?>" class="text-decoration-none border rounded-3 p-3 d-flex justify-content-between align-items-center bg-light">
                                <div>
                                    <span class="badge bg-primary-subtle text-primary mb-1"><?= e($mc['course_code']) ?></span>
                                    <div class="fw-semibold text-dark"><?= e($mc['course_name']) ?></div>
                                    <small class="text-muted"><?= (int) $mc['lesson_count'] ?> Lessons &bull; <?= (int) $mc['student_count'] ?> Students</small>
                                </div>
                                <i class="fa-solid fa-chevron-right text-muted"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
