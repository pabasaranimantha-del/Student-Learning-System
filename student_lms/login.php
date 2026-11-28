<?php
declare(strict_types=1);

/**
 * Login Page (Student / Teacher / Admin Role Tabs)
 */
require_once __DIR__ . '/includes/auth.php';

if ($existing = current_user()) {
    redirect(dashboard_path_for_role($existing['role']));
}

$selectedRole = $_GET['role'] ?? ($_POST['login_role'] ?? 'student');
if (!in_array($selectedRole, ['student', 'teacher', 'admin'], true)) {
    $selectedRole = 'student';
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $selectedRole = (string) ($_POST['login_role'] ?? 'student');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Invalid email or password.';
        } elseif ($user['status'] !== 'active') {
            $errors[] = 'Your account is currently inactive. Please contact the administrator.';
        } elseif ($user['role'] !== $selectedRole) {
            $errors[] = 'This account is registered as "' . ucfirst($user['role']) . '". Please switch to the ' . ucfirst($user['role']) . ' Login tab.';
        } else {
            login_user($user);
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect(dashboard_path_for_role($user['role']));
        }
    }
}

$pageTitle = 'Login';
$layoutMode = 'public';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-bg d-flex align-items-center justify-content-center py-5 px-3">
    <div class="card auth-card bg-white p-4 p-md-5" style="max-width:480px; width:100%;">
        <div class="text-center mb-4">
            <a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none d-inline-flex align-items-center gap-2 mb-2">
                <span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span>
                <span class="fs-4 fw-bold text-primary">Student LMS</span>
            </a>
            <p class="text-muted small mb-0">Sign in to access your learning dashboard</p>
        </div>

        <?php display_flash(); ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger py-2 small">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Role Selector Tabs -->
        <ul class="nav nav-pills nav-fill role-pill-tabs bg-light p-1 rounded-3 mb-4" id="loginRoleTabs">
            <li class="nav-item">
                <button type="button" class="nav-link <?= $selectedRole === 'student' ? 'active' : '' ?>" data-role="student">
                    <i class="fa-solid fa-user-graduate me-1"></i> Student
                </button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link <?= $selectedRole === 'teacher' ? 'active' : '' ?>" data-role="teacher">
                    <i class="fa-solid fa-chalkboard-user me-1"></i> Teacher
                </button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link <?= $selectedRole === 'admin' ? 'active' : '' ?>" data-role="admin">
                    <i class="fa-solid fa-user-shield me-1"></i> Admin
                </button>
            </li>
        </ul>

        <form method="post" action="<?= e(base_url('login.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="login_role" id="loginRoleInput" value="<?= e($selectedRole) ?>">

            <div class="mb-3">
                <label class="form-label fw-medium">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-regular fa-envelope text-primary"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="name@lms.com" value="<?= e($email) ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-medium">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-primary"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="fa-solid fa-right-to-bracket me-2"></i><span id="loginBtnLabel">Login as <?= e(ucfirst($selectedRole)) ?></span>
            </button>
        </form>

        <div class="text-center mt-4 small">
            <span class="text-muted">New student?</span>
            <a href="<?= e(base_url('register.php')) ?>" class="fw-semibold text-decoration-none">Create an Account</a>
            <div class="mt-2">
                <a href="<?= e(base_url('index.php')) ?>" class="text-muted text-decoration-none"><i class="fa-solid fa-arrow-left me-1"></i>Back to Home</a>
            </div>
        </div>

        <div class="mt-4 p-3 bg-light rounded-3 border small text-muted">
            <div class="fw-semibold text-dark mb-1"><i class="fa-solid fa-circle-info text-primary me-1"></i>Demo Accounts</div>
            <div><strong>Admin:</strong> admin@lms.com / <code>Admin@123</code></div>
            <div><strong>Teacher:</strong> teacher@lms.com / <code>Teacher@123</code></div>
            <div><strong>Student:</strong> student@lms.com / <code>Student@123</code></div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('#loginRoleTabs button[data-role]').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#loginRoleTabs button').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        const role = btn.getAttribute('data-role');
        document.getElementById('loginRoleInput').value = role;
        document.getElementById('loginBtnLabel').textContent = 'Login as ' + role.charAt(0).toUpperCase() + role.slice(1);
    });
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
