<?php
declare(strict_types=1);

/**
 * Teacher: Announcements (Post to own courses + view admin announcements)
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();
$tid = (int) $user['id'];

$cStmt = $pdo->prepare('SELECT id, course_code, course_name FROM courses WHERE teacher_id = ? ORDER BY course_name ASC');
$cStmt->execute([$tid]);
$myCourses = $cStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add') {
        $title    = trim((string) ($_POST['title'] ?? ''));
        $message  = trim((string) ($_POST['message'] ?? ''));
        $courseId = (int) ($_POST['course_id'] ?? 0);

        $ownC = $pdo->prepare('SELECT id FROM courses WHERE id = ? AND teacher_id = ?');
        $ownC->execute([$courseId, $tid]);
        if (!$ownC->fetch()) {
            set_flash('danger', 'Please select one of your courses.');
            redirect('teacher/announcements.php');
        }
        if ($title === '' || $message === '') {
            set_flash('danger', 'Title and message are required.');
            redirect('teacher/announcements.php');
        }

        $stmt = $pdo->prepare('INSERT INTO announcements (title, message, target_role, course_id, created_by) VALUES (?, ?, "student", ?, ?)');
        $stmt->execute([$title, $message, $courseId, $tid]);
        set_flash('success', 'Course announcement posted.');
        redirect('teacher/announcements.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM announcements WHERE id = ? AND created_by = ?')->execute([$id, $tid]);
        set_flash('success', 'Announcement removed.');
        redirect('teacher/announcements.php');
    }
}

$stmt = $pdo->prepare("
    SELECT a.*, u.full_name AS author_name, c.course_code, c.course_name
    FROM announcements a
    JOIN users u ON a.created_by = u.id
    LEFT JOIN courses c ON a.course_id = c.id
    WHERE a.created_by = ? OR a.target_role IN ('all', 'teacher')
    ORDER BY a.created_at DESC
");
$stmt->execute([$tid]);
$announcements = $stmt->fetchAll();

$pageTitle = 'Announcements';
$activeNav = 'announcements';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0">Post announcements for students in your courses and view faculty notices.</p>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAnnModal" <?= empty($myCourses) ? 'disabled' : '' ?>>
        <i class="fa-solid fa-plus me-1"></i> Post Course Announcement
    </button>
</div>

<?php if (empty($announcements)): ?>
    <div class="card-lms empty-state"><i class="fa-solid fa-bullhorn"></i><h5>No announcements</h5></div>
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
                            <span class="badge bg-primary-subtle text-primary text-capitalize"><?= e($ann['target_role']) ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="small text-muted flex-grow-1"><?= nl2br(e($ann['message'])) ?></p>
                    <div class="d-flex justify-content-between align-items-center border-top pt-2 small text-muted">
                        <span>By <?= e($ann['author_name']) ?> &bull; <?= e(format_datetime($ann['created_at'])) ?></span>
                        <?php if ((int) $ann['created_by'] === $tid): ?>
                            <form method="post" data-confirm="Delete this announcement?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $ann['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="modal fade" id="addAnnModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title">Post Course Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Course *</label>
                    <select name="course_id" class="form-select" required>
                        <?php foreach ($myCourses as $mc): ?>
                            <option value="<?= (int) $mc['id'] ?>"><?= e($mc['course_code']) ?> - <?= e($mc['course_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="mb-0">
                    <label class="form-label">Message *</label>
                    <textarea name="message" class="form-control" rows="4" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Post</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
