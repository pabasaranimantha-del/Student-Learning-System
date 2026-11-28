<?php
declare(strict_types=1);

/**
 * Student: View Lessons from Enrolled Courses
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('student');
$pdo = get_db();
$sid = (int) $user['id'];

$cStmt = $pdo->prepare("
    SELECT c.id, c.course_code, c.course_name
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    WHERE e.student_id = ? AND e.status = 'enrolled'
    ORDER BY c.course_name ASC
");
$cStmt->execute([$sid]);
$myCourses = $cStmt->fetchAll();

$courseFilter = (int) ($_GET['course_id'] ?? 0);
$where = "e.student_id = ? AND e.status = 'enrolled'";
$params = [$sid];
if ($courseFilter > 0) {
    $where .= ' AND c.id = ?';
    $params[] = $courseFilter;
}

$lStmt = $pdo->prepare("
    SELECT l.*, c.course_code, c.course_name
    FROM lessons l
    JOIN courses c ON l.course_id = c.id
    JOIN enrollments e ON e.course_id = c.id
    WHERE {$where}
    ORDER BY c.course_name ASC, l.lesson_order ASC
");
$lStmt->execute($params);
$lessons = $lStmt->fetchAll();

$pageTitle = 'My Course Lessons';
$activeNav = 'lessons';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-lms p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <form method="get" style="max-width:360px; width:100%;">
        <select name="course_id" class="form-select" onchange="this.form.submit()">
            <option value="0">All Enrolled Courses</option>
            <?php foreach ($myCourses as $mc): ?>
                <option value="<?= (int) $mc['id'] ?>" <?= $courseFilter === (int) $mc['id'] ? 'selected' : '' ?>>
                    <?= e($mc['course_code']) ?> - <?= e($mc['course_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <span class="text-muted small">Total Lessons: <strong><?= count($lessons) ?></strong></span>
</div>

<?php if (empty($lessons)): ?>
    <div class="card-lms empty-state">
        <i class="fa-solid fa-circle-play"></i>
        <h5>No lessons available</h5>
        <p class="mb-0">Enroll in a course or wait for your instructor to upload lessons.</p>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($lessons as $l): ?>
            <?php $lid = (int) $l['id']; ?>
            <div class="col-md-6">
                <div class="card-lms p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-primary-subtle text-primary"><?= e($l['course_code']) ?> &bull; Lesson <?= (int) $l['lesson_order'] ?></span>
                        <div class="d-flex gap-1">
                            <?php if ($l['video_url']): ?>
                                <span class="badge bg-info-subtle text-info"><i class="fa-solid fa-video me-1"></i>Video</span>
                            <?php endif; ?>
                            <?php if ($l['pdf_file']): ?>
                                <span class="badge bg-danger-subtle text-danger"><i class="fa-solid fa-file-pdf me-1"></i>PDF</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <h6 class="fw-bold mb-2"><?= e($l['title']) ?></h6>
                    <p class="small text-muted flex-grow-1"><?= e(mb_strimwidth((string) $l['description'], 0, 120, '...')) ?></p>
                    <div class="d-flex gap-2 pt-2 border-top">
                        <a href="<?= e(base_url('lessons/view.php?id=' . $lid)) ?>" class="btn btn-sm btn-primary flex-grow-1">
                            <i class="fa-solid fa-play me-1"></i> Watch / View Lesson
                        </a>
                        <?php if ($l['pdf_file']): ?>
                            <a href="<?= e(base_url('lessons/download.php?id=' . $lid)) ?>" class="btn btn-sm btn-outline-danger">
                                <i class="fa-solid fa-download me-1"></i> PDF
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
