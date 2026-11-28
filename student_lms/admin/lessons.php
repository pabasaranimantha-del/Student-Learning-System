<?php
declare(strict_types=1);

/**
 * Admin: Manage Lessons Across All Courses
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$coursesList = $pdo->query('SELECT id, course_code, course_name FROM courses ORDER BY course_name ASC')->fetchAll();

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

        if ($courseId <= 0 || $title === '') {
            set_flash('danger', 'Course and lesson title are required.');
            redirect('admin/lessons.php');
        }
        if ($videoUrl !== '' && !filter_var($videoUrl, FILTER_VALIDATE_URL)) {
            set_flash('danger', 'Please enter a valid Video URL.');
            redirect('admin/lessons.php');
        }

        $pdfFile = null;
        if ($action === 'edit') {
            $old = $pdo->prepare('SELECT pdf_file FROM lessons WHERE id = ?');
            $old->execute([$id]);
            $pdfFile = $old->fetchColumn() ?: null;
        }

        if (!empty($_FILES['pdf_file']['name'])) {
            $upload = handle_file_upload(
                $_FILES['pdf_file'],
                'lessons',
                ['pdf'],
                ['application/pdf'],
                15728640 // 15MB
            );
            if (!$upload['success']) {
                set_flash('danger', $upload['error']);
                redirect('admin/lessons.php');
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
        redirect('admin/lessons.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $old = $pdo->prepare('SELECT pdf_file FROM lessons WHERE id = ?');
        $old->execute([$id]);
        $pdf = $old->fetchColumn();
        if ($pdf) {
            delete_uploaded_file($pdf, 'lessons');
        }
        $pdo->prepare('DELETE FROM lessons WHERE id = ?')->execute([$id]);
        set_flash('success', 'Lesson deleted successfully.');
        redirect('admin/lessons.php');
    }
}

$courseFilter = (int) ($_GET['course_id'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$where = '1=1';
$params = [];
if ($courseFilter > 0) {
    $where .= ' AND l.course_id = ?';
    $params[] = $courseFilter;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM lessons l WHERE {$where}");
$countStmt->execute($params);
$pagination = paginate((int) $countStmt->fetchColumn(), 10, $page);

$stmt = $pdo->prepare("
    SELECT l.*, c.course_code, c.course_name
    FROM lessons l
    JOIN courses c ON l.course_id = c.id
    WHERE {$where}
    ORDER BY c.course_name ASC, l.lesson_order ASC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$lessons = $stmt->fetchAll();

$pageTitle = 'Manage Lessons';
$activeNav = 'lessons';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-lms p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <form method="get" class="d-flex gap-2" style="max-width:380px; width:100%;">
        <select name="course_id" class="form-select" onchange="this.form.submit()">
            <option value="0">All Courses</option>
            <?php foreach ($coursesList as $cl): ?>
                <option value="<?= (int) $cl['id'] ?>" <?= $courseFilter === (int) $cl['id'] ? 'selected' : '' ?>>
                    <?= e($cl['course_code']) ?> - <?= e($cl['course_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLessonModal">
        <i class="fa-solid fa-plus me-1"></i> Add Lesson
    </button>
</div>

<div class="card-lms overflow-hidden">
    <div class="table-responsive">
        <table class="table table-lms mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Lesson Title</th>
                    <th>Course</th>
                    <th>Materials</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($lessons)): ?>
                    <tr><td colspan="5" class="empty-state"><i class="fa-solid fa-circle-play d-block"></i>No lessons found.</td></tr>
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
                                    <a href="<?= e(base_url('lessons/download.php?id=' . $lid)) ?>" class="badge bg-danger-subtle text-danger text-decoration-none me-1">
                                        <i class="fa-solid fa-file-pdf me-1"></i>PDF
                                    </a>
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
                                                    <?php foreach ($coursesList as $cl): ?>
                                                        <option value="<?= (int) $cl['id'] ?>" <?= (int) $cl['id'] === (int) $l['course_id'] ? 'selected' : '' ?>>
                                                            <?= e($cl['course_code']) ?> - <?= e($cl['course_name']) ?>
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
                                                <label class="form-label">Upload PDF Material <small class="text-muted">(optional)</small></label>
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
    <?php if ($pagination['total_pages'] > 1): ?>
        <div class="p-3 border-top bg-light d-flex justify-content-end">
            <?= render_pagination($pagination, 'admin/lessons.php', $courseFilter > 0 ? ['course_id' => $courseFilter] : []) ?>
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="addLessonModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title">Add Lesson</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Course *</label>
                        <select name="course_id" class="form-select" required>
                            <option value="">-- Select Course --</option>
                            <?php foreach ($coursesList as $cl): ?>
                                <option value="<?= (int) $cl['id'] ?>"><?= e($cl['course_code']) ?> - <?= e($cl['course_name']) ?></option>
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
                        <label class="form-label">Upload PDF Material (Max 15MB)</label>
                        <input type="file" name="pdf_file" class="form-control" accept=".pdf">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Lesson</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
