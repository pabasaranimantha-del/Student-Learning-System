<?php
declare(strict_types=1);

/**
 * Admin: Manage Students (Search, Pagination, Add, View, Edit, Delete)
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email    = trim((string) ($_POST['email'] ?? ''));
        $phone    = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $status   = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            set_flash('danger', 'Please provide a valid name, email, and password (min 6 chars).');
            redirect('admin/students.php');
        }

        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $chk->execute([$email]);
        if ($chk->fetch()) {
            set_flash('danger', 'Email address is already registered.');
            redirect('admin/students.php');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password, role, phone, status) VALUES (?, ?, ?, "student", ?, ?)');
        $stmt->execute([$fullName, $email, $hash, $phone !== '' ? $phone : null, $status]);
        set_flash('success', 'Student added successfully.');
        redirect('admin/students.php');
    }

    if ($action === 'edit') {
        $id       = (int) ($_POST['id'] ?? 0);
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email    = trim((string) ($_POST['email'] ?? ''));
        $phone    = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $status   = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        if ($id <= 0 || $fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Invalid student details.');
            redirect('admin/students.php');
        }

        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $chk->execute([$email, $id]);
        if ($chk->fetch()) {
            set_flash('danger', 'Another account already uses this email.');
            redirect('admin/students.php');
        }

        if ($password !== '') {
            if (strlen($password) < 6) {
                set_flash('danger', 'New password must be at least 6 characters.');
                redirect('admin/students.php');
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, status = ?, password = ? WHERE id = ? AND role = "student"');
            $stmt->execute([$fullName, $email, $phone !== '' ? $phone : null, $status, $hash, $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, status = ? WHERE id = ? AND role = "student"');
            $stmt->execute([$fullName, $email, $phone !== '' ? $phone : null, $status, $id]);
        }

        set_flash('success', 'Student updated successfully.');
        redirect('admin/students.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "student"');
        $stmt->execute([$id]);
        set_flash('success', 'Student deleted successfully.');
        redirect('admin/students.php');
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = "role = 'student'";
$params = [];
if ($search !== '') {
    $where .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE {$where}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$pagination = paginate($totalRows, 10, $page);

$sql = "SELECT u.*, (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = u.id AND e.status = 'enrolled') AS enrolled_courses
        FROM users u WHERE {$where} ORDER BY u.created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Preload enrolled course names for View modal
$studentCourses = [];
if (!empty($students)) {
    $ids = array_column($students, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $cStmt = $pdo->prepare("
        SELECT e.student_id, c.course_code, c.course_name
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        WHERE e.student_id IN ({$placeholders}) AND e.status = 'enrolled'
    ");
    $cStmt->execute($ids);
    foreach ($cStmt->fetchAll() as $row) {
        $studentCourses[(int) $row['student_id']][] = $row['course_code'] . ' - ' . $row['course_name'];
    }
}

$pageTitle = 'Manage Students';
$activeNav = 'students';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-lms p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <form method="get" class="d-flex gap-2" style="max-width:380px; width:100%;">
        <input type="text" name="q" class="form-control" placeholder="Search name, email, or phone..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
        <?php if ($search !== ''): ?>
            <a href="<?= e(base_url('admin/students.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
        <i class="fa-solid fa-plus me-1"></i> Add Student
    </button>
</div>

<div class="card-lms overflow-hidden">
    <div class="table-responsive">
        <table class="table table-lms mb-0">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Enrolled Courses</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr><td colspan="7" class="empty-state"><i class="fa-solid fa-user-graduate d-block"></i>No students found.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $st): ?>
                        <?php $cid = (int) $st['id']; ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= e(avatar_url($st['profile_image'])) ?>" alt="" class="avatar-sm">
                                    <span class="fw-semibold"><?= e($st['full_name']) ?></span>
                                </div>
                            </td>
                            <td><?= e($st['email']) ?></td>
                            <td><?= e($st['phone'] ?: '-') ?></td>
                            <td><span class="badge bg-primary-subtle text-primary"><?= (int) $st['enrolled_courses'] ?> Courses</span></td>
                            <td>
                                <span class="badge <?= $st['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                    <?= e(ucfirst($st['status'])) ?>
                                </span>
                            </td>
                            <td class="small text-muted"><?= e(format_datetime($st['created_at'], 'M d, Y')) ?></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#viewStudent<?= $cid ?>" title="View">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editStudent<?= $cid ?>" title="Edit">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form method="post" class="d-inline" data-confirm="Delete student <?= e($st['full_name']) ?>?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $cid ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        <!-- View Modal -->
                        <div class="modal fade" id="viewStudent<?= $cid ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Student Details</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="d-flex align-items-center gap-3 mb-3">
                                            <img src="<?= e(avatar_url($st['profile_image'])) ?>" class="avatar-lg" alt="">
                                            <div>
                                                <h5 class="mb-1 fw-bold"><?= e($st['full_name']) ?></h5>
                                                <div class="small text-muted"><?= e($st['email']) ?></div>
                                                <div class="small text-muted"><?= e($st['phone'] ?: 'No phone') ?></div>
                                            </div>
                                        </div>
                                        <h6 class="fw-bold small text-uppercase text-muted">Enrolled Courses</h6>
                                        <?php if (empty($studentCourses[$cid])): ?>
                                            <p class="small text-muted mb-0">Not enrolled in any courses yet.</p>
                                        <?php else: ?>
                                            <ul class="list-group list-group-flush small">
                                                <?php foreach ($studentCourses[$cid] as $cname): ?>
                                                    <li class="list-group-item px-0"><?= e($cname) ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editStudent<?= $cid ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="post" class="modal-content">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="id" value="<?= $cid ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Student</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">Full Name *</label>
                                            <input type="text" name="full_name" class="form-control" value="<?= e($st['full_name']) ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Email *</label>
                                            <input type="email" name="email" class="form-control" value="<?= e($st['email']) ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Phone</label>
                                            <input type="text" name="phone" class="form-control" value="<?= e($st['phone'] ?? '') ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Status</label>
                                            <select name="status" class="form-select">
                                                <option value="active" <?= $st['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                <option value="inactive" <?= $st['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                            </select>
                                        </div>
                                        <div class="mb-0">
                                            <label class="form-label">New Password <small class="text-muted">(leave blank to keep current)</small></label>
                                            <input type="password" name="password" class="form-control" placeholder="Min 6 characters">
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
            <small class="text-muted">Showing page <?= $pagination['current_page'] ?> of <?= $pagination['total_pages'] ?> (<?= $totalRows ?> total)</small>
            <?= render_pagination($pagination, 'admin/students.php', $search !== '' ? ['q' => $search] : []) ?>
        </div>
    <?php endif; ?>
</div>

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title">Add New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="mb-0">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Student</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
