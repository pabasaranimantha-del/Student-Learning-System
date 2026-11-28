<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

// Statistics
$totalStudents    = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalTeachers    = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn();
$totalCourses     = (int) $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$totalAssignments = (int) $pdo->query("SELECT COUNT(*) FROM assignments")->fetchColumn();
$totalEnrollments = (int) $pdo->query("SELECT COUNT(*) FROM enrollments WHERE status = 'enrolled'")->fetchColumn();
$totalSubmissions = (int) $pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();

// Recent Students
$recentStudents = $pdo->query("
    SELECT id, full_name, email, status, created_at
    FROM users
    WHERE role = 'student'
    ORDER BY created_at DESC LIMIT 5
")->fetchAll();

// Recent Courses
$recentCourses = $pdo->query("
    SELECT c.id, c.course_code, c.course_name, c.status, u.full_name AS teacher_name,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS enrolled_count
    FROM courses c
    JOIN users u ON c.teacher_id = u.id
    ORDER BY c.created_at DESC LIMIT 5
")->fetchAll();

// Recent Announcements
$recentAnnouncements = $pdo->query("
    SELECT a.*, u.full_name AS author_name
    FROM announcements a
    JOIN users u ON a.created_by = u.id
    ORDER BY a.created_at DESC LIMIT 4
")->fetchAll();

$pageTitle = 'Admin Dashboard';
$activeNav = 'dashboard';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">Total Students</div>
                <div class="fs-3 fw-bold text-primary"><?= $totalStudents ?></div>
            </div>
            <div class="stat-icon bg-primary-subtle text-primary"><i class="fa-solid fa-user-graduate"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">Total Teachers</div>
                <div class="fs-3 fw-bold text-info"><?= $totalTeachers ?></div>
            </div>
            <div class="stat-icon bg-info-subtle text-info"><i class="fa-solid fa-chalkboard-user"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">Total Courses</div>
                <div class="fs-3 fw-bold text-success"><?= $totalCourses ?></div>
            </div>
            <div class="stat-icon bg-success-subtle text-success"><i class="fa-solid fa-book-open"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-3 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-medium">Total Assignments</div>
                <div class="fs-3 fw-bold text-warning"><?= $totalAssignments ?></div>
            </div>
            <div class="stat-icon bg-warning-subtle text-warning"><i class="fa-solid fa-file-pen"></i></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card-lms p-3 d-flex align-items-center justify-content-between">
            <div>
                <span class="text-muted small">Active Course Enrollments</span>
                <h4 class="fw-bold mb-0"><?= $totalEnrollments ?></h4>
            </div>
            <a href="<?= e(base_url('admin/reports.php')) ?>" class="btn btn-sm btn-outline-primary">View Reports</a>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card-lms p-3 d-flex align-items-center justify-content-between">
            <div>
                <span class="text-muted small">Assignment Submissions</span>
                <h4 class="fw-bold mb-0"><?= $totalSubmissions ?></h4>
            </div>
            <a href="<?= e(base_url('admin/assignments.php')) ?>" class="btn btn-sm btn-outline-primary">Manage Assignments</a>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card-lms h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-user-graduate text-primary me-2"></i>Recent Students</h6>
                <a href="<?= e(base_url('admin/students.php')) ?>" class="btn btn-sm btn-primary">Manage Students</a>
            </div>
            <div class="table-responsive">
                <table class="table table-lms mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentStudents)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">No students registered yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentStudents as $st): ?>
                                <tr>
                                    <td class="fw-medium"><?= e($st['full_name']) ?></td>
                                    <td class="small text-muted"><?= e($st['email']) ?></td>
                                    <td>
                                        <span class="badge <?= $st['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                            <?= e(ucfirst($st['status'])) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-lms h-100">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-book-open text-primary me-2"></i>Recent Courses</h6>
                <a href="<?= e(base_url('admin/courses.php')) ?>" class="btn btn-sm btn-primary">Manage Courses</a>
            </div>
            <div class="table-responsive">
                <table class="table table-lms mb-0">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Teacher</th>
                            <th>Enrolled</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentCourses)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">No courses created yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentCourses as $c): ?>
                                <tr>
                                    <td>
                                        <a href="<?= e(base_url('courses/view.php?id=' . (int) $c['id'])) ?>" class="fw-medium text-decoration-none">
                                            <?= e($c['course_code']) ?> - <?= e($c['course_name']) ?>
                                        </a>
                                    </td>
                                    <td class="small text-muted"><?= e($c['teacher_name']) ?></td>
                                    <td><span class="badge bg-primary-subtle text-primary"><?= (int) $c['enrolled_count'] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card-lms p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-bullhorn text-primary me-2"></i>Latest Announcements</h6>
                <a href="<?= e(base_url('admin/announcements.php')) ?>" class="btn btn-sm btn-outline-primary">Manage All</a>
            </div>
            <?php if (empty($recentAnnouncements)): ?>
                <p class="text-muted small mb-0">No announcements posted yet.</p>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($recentAnnouncements as $ann): ?>
                        <div class="col-md-6">
                            <div class="border rounded-3 p-3 bg-light h-100">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <strong class="small"><?= e($ann['title']) ?></strong>
                                    <span class="badge bg-primary-subtle text-primary text-capitalize"><?= e($ann['target_role']) ?></span>
                                </div>
                                <p class="small text-muted mb-1"><?= e(mb_strimwidth($ann['message'], 0, 120, '...')) ?></p>
                                <small class="text-muted">By <?= e($ann['author_name']) ?> &bull; <?= e(format_datetime($ann['created_at'], 'M d, Y')) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
