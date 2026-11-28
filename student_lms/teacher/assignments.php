<?php
declare(strict_types=1);

/**
 * Teacher: Create, Edit, Delete Assignments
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
        $dueDate     = str_replace('T', ' ', trim((string) ($_POST['due_date'] ?? '')));
        $maxMarks    = max(1, (int) ($_POST['max_marks'] ?? 100));

        $ownC = $pdo->prepare('SELECT id FROM courses WHERE id = ? AND teacher_id = ?');
        $ownC->execute([$courseId, $tid]);
        if (!$ownC->fetch()) {
            set_flash('danger', 'Invalid course selection.');
            redirect('teacher/assignments.php');
        }

        if ($title === '' || $description === '' || $dueDate === '') {
            set_flash('danger', 'Please fill in all required fields.');
            redirect('teacher/assignments.php');
        }

        $instFile = null;
        if ($action === 'edit') {
            $ownA = $pdo->prepare('SELECT instruction_file FROM assignments WHERE id = ? AND teacher_id = ?');
            $ownA->execute([$id, $tid]);
            $row = $ownA->fetch();
            if (!$row) {
                set_flash('danger', 'Assignment not found.');
                redirect('teacher/assignments.php');
            }
            $instFile = $row['instruction_file'];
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
                redirect('teacher/assignments.php');
            }
            if ($instFile) {
                delete_uploaded_file($instFile, 'assignments');
            }
            $instFile = $upload['filename'];
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT INTO assignments (course_id, teacher_id, title, description, instruction_file, due_date, max_marks) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$courseId, $tid, $title, $description, $instFile, $dueDate, $maxMarks]);
            set_flash('success', 'Assignment created successfully.');
        } else {
            $stmt = $pdo->prepare('UPDATE assignments SET course_id = ?, title = ?, description = ?, instruction_file = ?, due_date = ?, max_marks = ? WHERE id = ? AND teacher_id = ?');
            $stmt->execute([$courseId, $title, $description, $instFile, $dueDate, $maxMarks, $id, $tid]);
            set_flash('success', 'Assignment updated successfully.');
        }
        redirect('teacher/assignments.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $ownA = $pdo->prepare('SELECT instruction_file FROM assignments WHERE id = ? AND teacher_id = ?');
        $ownA->execute([$id, $tid]);
        $row = $ownA->fetch();
        if ($row) {
            if ($row['instruction_file']) {
                delete_uploaded_file($row['instruction_file'], 'assignments');
            }
            $pdo->prepare('DELETE FROM assignments WHERE id = ? AND teacher_id = ?')->execute([$id, $tid]);
            set_flash('success', 'Assignment deleted.');
        }
        redirect('teacher/assignments.php');
    }
}

$stmt = $pdo->prepare("
    SELECT a.*, c.course_code, c.course_name,
           (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.id) AS submission_count
    FROM assignments a
    JOIN courses c ON a.course_id = c.id
    WHERE a.teacher_id = ?
    ORDER BY a.due_date DESC
");
$stmt->execute([$tid]);
$assignments = $stmt->fetchAll();

$pageTitle = 'Manage Assignments';
$activeNav = 'assignments';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0">Publish coursework, set deadlines, and upload instruction sheets.</p>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAssignmentModal" <?= empty($myCourses) ? 'disabled' : '' ?>>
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
                    <th>Due Date</th>
                    <th>Max Marks</th>
                    <th>Submissions</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($assignments)): ?>
                    <tr><td colspan="6" class="empty-state"><i class="fa-solid fa-file-pen d-block"></i>No assignments created yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($assignments as $a): ?>
                        <?php $aid = (int) $a['id']; ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($a['title']) ?></div>
                                <?php if ($a['instruction_file']): ?>
                                    <a href="<?= e(base_url('assignments/download.php?assignment_id=' . $aid)) ?>" class="small text-decoration-none">
                                        <i class="fa-solid fa-paperclip me-1"></i>Instructions File
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-primary-subtle text-primary"><?= e($a['course_code']) ?></span></td>
                            <td class="small"><?= e(format_datetime($a['due_date'])) ?></td>
                            <td><?= (int) $a['max_marks'] ?></td>
                            <td>
                                <a href="<?= e(base_url('teacher/submissions.php?assignment_id=' . $aid)) ?>" class="badge bg-info-subtle text-info text-decoration-none">
                                    <?= (int) $a['submission_count'] ?> Submissions
                                </a>
                            </td>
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
                                                    <?php foreach ($myCourses as $mc): ?>
                                                        <option value="<?= (int) $mc['id'] ?>" <?= (int) $mc['id'] === (int) $a['course_id'] ? 'selected' : '' ?>>
                                                            <?= e($mc['course_code']) ?> - <?= e($mc['course_name']) ?>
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
                                                <label class="form-label">Replace Instruction File</label>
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
                            <?php foreach ($myCourses as $mc): ?>
                                <option value="<?= (int) $mc['id'] ?>"><?= e($mc['course_code']) ?> - <?= e($mc['course_name']) ?></option>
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
                        <label class="form-label">Instruction File (PDF/DOCX)</label>
                        <input type="file" name="instruction_file" class="form-control" accept=".pdf,.doc,.docx,.txt">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Publish Assignment</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
