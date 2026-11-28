<?php
declare(strict_types=1);

/**
 * Admin: Manage Courses
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$teachersList = $pdo->query("SELECT id, full_name FROM users WHERE role = 'teacher' ORDER BY full_name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add' || $action === 'edit') {
        $id          = (int) ($_POST['id'] ?? 0);
        $courseCode  = strtoupper(trim((string) ($_POST['course_code'] ?? '')));
        $courseName  = trim((string) ($_POST['course_name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $teacherId   = (int) ($_POST['teacher_id'] ?? 0);
        $duration    = trim((string) ($_POST['duration'] ?? ''));
        $status      = in_array($_POST['status'] ?? '', ['active', 'inactive', 'draft'], true) ? $_POST['status'] : 'active';

        if ($courseCode === '' || $courseName === '' || $description === '' || $teacherId <= 0 || $duration === '') {
            set_flash('danger', 'All required course fields must be filled.');
            redirect('admin/courses.php');
        }

        // Duplicate code check
        $chk = $pdo->prepare('SELECT id FROM courses WHERE course_code = ? AND id != ?');
        $chk->execute([$courseCode, $action === 'edit' ? $id : 0]);
        if ($chk->fetch()) {
            set_flash('danger', 'Course code already exists.');
            redirect('admin/courses.php');
        }

        $courseImage = null;
        if ($action === 'edit') {
            $old = $pdo->prepare('SELECT course_image FROM courses WHERE id = ?');
            $old->execute([$id]);
            $courseImage = $old->fetchColumn() ?: null;
        }

        if (!empty($_FILES['course_image']['name'])) {
            $upload = handle_file_upload(
                $_FILES['course_image'],
                'courses',
                ['jpg', 'jpeg', 'png', 'webp'],
                ['image/jpeg', 'image/png', 'image/webp'],
                4194304
            );
            if (!$upload['success']) {
                set_flash('danger', $upload['error']);
                redirect('admin/courses.php');
            }
            if ($courseImage) {
                delete_uploaded_file($courseImage, 'courses');
            }
            $courseImage = $upload['filename'];
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT INTO courses (course_code, course_name, description, course_image, teacher_id, duration, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$courseCode, $courseName, $description, $courseImage, $teacherId, $duration, $status]);
            set_flash('success', 'Course created successfully.');
        } else {
            $stmt = $pdo->prepare('UPDATE courses SET course_code = ?, course_name = ?, description = ?, course_image = ?, teacher_id = ?, duration = ?, status = ? WHERE id = ?');
            $stmt->execute([$courseCode, $courseName, $description, $courseImage, $teacherId, $duration, $status, $id]);
            set_flash('success', 'Course updated successfully.');
        }
        redirect('admin/courses.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $old = $pdo->prepare('SELECT course_image FROM courses WHERE id = ?');
        $old->execute([$id]);
        $img = $old->fetchColumn();
        if ($img) {
            delete_uploaded_file($img, 'courses');
        }
        $pdo->prepare('DELETE FROM courses WHERE id = ?')->execute([$id]);
        set_flash('success', 'Course deleted successfully.');
        redirect('admin/courses.php');
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$where = '1=1';
$params = [];
if ($search !== '') {
    $where .= ' AND (c.course_name LIKE ? OR c.course_code LIKE ? OR u.full_name LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM courses c JOIN users u ON c.teacher_id = u.id WHERE {$where}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$pagination = paginate($totalRows, 10, $page);

$stmt = $pdo->prepare("
    SELECT c.*, u.full_name AS teacher_name,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS student_count,
           (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count
    FROM courses c
    JOIN users u ON c.teacher_id = u.id
    WHERE {$where}
    ORDER BY c.created_at DESC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$courses = $stmt->fetchAll();

$pageTitle = 'Manage Courses';
$activeNav = 'courses';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-lms p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <form method="get" class="d-flex gap-2" style="max-width:380px; width:100%;">
        <input type="text" name="q" class="form-control" placeholder="Search courses or teachers..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
        <?php if ($search !== ''): ?>
            <a href="<?= e(base_url('admin/courses.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
        <i class="fa-solid fa-plus me-1"></i> Create Course
    </button>
</div>

<div class="card-lms overflow-hidden">
    <div class="table-responsive">
        <table class="table table-lms mb-0">
            <thead>
                <tr>
                    <th>Course</th>
                    <th>Teacher</th>
                    <th>Duration</th>
                    <th>Lessons / Students</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($courses)): ?>
                    <tr><td colspan="6" class="empty-state"><i class="fa-solid fa-book-open d-block"></i>No courses found.</td></tr>
                <?php else: ?>
                    <?php foreach ($courses as $c): ?>
                        <?php $cid = (int) $c['id']; ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= e(course_image_url($c['course_image'])) ?>" alt="" class="rounded" style="width:56px;height:40px;object-fit:cover;">
                                    <div>
                                        <span class="badge bg-primary-subtle text-primary mb-1"><?= e($c['course_code']) ?></span>
                                        <div class="fw-semibold"><?= e($c['course_name']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($c['teacher_name']) ?></td>
                            <td><?= e($c['duration']) ?></td>
                            <td class="small">
                                <span class="me-2"><i class="fa-solid fa-circle-play text-primary me-1"></i><?= (int) $c['lesson_count'] ?></span>
                                <span><i class="fa-solid fa-users text-info me-1"></i><?= (int) $c['student_count'] ?></span>
                            </td>
                            <td>
                                <span class="badge <?= $c['status'] === 'active' ? 'bg-success-subtle text-success' : ($c['status'] === 'draft' ? 'bg-warning-subtle text-warning' : 'bg-secondary-subtle text-secondary') ?>">
                                    <?= e(ucfirst($c['status'])) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="<?= e(base_url('courses/view.php?id=' . $cid)) ?>" class="btn btn-sm btn-outline-info" title="View"><i class="fa-solid fa-eye"></i></a>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCourse<?= $cid ?>" title="Edit"><i class="fa-solid fa-pen"></i></button>
                                <form method="post" class="d-inline" data-confirm="Delete course <?= e($c['course_name']) ?>?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $cid ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="editCourse<?= $cid ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <form method="post" enctype="multipart/form-data" class="modal-content">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="id" value="<?= $cid ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Course</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label">Course Code *</label>
                                                <input type="text" name="course_code" class="form-control" value="<?= e($c['course_code']) ?>" required>
                                            </div>
                                            <div class="col-md-8">
                                                <label class="form-label">Course Name *</label>
                                                <input type="text" name="course_name" class="form-control" value="<?= e($c['course_name']) ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Assign Teacher *</label>
                                                <select name="teacher_id" class="form-select" required>
                                                    <?php foreach ($teachersList as $t): ?>
                                                        <option value="<?= (int) $t['id'] ?>" <?= (int) $t['id'] === (int) $c['teacher_id'] ? 'selected' : '' ?>><?= e($t['full_name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Duration *</label>
                                                <input type="text" name="duration" class="form-control" value="<?= e($c['duration']) ?>" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Status</label>
                                                <select name="status" class="form-select">
                                                    <option value="active" <?= $c['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                    <option value="draft" <?= $c['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                                                    <option value="inactive" <?= $c['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Description *</label>
                                                <textarea name="description" class="form-control" rows="3" required><?= e($c['description']) ?></textarea>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Course Image (Optional)</label>
                                                <input type="file" name="course_image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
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
        <div class="p-3 border-top bg-light d-flex justify-content-between align-items-center">
            <small class="text-muted">Page <?= $pagination['current_page'] ?> of <?= $pagination['total_pages'] ?></small>
            <?= render_pagination($pagination, 'admin/courses.php', $search !== '' ? ['q' => $search] : []) ?>
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="addCourseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title">Create New Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Course Code *</label>
                        <input type="text" name="course_code" class="form-control" placeholder="e.g. PHP202" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Course Name *</label>
                        <input type="text" name="course_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Assign Teacher *</label>
                        <select name="teacher_id" class="form-select" required>
                            <option value="">-- Select Teacher --</option>
                            <?php foreach ($teachersList as $t): ?>
                                <option value="<?= (int) $t['id'] ?>"><?= e($t['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Duration *</label>
                        <input type="text" name="duration" class="form-control" placeholder="e.g. 10 Weeks" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="draft">Draft</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description *</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Course Cover Image</label>
                        <input type="file" name="course_image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Course</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
