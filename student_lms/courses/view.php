<?php
declare(strict_types=1);

/**
 * Course Detail Page (Overview, Enrollment, Lessons, Assignments)
 */
require_once dirname(__DIR__) . '/includes/auth.php';

$pdo = get_db();
$user = current_user();
$courseId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT c.*, u.full_name AS teacher_name, u.bio AS teacher_bio, u.profile_image AS teacher_avatar,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS student_count
    FROM courses c
    JOIN users u ON c.teacher_id = u.id
    WHERE c.id = ? LIMIT 1
");
$stmt->execute([$courseId]);
$course = $stmt->fetch();

if (!$course) {
    set_flash('danger', 'Course not found.');
    redirect('index.php');
}

$isEnrolled = false;
$canAccessContent = false;

if ($user) {
    if ($user['role'] === 'admin' || ((int) $course['teacher_id'] === (int) $user['id'])) {
        $canAccessContent = true;
    } elseif ($user['role'] === 'student') {
        $eStmt = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? AND status = 'enrolled' LIMIT 1");
        $eStmt->execute([(int) $user['id'], $courseId]);
        if ($eStmt->fetch()) {
            $isEnrolled = true;
            $canAccessContent = true;
        }
    }
}

$lStmt = $pdo->prepare('SELECT * FROM lessons WHERE course_id = ? ORDER BY lesson_order ASC, id ASC');
$lStmt->execute([$courseId]);
$lessons = $lStmt->fetchAll();

$aStmt = $pdo->prepare('SELECT * FROM assignments WHERE course_id = ? ORDER BY due_date ASC');
$aStmt->execute([$courseId]);
$assignments = $aStmt->fetchAll();

$pageTitle = $course['course_name'];
$activeNav = $user && $user['role'] === 'student' ? 'my_courses' : 'courses';
$layoutMode = $user ? 'dashboard' : 'public';
include dirname(__DIR__) . '/includes/header.php';
?>

<?php if (!$user): ?>
<nav class="navbar navbar-lms border-bottom mb-4">
    <div class="container py-1 d-flex justify-content-between align-items-center">
        <a class="navbar-brand fw-bold text-primary d-flex align-items-center gap-2" href="<?= e(base_url('index.php')) ?>">
            <span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span> Student LMS
        </a>
        <div class="d-flex gap-2">
            <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline-primary btn-sm">Login</a>
            <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary btn-sm">Register</a>
        </div>
    </div>
</nav>
<div class="container pb-5">
    <?php display_flash(); ?>
<?php endif; ?>

<div class="card-lms overflow-hidden mb-4">
    <div class="row g-0">
        <div class="col-lg-4">
            <img src="<?= e(course_image_url($course['course_image'])) ?>" alt="<?= e($course['course_name']) ?>" class="w-100 h-100" style="object-fit:cover; min-height:220px;">
        </div>
        <div class="col-lg-8 p-4 d-flex flex-column">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <span class="badge bg-primary-subtle text-primary"><?= e($course['course_code']) ?></span>
                <span class="badge <?= $course['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> text-capitalize"><?= e($course['status']) ?></span>
            </div>
            <h3 class="fw-bold mb-2"><?= e($course['course_name']) ?></h3>
            <p class="text-muted flex-grow-1"><?= nl2br(e($course['description'])) ?></p>

            <div class="d-flex flex-wrap gap-4 small text-muted border-top pt-3 mb-3">
                <span><i class="fa-solid fa-chalkboard-user text-primary me-1"></i>Instructor: <strong><?= e($course['teacher_name']) ?></strong></span>
                <span><i class="fa-regular fa-clock text-primary me-1"></i>Duration: <strong><?= e($course['duration']) ?></strong></span>
                <span><i class="fa-solid fa-users text-primary me-1"></i>Enrolled: <strong><?= (int) $course['student_count'] ?></strong></span>
                <span><i class="fa-solid fa-circle-play text-primary me-1"></i>Lessons: <strong><?= count($lessons) ?></strong></span>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <?php if (!$user): ?>
                    <a href="<?= e(base_url('login.php?role=student')) ?>" class="btn btn-primary">
                        <i class="fa-solid fa-right-to-bracket me-1"></i> Login to Enroll
                    </a>
                <?php elseif ($user['role'] === 'student'): ?>
                    <?php if ($isEnrolled): ?>
                        <span class="btn btn-success disabled"><i class="fa-solid fa-check me-1"></i>Enrolled</span>
                    <?php elseif ($course['status'] === 'active'): ?>
                        <form method="post" action="<?= e(base_url('courses/enroll.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="course_id" value="<?= $courseId ?>">
                            <input type="hidden" name="action" value="enroll">
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i>Enroll in This Course</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-lms p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-circle-play text-primary me-2"></i>Course Lessons (<?= count($lessons) ?>)</h5>
            <?php if (empty($lessons)): ?>
                <p class="text-muted small mb-0">No lessons have been uploaded for this course yet.</p>
            <?php elseif (!$canAccessContent): ?>
                <div class="alert alert-info small mb-0">
                    <i class="fa-solid fa-lock me-1"></i> Enroll in this course to watch video lectures and download PDF materials.
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($lessons as $l): ?>
                        <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center gap-3">
                            <div>
                                <div class="fw-semibold">
                                    <span class="badge bg-light text-dark border me-2"><?= (int) $l['lesson_order'] ?></span>
                                    <?= e($l['title']) ?>
                                </div>
                                <?php if ($l['description']): ?>
                                    <small class="text-muted d-block mt-1"><?= e(mb_strimwidth($l['description'], 0, 95, '...')) ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex gap-2 flex-shrink-0">
                                <?php if ($l['pdf_file']): ?>
                                    <a href="<?= e(base_url('lessons/download.php?id=' . (int) $l['id'])) ?>" class="btn btn-sm btn-outline-danger" title="Download PDF">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="<?= e(base_url('lessons/view.php?id=' . (int) $l['id'])) ?>" class="btn btn-sm btn-primary">
                                    Open
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-lms p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-file-pen text-primary me-2"></i>Assignments (<?= count($assignments) ?>)</h5>
            <?php if (empty($assignments)): ?>
                <p class="text-muted small mb-0">No assignments posted for this course yet.</p>
            <?php elseif (!$canAccessContent): ?>
                <div class="alert alert-info small mb-0">
                    <i class="fa-solid fa-lock me-1"></i> Enroll in this course to view and submit assignments.
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($assignments as $a): ?>
                        <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold small"><?= e($a['title']) ?></div>
                                <small class="text-muted">Due: <?= e(format_datetime($a['due_date'], 'M d, Y h:i A')) ?></small>
                            </div>
                            <a href="<?= e(base_url('assignments/view.php?id=' . (int) $a['id'])) ?>" class="btn btn-sm btn-outline-primary">View</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!$user): ?>
</div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
