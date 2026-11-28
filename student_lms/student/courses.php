<?php
declare(strict_types=1);

/**
 * Student: Browse Available Courses & Enroll
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('student');
$pdo = get_db();
$sid = (int) $user['id'];

$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$where = "c.status = 'active'";
$params = [];
if ($search !== '') {
    $where .= " AND (c.course_name LIKE ? OR c.course_code LIKE ? OR u.full_name LIKE ?)";
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM courses c JOIN users u ON c.teacher_id = u.id WHERE {$where}");
$countStmt->execute($params);
$pagination = paginate((int) $countStmt->fetchColumn(), 9, $page);

$sql = "
    SELECT c.*, u.full_name AS teacher_name,
           (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count,
           (SELECT COUNT(*) FROM enrollments e2 WHERE e2.course_id = c.id AND e2.status = 'enrolled') AS student_count,
           e.id AS enrollment_id, e.status AS enrollment_status
    FROM courses c
    JOIN users u ON c.teacher_id = u.id
    LEFT JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
    WHERE {$where}
    ORDER BY c.created_at DESC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
";
$stmt = $pdo->prepare($sql);
$stmt->execute(array_merge([$sid], $params));
$courses = $stmt->fetchAll();

$pageTitle = 'Browse Available Courses';
$activeNav = 'courses';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-lms p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <form method="get" class="d-flex gap-2" style="max-width:400px; width:100%;">
        <input type="text" name="q" class="form-control" placeholder="Search courses or teachers..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
        <?php if ($search !== ''): ?>
            <a href="<?= e(base_url('student/courses.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>
    <a href="<?= e(base_url('student/my_courses.php')) ?>" class="btn btn-outline-primary">
        <i class="fa-solid fa-book-open-reader me-1"></i> My Enrolled Courses
    </a>
</div>

<?php if (empty($courses)): ?>
    <div class="card-lms empty-state"><i class="fa-solid fa-compass"></i><h5>No courses found</h5><p>Try a different search keyword.</p></div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($courses as $c): ?>
            <?php
            $cid = (int) $c['id'];
            $isEnrolled = $c['enrollment_status'] === 'enrolled';
            ?>
            <div class="col-md-6 col-xl-4">
                <div class="course-card h-100 d-flex flex-column">
                    <img src="<?= e(course_image_url($c['course_image'])) ?>" class="course-card-img" alt="">
                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-primary-subtle text-primary"><?= e($c['course_code']) ?></span>
                            <small class="text-muted"><i class="fa-regular fa-clock me-1"></i><?= e($c['duration']) ?></small>
                        </div>
                        <h5 class="fw-bold mb-2"><?= e($c['course_name']) ?></h5>
                        <p class="small text-muted flex-grow-1"><?= e(mb_strimwidth($c['description'], 0, 115, '...')) ?></p>
                        <div class="small text-muted d-flex justify-content-between border-top pt-2 mb-3">
                            <span><i class="fa-solid fa-chalkboard-user text-primary me-1"></i><?= e($c['teacher_name']) ?></span>
                            <span><i class="fa-solid fa-circle-play text-info me-1"></i><?= (int) $c['lesson_count'] ?> Lessons</span>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="<?= e(base_url('courses/view.php?id=' . $cid)) ?>" class="btn btn-outline-primary flex-grow-1">Details</a>
                            <?php if ($isEnrolled): ?>
                                <a href="<?= e(base_url('courses/view.php?id=' . $cid)) ?>" class="btn btn-success"><i class="fa-solid fa-check me-1"></i>Enrolled</a>
                            <?php else: ?>
                                <form method="post" action="<?= e(base_url('courses/enroll.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="course_id" value="<?= $cid ?>">
                                    <input type="hidden" name="action" value="enroll">
                                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i>Enroll</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($pagination['total_pages'] > 1): ?>
        <div class="mt-4 d-flex justify-content-end"><?= render_pagination($pagination, 'student/courses.php', $search !== '' ? ['q' => $search] : []) ?></div>
    <?php endif; ?>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
