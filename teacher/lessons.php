<?php
declare(strict_types=1);

/**
 * Teacher: Manage Lessons (Upload PDF & Video Links)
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

    if ($action === 'add' || $action === 'edit') {
        $id          = (int) ($_POST['id'] ?? 0);
        $courseId    = (int) ($_POST['course_id'] ?? 0);
        $title       = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $videoUrl    = trim((string) ($_POST['video_url'] ?? ''));
        $order       = max(1, (int) ($_POST['lesson_order'] ?? 1));

        // Verify ownership of selected course
        $ownC = $pdo->prepare('SELECT id FROM courses WHERE id = ? AND teacher_id = ?');
        $ownC->execute([$courseId, $tid]);
        if (!$ownC->fetch()) {
            set_flash('danger', 'Invalid course selection.');
            redirect('teacher/lessons.php');
        }

        if ($title === '') {
            set_flash('danger', 'Lesson title is required.');
            redirect('teacher/lessons.php');
        }
        if ($videoUrl !== '' && !filter_var($videoUrl, FILTER_VALIDATE_URL)) {
            set_flash('danger', 'Please provide a valid Video URL.');
            redirect('teacher/lessons.php');
        }

        $pdfFile = null;
        if ($action === 'edit') {
            $ownL = $pdo->prepare('SELECT l.pdf_file FROM lessons l JOIN courses c ON l.course_id = c.id WHERE l.id = ? AND c.teacher_id = ?');
            $ownL->execute([$id, $tid]);
            $row = $ownL->fetch();
            if (!$row) {
                set_flash('danger', 'Lesson not found.');
                redirect('teacher/lessons.php');
            }
            $pdfFile = $row['pdf_file'];
        }

        if (!empty($_FILES['pdf_file']['name'])) {
            $upload = handle_file_upload($_FILES['pdf_file'], 'lessons', ['pdf'], ['application/pdf'], 15728640);
            if (!$upload['success']) {
                set_flash('danger', $upload['error']);
                redirect('teacher/lessons.php');
            }
            if ($pdfFile) {
                delete_uploaded_file($pdfFile, 'lessons');
            }
            $pdfFile = $upload['filename'];
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT INTO lessons (course_id, title, description, pdf_file, video_url, lesson_order) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$courseId, $title, $description !== '' ? $description : null, $pdfFile, $videoUrl !== '' ? $videoUrl : null, $order]);
            set_flash('success', 'Lesson added successfully.');
        } else {
            $stmt = $pdo->prepare('UPDATE lessons SET course_id = ?, title = ?, description = ?, pdf_file = ?, video_url = ?, lesson_order = ? WHERE id = ?');
            $stmt->execute([$courseId, $title, $description !== '' ? $description : null, $pdfFile, $videoUrl !== '' ? $videoUrl : null, $order, $id]);
            set_flash('success', 'Lesson updated successfully.');
        }
        redirect('teacher/lessons.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $ownL = $pdo->prepare('SELECT l.pdf_file FROM lessons l JOIN courses c ON l.course_id = c.id WHERE l.id = ? AND c.teacher_id = ?');
        $ownL->execute([$id, $tid]);
        $row = $ownL->fetch();
        if ($row) {
            if ($row['pdf_file']) {
                delete_uploaded_file($row['pdf_file'], 'lessons');
            }
            $pdo->prepare('DELETE FROM lessons WHERE id = ?')->execute([$id]);
            set_flash('success', 'Lesson deleted.');
        }
        redirect('teacher/lessons.php');
    }
}

$courseFilter = (int) ($_GET['course_id'] ?? 0);
$where = 'c.teacher_id = ?';
$params = [$tid];
if ($courseFilter > 0) {
    $where .= ' AND l.course_id = ?';
    $params[] = $courseFilter;
}

$stmt = $pdo->prepare("
    SELECT l.*, c.course_code, c.course_name
    FROM lessons l
    JOIN courses c ON l.course_id = c.id
    WHERE {$where}
    ORDER BY c.course_name ASC, l.lesson_order ASC
");
$stmt->execute($params);
$lessons = $stmt->fetchAll();

$pageTitle = 'Manage Lessons';
$activeNav = 'lessons';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-lms p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <form method="get" style="max-width:340px; width:100%;">
        <select name="course_id" class="form-select" onchange="this.form.submit()">
            <option value="0">All My Courses</option>
            <?php foreach ($myCourses as $mc): ?>
                <option value="<?= (int) $mc['id'] ?>" <?= $courseFilter === (int) $mc['id'] ? 'selected' : '' ?>>
                    <?= e($mc['course_code']) ?> - <?= e($mc['course_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLessonModal" <?= empty($myCourses) ? 'disabled' : '' ?>>
        <i class="fa-solid fa-plus me-1"></i> Add Lesson
    </button>
</div>

<div class="card-lms overflow-hidden">
    <div class="table-responsive">
        <table class="table table-lms mb-0">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Lesson Title</th>
                    <th>Course</th>
                    <th>Resources</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($lessons)): ?>
                    <tr><td colspan="5" class="empty-state"><i class="fa-solid fa-circle-play d-block"></i>No lessons created yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($lessons as $l): ?>
                        <?php $lid = (int) $l['id']; ?>
                        <tr>
                            <td><span class="badge bg-light text-dark border"><?= (int) $l['lesson_order'] ?></span></td>
                            <td>
                                <div class="fw-semibold"><?= e($l['title']) ?></div>
                                <small class="text-muted"><?= e(mb_strimwidth((string) $l['description'], 0, 70, '...')) ?></small>
                            </td>
                            <td><span class="badge bg-primary-subtle text-primary"><?= e($l['course_code']) ?></span></td>
                            <td class="small">
                                <?php if ($l['pdf_file']): ?>
                                    <a href="<?= e(base_url('lessons/download.php?id=' . $lid)) ?>" class="badge bg-danger-subtle text-danger text-decoration-none me-1"><i class="fa-solid fa-file-pdf me-1"></i>PDF</a>
                                <?php endif; ?>
                                <?php if ($l['video_url']): ?>
                                    <span class="badge bg-info-subtle text-info"><i class="fa-solid fa-video me-1"></i>Video</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= e(base_url('lessons/view.php?id=' . $lid)) ?>" class="btn btn-sm btn-outline-info"><i class="fa-solid fa-eye"></i></a>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editLesson<?= $lid ?>"><i class="fa-solid fa-pen"></i></button>
                                <form method="post" class="d-inline" data-confirm="Delete lesson <?= e($l['title']) ?>?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $lid ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="editLesson<?= $lid ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <form method="post" enctype="multipart/form-data" class="modal-content">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="id" value="<?= $lid ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Lesson</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-8">
                                                <label class="form-label">Course *</label>
                                                <select name="course_id" class="form-select" required>
                                                    <?php foreach ($myCourses as $mc): ?>
                                                        <option value="<?= (int) $mc['id'] ?>" <?= (int) $mc['id'] === (int) $l['course_id'] ? 'selected' : '' ?>>
                                                            <?= e($mc['course_code']) ?> - <?= e($mc['course_name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Lesson Order</label>
                                                <input type="number" name="lesson_order" class="form-control" min="1" value="<?= (int) $l['lesson_order'] ?>">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Lesson Title *</label>
                                                <input type="text" name="title" class="form-control" value="<?= e($l['title']) ?>" required>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Description</label>
                                                <textarea name="description" class="form-control" rows="3"><?= e($l['description'] ?? '') ?></textarea>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Video URL (YouTube / Vimeo / MP4)</label>
                                                <input type="url" name="video_url" class="form-control" value="<?= e($l['video_url'] ?? '') ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Replace PDF Material (Optional)</label>
                                                <input type="file" name="pdf_file" class="form-control" accept=".pdf">
                                            </div>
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
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addLessonModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title">Add New Lesson</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Course *</label>
                        <select name="course_id" class="form-select" required>
                            <?php foreach ($myCourses as $mc): ?>
                                <option value="<?= (int) $mc['id'] ?>"><?= e($mc['course_code']) ?> - <?= e($mc['course_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Order</label>
                        <input type="number" name="lesson_order" class="form-control" min="1" value="1">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Lesson Title *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Video URL</label>
                        <input type="url" name="video_url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">PDF Learning Material (Max 15MB)</label>
                        <input type="file" name="pdf_file" class="form-control" accept=".pdf">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Publish Lesson</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
