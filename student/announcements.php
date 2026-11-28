<?php
declare(strict_types=1);

/**
 * Student: View Announcements
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('student');
$pdo = get_db();
$sid = (int) $user['id'];

$stmt = $pdo->prepare("
    SELECT a.*, u.full_name AS author_name, c.course_code, c.course_name
    FROM announcements a
    JOIN users u ON a.created_by = u.id
    LEFT JOIN courses c ON a.course_id = c.id
    WHERE a.target_role IN ('all', 'student')
      AND (a.course_id IS NULL OR a.course_id IN (SELECT course_id FROM enrollments WHERE student_id = ? AND status = 'enrolled'))
    ORDER BY a.created_at DESC
");
$stmt->execute([$sid]);
$announcements = $stmt->fetchAll();

$pageTitle = 'Announcements';
$activeNav = 'announcements';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<?php if (empty($announcements)): ?>
    <div class="card-lms empty-state"><i class="fa-solid fa-bullhorn"></i><h5>No announcements right now</h5></div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($announcements as $ann): ?>
            <div class="col-md-6">
                <div class="card-lms p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="fw-bold mb-0"><?= e($ann['title']) ?></h6>
                        <?php if ($ann['course_code']): ?>
                            <span class="badge bg-info-subtle text-info"><?= e($ann['course_code']) ?></span>
                        <?php else: ?>
                            <span class="badge bg-primary-subtle text-primary">General</span>
                        <?php endif; ?>
                    </div>
                    <p class="small text-muted flex-grow-1"><?= nl2br(e($ann['message'])) ?></p>
                    <small class="text-muted border-top pt-2">
                        Posted by <?= e($ann['author_name']) ?> &bull; <?= e(format_datetime($ann['created_at'])) ?>
                    </small>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
