<?php
declare(strict_types=1);

/**
 * Student: View My Enrolled Courses
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('student');
$pdo = get_db();
$sid = (int) $user['id'];

$stmt = $pdo->prepare("
    SELECT c.*, u.full_name AS teacher_name, e.enrolled_at,
           (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count,
           (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS assignment_count
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    JOIN users u ON c.teacher_id = u.id
    WHERE e.student_id = ? AND e.status = 'enrolled'
    ORDER BY e.enrolled_at DESC
");
$stmt->execute([$sid]);
$courses = $stmt->fetchAll();

$pageTitle = 'My Enrolled Courses';
$activeNav = 'my_courses';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<?php if (empty($courses)): ?>
    <div class="card-lms empty-state">
        <i class="fa-solid fa-book-open-reader"></i>
        <h5>You are not enrolled in any courses yet</h5>
        <p class="mb-3">Browse available courses and enroll to access lessons and assignments.</p>
        <a href="<?= e(base_url('student/courses.php')) ?>" class="btn btn-primary">Browse Courses</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($courses as $c): ?>
            <?php $cid = (int) $c['id']; ?>
            <div class="col-md-6 col-xl-4">
                <div class="course-card h-100 d-flex flex-column">
                    <img src="<?= e(course_image_url($c['course_image'])) ?>" class="course-card-img" alt="">
                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-primary-subtle text-primary"><?= e($c['course_code']) ?></span>
                            <small class="text-muted">Enrolled <?= e(format_datetime($c['enrolled_at'], 'M d, Y')) ?></small>
                        </div>
                        <h5 class="fw-bold mb-2"><?= e($c['course_name']) ?></h5>
                        <p class="small text-muted flex-grow-1"><?= e(mb_strimwidth($c['description'], 0, 110, '...')) ?></p>
                        <div class="small text-muted d-flex justify-content-between border-top pt-2 mb-3">
                            <span><i class="fa-solid fa-circle-play text-primary me-1"></i><?= (int) $c['lesson_count'] ?> Lessons</span>
                            <span><i class="fa-solid fa-file-pen text-info me-1"></i><?= (int) $c['assignment_count'] ?> Assignments</span>
                        </div>
                        <a href="<?= e(base_url('courses/view.php?id=' . $cid)) ?>" class="btn btn-primary w-100">
                            <i class="fa-solid fa-arrow-right me-1"></i> Enter Course
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
