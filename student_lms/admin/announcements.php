<?php
declare(strict_types=1);

/**
 * Admin: Manage Announcements
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$coursesList = $pdo->query('SELECT id, course_code, course_name FROM courses ORDER BY course_name ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add' || $action === 'edit') {
        $id         = (int) ($_POST['id'] ?? 0);
        $title      = trim((string) ($_POST['title'] ?? ''));
        $message    = trim((string) ($_POST['message'] ?? ''));
        $targetRole = in_array($_POST['target_role'] ?? '', ['all', 'student', 'teacher'], true) ? $_POST['target_role'] : 'all';
        $courseId   = (int) ($_POST['course_id'] ?? 0);
        $courseVal  = $courseId > 0 ? $courseId : null;

        if ($title === '' || $message === '') {
            set_flash('danger', 'Announcement title and message are required.');
            redirect('admin/announcements.php');
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT INTO announcements (title, message, target_role, course_id, created_by) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$title, $message, $targetRole, $courseVal, $user['id']]);
            set_flash('success', 'Announcement published.');
        } else {
            $stmt = $pdo->prepare('UPDATE announcements SET title = ?, message = ?, target_role = ?, course_id = ? WHERE id = ?');
            $stmt->execute([$title, $message, $targetRole, $courseVal, $id]);
            set_flash('success', 'Announcement updated.');
        }
        redirect('admin/announcements.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM announcements WHERE id = ?')->execute([$id]);
        set_flash('success', 'Announcement deleted.');
        redirect('admin/announcements.php');
    }
}

$announcements = $pdo->query("
    SELECT a.*, u.full_name AS author_name, c.course_code
    FROM announcements a
    JOIN users u ON a.created_by = u.id
    LEFT JOIN courses c ON a.course_id = c.id
    ORDER BY a.created_at DESC
")->fetchAll();

$pageTitle = 'Manage Announcements';
$activeNav = 'announcements';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0">Broadcast updates to students, teachers, or everyone.</p>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAnnouncementModal">
        <i class="fa-solid fa-plus me-1"></i> Post Announcement
    </button>
</div>

<?php if (empty($announcements)): ?>
    <div class="card-lms empty-state"><i class="fa-solid fa-bullhorn"></i><h5>No announcements yet</h5></div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($announcements as $ann): ?>
            <?php $aid = (int) $ann['id']; ?>
            <div class="col-md-6">
                <div class="card-lms p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="fw-bold mb-0"><?= e($ann['title']) ?></h6>
                        <div class="d-flex gap-1">
                            <span class="badge bg-primary-subtle text-primary text-capitalize"><?= e($ann['target_role']) ?></span>
                            <?php if ($ann['course_code']): ?>
                                <span class="badge bg-info-subtle text-info"><?= e($ann['course_code']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <p class="text-muted small flex-grow-1"><?= nl2br(e($ann['message'])) ?></p>
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top small text-muted">
                        <span>By <?= e($ann['author_name']) ?> &bull; <?= e(format_datetime($ann['created_at'])) ?></span>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editAnn<?= $aid ?>"><i class="fa-solid fa-pen"></i></button>
                            <form method="post" class="d-inline" data-confirm="Delete this announcement?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $aid ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="editAnn<?= $aid ?>" tabindex="-1">
                <div class="modal-dialog">
                    <form method="post" class="modal-content">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?= $aid ?>">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Announcement</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Title *</label>
                                <input type="text" name="title" class="form-control" value="<?= e($ann['title']) ?>" required>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label class="form-label">Target Audience</label>
                                    <select name="target_role" class="form-select">
                                        <option value="all" <?= $ann['target_role'] === 'all' ? 'selected' : '' ?>>All Users</option>
                                        <option value="student" <?= $ann['target_role'] === 'student' ? 'selected' : '' ?>>Students</option>
                                        <option value="teacher" <?= $ann['target_role'] === 'teacher' ? 'selected' : '' ?>>Teachers</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Course (Optional)</label>
                                    <select name="course_id" class="form-select">
                                        <option value="0">General</option>
                                        <?php foreach ($coursesList as $cl): ?>
                                            <option value="<?= (int) $cl['id'] ?>" <?= (int) ($ann['course_id'] ?? 0) === (int) $cl['id'] ? 'selected' : '' ?>><?= e($cl['course_code']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-0">
                                <label class="form-label">Message *</label>
                                <textarea name="message" class="form-control" rows="4" required><?= e($ann['message']) ?></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="modal fade" id="addAnnouncementModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title">Post Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label">Target Audience</label>
                        <select name="target_role" class="form-select">
                            <option value="all">All Users</option>
                            <option value="student">Students</option>
                            <option value="teacher">Teachers</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Course (Optional)</label>
                        <select name="course_id" class="form-select">
                            <option value="0">General</option>
                            <?php foreach ($coursesList as $cl): ?>
                                <option value="<?= (int) $cl['id'] ?>"><?= e($cl['course_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label">Message *</label>
                    <textarea name="message" class="form-control" rows="4" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Publish</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
