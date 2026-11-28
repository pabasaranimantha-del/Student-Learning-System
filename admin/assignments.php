<?php
declare(strict_types=1);

/**
 * Admin: Manage Assignments
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$coursesList = $pdo->query('SELECT id, course_code, course_name, teacher_id FROM courses ORDER BY course_name ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add' || $action === 'edit') {
        $id          = (int) ($_POST['id'] ?? 0);
        $courseId    = (int) ($_POST['course_id'] ?? 0);
        $title       = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $dueDate     = str_replace('T', ' ', trim((string) ($_POST['due_date'] ?? '')));
        $maxMarks    = max(1, (int) ($_POST['max_marks'] ?? 100));

        if ($courseId <= 0 || $title === '' || $description === '' || $dueDate === '') {
            set_flash('danger', 'All required assignment fields must be filled.');
            redirect('admin/assignments.php');
        }

        // Resolve teacher_id from course
        $tStmt = $pdo->prepare('SELECT teacher_id FROM courses WHERE id = ?');
        $tStmt->execute([$courseId]);
        $teacherId = (int) $tStmt->fetchColumn();
        if ($teacherId <= 0) {
            set_flash('danger', 'Selected course was not found.');
            redirect('admin/assignments.php');
        }

        $instFile = null;
        if ($action === 'edit') {
            $old = $pdo->prepare('SELECT instruction_file FROM assignments WHERE id = ?');
            $old->execute([$id]);
            $instFile = $old->fetchColumn() ?: null;
        }

        if (!empty($_FILES['instruction_file']['name'])) {
            $upload = handle_file_upload(
                $_FILES['instruction_file'],
                'assignments',
                ['pdf', 'doc', 'docx', 'txt'],
                ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain'],
                10485760
            );
            if (!$upload['success']) {
                set_flash('danger', $upload['error']);
                redirect('admin/assignments.php');
            }
            if ($instFile) {
                delete_uploaded_file($instFile, 'assignments');
            }
            $instFile = $upload['filename'];
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT INTO assignments (course_id, teacher_id, title, description, instruction_file, due_date, max_marks) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$courseId, $teacherId, $title, $description, $instFile, $dueDate, $maxMarks]);
            set_flash('success', 'Assignment created successfully.');
        } else {
            $stmt = $pdo->prepare('UPDATE assignments SET course_id = ?, teacher_id = ?, title = ?, description = ?, instruction_file = ?, due_date = ?, max_marks = ? WHERE id = ?');
            $stmt->execute([$courseId, $teacherId, $title, $description, $instFile, $dueDate, $maxMarks, $id]);
            set_flash('success', 'Assignment updated successfully.');
        }
        redirect('admin/assignments.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $old = $pdo->prepare('SELECT instruction_file FROM assignments WHERE id = ?');
        $old->execute([$id]);
        $file = $old->fetchColumn();
        if ($file) {
            delete_uploaded_file($file, 'assignments');
        }
        $pdo->prepare('DELETE FROM assignments WHERE id = ?')->execute([$id]);
        set_flash('success', 'Assignment deleted successfully.');
        redirect('admin/assignments.php');
    }
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$totalRows = (int) $pdo->query('SELECT COUNT(*) FROM assignments')->fetchColumn();
$pagination = paginate($totalRows, 10, $page);

$assignments = $pdo->query("
    SELECT a.*, c.course_code, c.course_name, u.full_name AS teacher_name,
           (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.id) AS submission_count
    FROM assignments a
    JOIN courses c ON a.course_id = c.id
    JOIN users u ON a.teacher_id = u.id
    ORDER BY a.due_date DESC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
")->fetchAll();

$pageTitle = 'Manage Assignments';
$activeNav = 'assignments';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0">View, create, edit, or delete assignments across all courses.</p>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAssignmentModal">
        <i class="fa-solid fa-plus me-1"></i> Create Assignment
    </button>
</div>

<div class="card-lms overflow-hidden">
    <div class="table-responsive">
        <table class="table table-lms mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Course</th>
                    <th>Teacher</th>
                    <th>Due Date</th>
                    <th>Max Marks</th>
                    <th>Submissions</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($assignments)): ?>
                    <tr><td colspan="7" class="empty-state"><i class="fa-solid fa-file-pen d-block"></i>No assignments found.</td></tr>
                <?php else: ?>
                    <?php foreach ($assignments as $a): ?>
                        <?php $aid = (int) $a['id']; ?>
                        <tr>
                            <td class="fw-semibold"><?= e($a['title']) ?></td>
                            <td><span class="badge bg-primary-subtle text-primary"><?= e($a['course_code']) ?></span></td>
                            <td class="small"><?= e($a['teacher_name']) ?></td>
                            <td class="small"><?= e(format_datetime($a['due_date'])) ?></td>
                            <td><?= (int) $a['max_marks'] ?></td>
                            <td><span class="badge bg-info-subtle text-info"><?= (int) $a['submission_count'] ?></span></td>
                            <td class="text-end">
                                <a href="<?= e(base_url('assignments/view.php?id=' . $aid)) ?>" class="btn btn-sm btn-outline-info"><i class="fa-solid fa-eye"></i></a>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editAssign<?= $aid ?>"><i class="fa-solid fa-pen"></i></button>
                                <form method="post" class="d-inline" data-confirm="Delete assignment <?= e($a['title']) ?>?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $aid ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="editAssign<?= $aid ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <form method="post" enctype="multipart/form-data" class="modal-content">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="id" value="<?= $aid ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Assignment</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Course *</label>
                                                <select name="course_id" class="form-select" required>
                                                    <?php foreach ($coursesList as $cl): ?>
                                                        <option value="<?= (int) $cl['id'] ?>" <?= (int) $cl['id'] === (int) $a['course_id'] ? 'selected' : '' ?>>
                                                            <?= e($cl['course_code']) ?> - <?= e($cl['course_name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Due Date *</label>
                                                <input type="datetime-local" name="due_date" class="form-control" value="<?= e(date('Y-m-d\TH:i', strtotime($a['due_date']))) ?>" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Max Marks</label>
                                                <input type="number" name="max_marks" class="form-control" min="1" value="<?= (int) $a['max_marks'] ?>" required>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Title *</label>
                                                <input type="text" name="title" class="form-control" value="<?= e($a['title']) ?>" required>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Instructions *</label>
                                                <textarea name="description" class="form-control" rows="3" required><?= e($a['description']) ?></textarea>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Instruction File (PDF/DOCX)</label>
                                                <input type="file" name="instruction_file" class="form-control" accept=".pdf,.doc,.docx,.txt">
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
            <?= render_pagination($pagination, 'admin/assignments.php') ?>
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="addAssignmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title">Create Assignment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Course *</label>
                        <select name="course_id" class="form-select" required>
                            <option value="">-- Select Course --</option>
                            <?php foreach ($coursesList as $cl): ?>
                                <option value="<?= (int) $cl['id'] ?>"><?= e($cl['course_code']) ?> - <?= e($cl['course_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Due Date *</label>
                        <input type="datetime-local" name="due_date" class="form-control" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Max Marks</label>
                        <input type="number" name="max_marks" class="form-control" min="1" value="100" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Title *</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Instructions *</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Instruction File (Optional PDF/DOCX)</label>
                        <input type="file" name="instruction_file" class="form-control" accept=".pdf,.doc,.docx,.txt">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Assignment</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
