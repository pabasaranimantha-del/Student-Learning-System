<?php
declare(strict_types=1);

/**
 * Student LMS Home Page (Phase 01 & 02)
 */
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();
$user = current_user();

// Real statistics from database
$stats = [
    'students'    => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
    'teachers'    => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn(),
    'courses'     => (int) $pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'active'")->fetchColumn(),
    'assignments' => (int) $pdo->query("SELECT COUNT(*) FROM assignments")->fetchColumn(),
];

// Featured active courses
$search = trim((string) ($_GET['q'] ?? ''));
if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT c.*, u.full_name AS teacher_name,
               (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS student_count,
               (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count
        FROM courses c
        JOIN users u ON c.teacher_id = u.id
        WHERE c.status = 'active' AND (c.course_name LIKE ? OR c.course_code LIKE ? OR c.description LIKE ?)
        ORDER BY c.created_at DESC LIMIT 9
    ");
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like, $like]);
    $courses = $stmt->fetchAll();
} else {
    $courses = $pdo->query("
        SELECT c.*, u.full_name AS teacher_name,
               (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS student_count,
               (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count
        FROM courses c
        JOIN users u ON c.teacher_id = u.id
        WHERE c.status = 'active'
        ORDER BY c.created_at DESC LIMIT 6
    ")->fetchAll();
}

$pageTitle = 'Home';
$layoutMode = 'public';
include __DIR__ . '/includes/header.php';
?>

<nav class="navbar navbar-expand-lg navbar-lms sticky-top">
    <div class="container py-1">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-primary" href="<?= e(base_url('index.php')) ?>">
            <span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span>
            <span>Student LMS</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                <li class="nav-item"><a class="nav-link fw-medium" href="#courses">Courses</a></li>
                <li class="nav-item"><a class="nav-link fw-medium" href="#features">Features</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($user): ?>
                    <a href="<?= e(base_url(dashboard_path_for_role($user['role']))) ?>" class="btn btn-primary">
                        <i class="fa-solid fa-gauge-high me-1"></i> Go to Dashboard
                    </a>
                    <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-outline-secondary">Logout</a>
                <?php else: ?>
                    <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline-primary px-3">Login</a>
                    <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary px-3">Student Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<div class="container mt-3">
    <?php display_flash(); ?>
</div>

<section class="hero-section py-5">
    <div class="container py-4 position-relative" style="z-index:2;">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-white text-primary fw-semibold px-3 py-2 rounded-pill mb-3">
                    <i class="fa-solid fa-sparkles me-1"></i> Complete Student Learning Management System
                </span>
                <h1 class="display-5 fw-bold mb-3">Learn Smarter, Teach Better, Manage Everything in One Place.</h1>
                <p class="lead text-white-50 mb-4">
                    Access interactive video lessons, downloadable PDF materials, online assignment submissions, instant teacher grading, and real-time announcements.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <?php if ($user): ?>
                        <a href="<?= e(base_url(dashboard_path_for_role($user['role']))) ?>" class="btn btn-light btn-lg text-primary fw-semibold px-4">
                            <i class="fa-solid fa-arrow-right me-2"></i>Open My Portal
                        </a>
                    <?php else: ?>
                        <a href="<?= e(base_url('register.php')) ?>" class="btn btn-light btn-lg text-primary fw-semibold px-4">
                            <i class="fa-solid fa-user-plus me-2"></i>Join as Student
                        </a>
                        <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline-light btn-lg px-4">
                            <i class="fa-solid fa-right-to-bracket me-2"></i>Portal Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-glass-card p-4">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-chart-line me-2"></i>Live Platform Overview</h5>
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="bg-white text-dark rounded-3 p-3">
                                <div class="text-muted small">Active Courses</div>
                                <div class="fs-3 fw-bold text-primary"><?= $stats['courses'] ?></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-white text-dark rounded-3 p-3">
                                <div class="text-muted small">Students</div>
                                <div class="fs-3 fw-bold text-primary"><?= $stats['students'] ?></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-white text-dark rounded-3 p-3">
                                <div class="text-muted small">Teachers</div>
                                <div class="fs-3 fw-bold text-primary"><?= $stats['teachers'] ?></div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-white text-dark rounded-3 p-3">
                                <div class="text-muted small">Assignments</div>
                                <div class="fs-3 fw-bold text-primary"><?= $stats['assignments'] ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="courses" class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h2 class="fw-bold mb-1">Available Courses</h2>
                <p class="text-muted mb-0">Explore active courses offered by our instructors.</p>
            </div>
            <form method="get" action="<?= e(base_url('index.php')) ?>#courses" class="d-flex gap-2" style="max-width:340px; width:100%;">
                <input type="text" name="q" class="form-control" placeholder="Search courses..." value="<?= e($search) ?>">
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
        </div>

        <?php if (empty($courses)): ?>
            <div class="card-lms empty-state">
                <i class="fa-solid fa-book-open"></i>
                <h5>No courses found</h5>
                <p class="mb-0">Try another search keyword or check back soon.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($courses as $course): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="course-card h-100 d-flex flex-column">
                            <img src="<?= e(course_image_url($course['course_image'])) ?>" alt="<?= e($course['course_name']) ?>" class="course-card-img">
                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-primary-subtle text-primary"><?= e($course['course_code']) ?></span>
                                    <small class="text-muted"><i class="fa-regular fa-clock me-1"></i><?= e($course['duration']) ?></small>
                                </div>
                                <h5 class="fw-bold mb-2"><?= e($course['course_name']) ?></h5>
                                <p class="text-muted small flex-grow-1"><?= e(mb_strimwidth($course['description'], 0, 120, '...')) ?></p>
                                <div class="d-flex justify-content-between align-items-center pt-3 border-top small text-muted mb-3">
                                    <span><i class="fa-solid fa-chalkboard-user me-1 text-primary"></i><?= e($course['teacher_name']) ?></span>
                                    <span><i class="fa-solid fa-circle-play me-1 text-primary"></i><?= (int) $course['lesson_count'] ?> Lessons</span>
                                </div>
                                <a href="<?= e(base_url('courses/view.php?id=' . (int) $course['id'])) ?>" class="btn btn-outline-primary w-100">
                                    View Course <i class="fa-solid fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section id="features" class="py-5 bg-white border-top">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Built for Every Role</h2>
            <p class="text-muted">Dedicated dashboards for Administrators, Teachers, and Students.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card-lms p-4 h-100">
                    <div class="stat-icon bg-primary-subtle text-primary mb-3"><i class="fa-solid fa-user-shield"></i></div>
                    <h5 class="fw-bold">Admin Control Panel</h5>
                    <p class="text-muted small mb-0">Manage students, teachers, courses, lessons, assignments, announcements, and academic reports from one unified interface.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-lms p-4 h-100">
                    <div class="stat-icon bg-info-subtle text-info mb-3"><i class="fa-solid fa-chalkboard-user"></i></div>
                    <h5 class="fw-bold">Teacher Workspace</h5>
                    <p class="text-muted small mb-0">Create courses, upload PDF notes, embed video lectures, publish assignments, grade submissions, and give personalized feedback.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-lms p-4 h-100">
                    <div class="stat-icon bg-success-subtle text-success mb-3"><i class="fa-solid fa-user-graduate"></i></div>
                    <h5 class="fw-bold">Student Portal</h5>
                    <p class="text-muted small mb-0">Enroll in courses, watch lessons, download PDF study guides, upload assignment files, and track marks and teacher feedback.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="bg-dark text-white-50 py-4 mt-auto">
    <div class="container d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small">
        <div>&copy; <?= date('Y') ?> Student LMS. All rights reserved.</div>
        <div>Core PHP &bull; MySQL &bull; Bootstrap 5</div>
    </div>
</footer>

<?php include __DIR__ . '/includes/footer.php'; ?>
