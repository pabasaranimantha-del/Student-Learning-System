<?php
declare(strict_types=1);

/**
 * Teacher: Create, Edit, Delete Own Courses
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('teacher');
$pdo = get_db();
$tid = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add' || $action === 'edit') {
        $id          = (int) ($_POST['id'] ?? 0);
        $courseCode  = strtoupper(trim((string) ($_POST['course_code'] ?? '')));
        $courseName  = trim((string) ($_POST['course_name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $duration    = trim((string) ($_POST['duration'] ?? ''));
        $status      = in_array($_POST['status'] ?? '', ['active', 'inactive', 'draft'], true) ? $_POST['status'] : 'active';

        if ($courseCode === '' || $courseName === '' || $description === '' || $duration === '') {
            set_flash('danger', 'Please fill all required course fields.');
            redirect('teacher/courses.php');
        }

        $chk = $pdo->prepare('SELECT id FROM courses WHERE course_code = ? AND id != ?');
        $chk->execute([$courseCode, $action === 'edit' ? $id : 0]);
        if ($chk->fetch()) {
            set_flash('danger', 'Course code already exists.');
            redirect('teacher/courses.php');
        }

        $courseImage = null;
        if ($action === 'edit') {
            $own = $pdo->prepare('SELECT course_image FROM courses WHERE id = ? AND teacher_id = ?');
            $own->execute([$id, $tid]);
            $row = $own->fetch();
            if (!$row) {
                set_flash('danger', 'Course not found or access denied.');
                redirect('teacher/courses.php');
            }
            $courseImage = $row['course_image'];
        }

        if (!empty($_FILES['course_image']['name'])) {
            $upload = handle_file_upload($_FILES['course_image'], 'courses', ['jpg', 'jpeg', 'png', 'webp'], ['image/jpeg', 'image/png', 'image/webp'], 4194304);
            if (!$upload['success']) {
                set_flash('danger', $upload['error']);
                redirect('teacher/courses.php');
            }
            if ($courseImage) {
                delete_uploaded_file($courseImage, 'courses');
            }
            $courseImage = $upload['filename'];
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT INTO courses (course_code, course_name, description, course_image, teacher_id, duration, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$courseCode, $courseName, $description, $courseImage, $tid, $duration, $status]);
            set_flash('success', 'Course created successfully.');
        } else {
            $stmt = $pdo->prepare('UPDATE courses SET course_code = ?, course_name = ?, description = ?, course_image = ?, duration = ?, status = ? WHERE id = ? AND teacher_id = ?');
            $stmt->execute([$courseCode, $courseName, $description, $courseImage, $duration, $status, $id, $tid]);
            set_flash('success', 'Course updated successfully.');
        }
        redirect('teacher/courses.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $own = $pdo->prepare('SELECT course_image FROM courses WHERE id = ? AND teacher_id = ?');
        $own->execute([$id, $tid]);
        $img = $own->fetchColumn();
        if ($img) {
            delete_uploaded_file($img, 'courses');
        }
        $pdo->prepare('DELETE FROM courses WHERE id = ? AND teacher_id = ?')->execute([$id, $tid]);
        set_flash('success', 'Course deleted successfully.');
        redirect('teacher/courses.php');
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$where = 'c.teacher_id = ?';
$params = [$tid];
if ($search !== '') {
    $where .= ' AND (c.course_name LIKE ? OR c.course_code LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM courses c WHERE {$where}");
$countStmt->execute($params);
$pagination = paginate((int) $countStmt->fetchColumn(), 9, $page);

$stmt = $pdo->prepare("
    SELECT c.*,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS student_count,
           (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count
    FROM courses c
    WHERE {$where}
    ORDER BY c.created_at DESC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$courses = $stmt->fetchAll();

$pageTitle = 'My Courses';
$activeNav = 'courses';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-lms p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <form method="get" class="d-flex gap-2" style="max-width:360px; width:100%;">
        <input type="text" name="q" class="form-control" placeholder="Search my courses..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
    </form>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
        <i class="fa-solid fa-plus me-1"></i> Create Course
    </button>
</div>

<?php if (empty($courses)): ?>
    <div class="card-lms empty-state"><i class="fa-solid fa-book-open"></i><h5>No courses yet</h5><p>Click "Create Course" to publish your first course.</p></div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($courses as $c): ?>
            <?php $cid = (int) $c['id']; ?>
            <div class="col-md-6 col-xl-4">
                <div class="course-card h-100 d-flex flex-column">
                    <img src="<?= e(course_image_url($c['course_image'])) ?>" class="course-card-img" alt="">
                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-primary-subtle text-primary"><?= e($c['course_code']) ?></span>
                            <span class="badge <?= $c['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> text-capitalize"><?= e($c['status']) ?></span>
                        </div>
                        <h5 class="fw-bold mb-2"><?= e($c['course_name']) ?></h5>
                        <p class="small text-muted flex-grow-1"><?= e(mb_strimwidth($c['description'], 0, 110, '...')) ?></p>
                        <div class="small text-muted d-flex justify-content-between border-top pt-2 mb-3">
                            <span><i class="fa-solid fa-circle-play text-primary me-1"></i><?= (int) $c['lesson_count'] ?> Lessons</span>
                            <span><i class="fa-solid fa-users text-info me-1"></i><?= (int) $c['student_count'] ?> Students</span>
                            <span><i class="fa-regular fa-clock me-1"></i><?= e($c['duration']) ?></span>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="<?= e(base_url('courses/view.php?id=' . $cid)) ?>" class="btn btn-sm btn-outline-info flex-grow-1">Open</a>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCourse<?= $cid ?>"><i class="fa-solid fa-pen"></i></button>
                            <form method="post" data-confirm="Delete course <?= e($c['course_name']) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $cid ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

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
                                    <label class="form-label">Duration *</label>
                                    <input type="text" name="duration" class="form-control" value="<?= e($c['duration']) ?>" required>
                                </div>
                                <div class="col-md-6">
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
    </div>
    <?php if ($pagination['total_pages'] > 1): ?>
        <div class="mt-4 d-flex justify-content-end"><?= render_pagination($pagination, 'teacher/courses.php', $search !== '' ? ['q' => $search] : []) ?></div>
    <?php endif; ?>
<?php endif; ?>

<div class="modal fade" id="addCourseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title">Create Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Course Code *</label>
                        <input type="text" name="course_code" class="form-control" placeholder="e.g. CS301" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Course Name *</label>
                        <input type="text" name="course_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Duration *</label>
                        <input type="text" name="duration" class="form-control" placeholder="e.g. 8 Weeks" required>
                    </div>
                    <div class="col-md-6">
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
                        <label class="form-label">Course Image</label>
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
