<?php
declare(strict_types=1);

/**
 * Admin: Manage Teachers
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
        $bio      = trim((string) ($_POST['bio'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $status   = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            set_flash('danger', 'Please enter a valid name, email, and password (min 6 chars).');
            redirect('admin/teachers.php');
        }

        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $chk->execute([$email]);
        if ($chk->fetch()) {
            set_flash('danger', 'Email address is already registered.');
            redirect('admin/teachers.php');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password, role, phone, bio, status) VALUES (?, ?, ?, "teacher", ?, ?, ?)');
        $stmt->execute([$fullName, $email, $hash, $phone !== '' ? $phone : null, $bio !== '' ? $bio : null, $status]);
        set_flash('success', 'Teacher added successfully.');
        redirect('admin/teachers.php');
    }

    if ($action === 'edit') {
        $id       = (int) ($_POST['id'] ?? 0);
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email    = trim((string) ($_POST['email'] ?? ''));
        $phone    = trim((string) ($_POST['phone'] ?? ''));
        $bio      = trim((string) ($_POST['bio'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $status   = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        if ($id <= 0 || $fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Invalid teacher details.');
            redirect('admin/teachers.php');
        }

        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $chk->execute([$email, $id]);
        if ($chk->fetch()) {
            set_flash('danger', 'Another user already uses this email.');
            redirect('admin/teachers.php');
        }

        if ($password !== '') {
            if (strlen($password) < 6) {
                set_flash('danger', 'New password must be at least 6 characters.');
                redirect('admin/teachers.php');
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, bio = ?, status = ?, password = ? WHERE id = ? AND role = "teacher"');
            $stmt->execute([$fullName, $email, $phone !== '' ? $phone : null, $bio !== '' ? $bio : null, $status, $hash, $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, bio = ?, status = ? WHERE id = ? AND role = "teacher"');
            $stmt->execute([$fullName, $email, $phone !== '' ? $phone : null, $bio !== '' ? $bio : null, $status, $id]);
        }

        set_flash('success', 'Teacher updated successfully.');
        redirect('admin/teachers.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "teacher"')->execute([$id]);
        set_flash('success', 'Teacher deleted successfully.');
        redirect('admin/teachers.php');
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = "role = 'teacher'";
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

$stmt = $pdo->prepare("
    SELECT u.*, (SELECT COUNT(*) FROM courses c WHERE c.teacher_id = u.id) AS course_count
    FROM users u WHERE {$where}
    ORDER BY u.created_at DESC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$teachers = $stmt->fetchAll();

$pageTitle = 'Manage Teachers';
$activeNav = 'teachers';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-lms p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <form method="get" class="d-flex gap-2" style="max-width:380px; width:100%;">
        <input type="text" name="q" class="form-control" placeholder="Search teachers..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
        <?php if ($search !== ''): ?>
            <a href="<?= e(base_url('admin/teachers.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
        <i class="fa-solid fa-plus me-1"></i> Add Teacher
    </button>
</div>

<div class="card-lms overflow-hidden">
    <div class="table-responsive">
        <table class="table table-lms mb-0">
            <thead>
                <tr>
                    <th>Teacher</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Courses</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($teachers)): ?>
                    <tr><td colspan="6" class="empty-state"><i class="fa-solid fa-chalkboard-user d-block"></i>No teachers found.</td></tr>
                <?php else: ?>
                    <?php foreach ($teachers as $t): ?>
                        <?php $tid = (int) $t['id']; ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= e(avatar_url($t['profile_image'])) ?>" alt="" class="avatar-sm">
                                    <div>
                                        <div class="fw-semibold"><?= e($t['full_name']) ?></div>
                                        <?php if (!empty($t['bio'])): ?>
                                            <small class="text-muted"><?= e(mb_strimwidth($t['bio'], 0, 50, '...')) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($t['email']) ?></td>
                            <td><?= e($t['phone'] ?: '-') ?></td>
                            <td><span class="badge bg-info-subtle text-info"><?= (int) $t['course_count'] ?> Courses</span></td>
                            <td>
                                <span class="badge <?= $t['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                    <?= e(ucfirst($t['status'])) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editTeacher<?= $tid ?>">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form method="post" class="d-inline" data-confirm="Delete teacher <?= e($t['full_name']) ?>? Their courses will also be removed.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $tid ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="editTeacher<?= $tid ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="post" class="modal-content">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="id" value="<?= $tid ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Teacher</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">Full Name *</label>
                                            <input type="text" name="full_name" class="form-control" value="<?= e($t['full_name']) ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Email *</label>
                                            <input type="email" name="email" class="form-control" value="<?= e($t['email']) ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Phone</label>
                                            <input type="text" name="phone" class="form-control" value="<?= e($t['phone'] ?? '') ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Bio / Specialization</label>
                                            <textarea name="bio" class="form-control" rows="2"><?= e($t['bio'] ?? '') ?></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Status</label>
                                            <select name="status" class="form-select">
                                                <option value="active" <?= $t['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                <option value="inactive" <?= $t['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                            </select>
                                        </div>
                                        <div class="mb-0">
                                            <label class="form-label">New Password <small class="text-muted">(optional)</small></label>
                                            <input type="password" name="password" class="form-control">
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
            <?= render_pagination($pagination, 'admin/teachers.php', $search !== '' ? ['q' => $search] : []) ?>
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="addTeacherModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
                <h5 class="modal-title">Add New Teacher</h5>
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
                    <label class="form-label">Bio / Specialization</label>
                    <textarea name="bio" class="form-control" rows="2"></textarea>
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
                <button type="submit" class="btn btn-primary">Create Teacher</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
