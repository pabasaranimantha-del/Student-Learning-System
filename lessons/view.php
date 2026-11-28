<?php
declare(strict_types=1);

/**
 * Lesson Viewer (Embedded Video Player, Description, PDF Download, Prev/Next)
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_login();
$pdo = get_db();

$lessonId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT l.*, c.course_code, c.course_name, c.teacher_id
    FROM lessons l
    JOIN courses c ON l.course_id = c.id
    WHERE l.id = ? LIMIT 1
");
$stmt->execute([$lessonId]);
$lesson = $stmt->fetch();

if (!$lesson) {
    set_flash('danger', 'Lesson not found.');
    redirect(dashboard_path_for_role($user['role']));
}

// Access check: Admin, owning Teacher, or Enrolled Student
$allowed = false;
if ($user['role'] === 'admin') {
    $allowed = true;
} elseif ($user['role'] === 'teacher' && (int) $lesson['teacher_id'] === (int) $user['id']) {
    $allowed = true;
} elseif ($user['role'] === 'student') {
    $chk = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? AND status = 'enrolled' LIMIT 1");
    $chk->execute([(int) $user['id'], (int) $lesson['course_id']]);
    $allowed = (bool) $chk->fetch();
}

if (!$allowed) {
    set_flash('danger', 'Please enroll in this course to access its lessons.');
    redirect('courses/view.php?id=' . (int) $lesson['course_id']);
}

// Fetch sibling lessons for navigation
$siblingsStmt = $pdo->prepare('SELECT id, title, lesson_order FROM lessons WHERE course_id = ? ORDER BY lesson_order ASC, id ASC');
$siblingsStmt->execute([(int) $lesson['course_id']]);
$siblings = $siblingsStmt->fetchAll();

$videoEmbed = parse_video_embed($lesson['video_url']);

$pageTitle = $lesson['title'];
$activeNav = 'lessons';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="<?= e(base_url('courses/view.php?id=' . (int) $lesson['course_id'])) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to <?= e($lesson['course_code']) ?>
    </a>
    <?php if ($lesson['pdf_file']): ?>
        <a href="<?= e(base_url('lessons/download.php?id=' . $lessonId)) ?>" class="btn btn-sm btn-danger">
            <i class="fa-solid fa-file-pdf me-1"></i> Download Lesson PDF
        </a>
    <?php endif; ?>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card-lms p-4">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="badge bg-primary-subtle text-primary"><?= e($lesson['course_code']) ?></span>
                <span class="badge bg-light text-dark border">Lesson <?= (int) $lesson['lesson_order'] ?></span>
            </div>
            <h4 class="fw-bold mb-3"><?= e($lesson['title']) ?></h4>

            <?php if ($videoEmbed): ?>
                <div class="mb-4">
                    <?php if ($videoEmbed['type'] === 'iframe'): ?>
                        <div class="ratio ratio-16x9 rounded-3 overflow-hidden border bg-dark">
                            <iframe src="<?= e($videoEmbed['src']) ?>" title="<?= e($lesson['title']) ?>" allowfullscreen></iframe>
                        </div>
                    <?php elseif ($videoEmbed['type'] === 'video'): ?>
                        <video class="w-100 rounded-3 border" controls>
                            <source src="<?= e($videoEmbed['src']) ?>">
                            Your browser does not support HTML5 video.
                        </video>
                    <?php else: ?>
                        <a href="<?= e($videoEmbed['src']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary">
                            <i class="fa-solid fa-up-right-from-square me-1"></i> Watch External Lesson Video
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <h6 class="fw-bold">Lesson Overview</h6>
            <p class="text-muted mb-0"><?= $lesson['description'] ? nl2br(e($lesson['description'])) : 'No description provided.' ?></p>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-lms p-3">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-list-ol text-primary me-2"></i>Course Curriculum</h6>
            <div class="list-group list-group-flush">
                <?php foreach ($siblings as $sib): ?>
                    <?php $isCurrent = (int) $sib['id'] === $lessonId; ?>
                    <a href="<?= e(base_url('lessons/view.php?id=' . (int) $sib['id'])) ?>"
                       class="list-group-item list-group-item-action rounded mb-1 <?= $isCurrent ? 'active' : '' ?>">
                        <span class="me-1 fw-bold"><?= (int) $sib['lesson_order'] ?>.</span>
                        <?= e($sib['title']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
