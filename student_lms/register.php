<?php
declare(strict_types=1);

/**
 * Student Registration Page
 */
require_once __DIR__ . '/includes/auth.php';

if ($existing = current_user()) {
    redirect(dashboard_path_for_role($existing['role']));
}

$errors = [];
$fullName = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email    = trim((string) ($_POST['email'] ?? ''));
    $phone    = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    if ($fullName === '' || mb_strlen($fullName) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $pdo = get_db();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password, role, phone, status) VALUES (?, ?, ?, "student", ?, "active")');
            $stmt->execute([$fullName, $email, $hashedPassword, $phone !== '' ? $phone : null]);

            set_flash('success', 'Registration successful! You can now log in as a student.');
            redirect('login.php?role=student');
        }
    }
}

$pageTitle = 'Student Registration';
$layoutMode = 'public';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-bg d-flex align-items-center justify-content-center py-5 px-3">
    <div class="card auth-card bg-white p-4 p-md-5" style="max-width:500px; width:100%;">
        <div class="text-center mb-4">
            <a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none d-inline-flex align-items-center gap-2 mb-2">
                <span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span>
                <span class="fs-4 fw-bold text-primary">Student LMS</span>
            </a>
            <h5 class="fw-bold mb-1">Student Registration</h5>
            <p class="text-muted small mb-0">Create your free student account to enroll in courses</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger py-2 small">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(base_url('register.php')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-medium">Full Name *</label>
                <input type="text" name="full_name" class="form-control" placeholder="e.g. Kasun Perera" value="<?= e($fullName) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-medium">Email Address *</label>
                <input type="email" name="email" class="form-control" placeholder="e.g. kasun@example.com" value="<?= e($email) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-medium">Phone Number</label>
                <input type="text" name="phone" class="form-control" placeholder="e.g. 0771234567" value="<?= e($phone) ?>">
            </div>

            <div class="row g-3 mb-4">
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Password *</label>
                    <input type="password" name="password" class="form-control" placeholder="Min 6 characters" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-medium">Confirm Password *</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="fa-solid fa-user-plus me-2"></i>Register Student Account
            </button>
        </form>

        <div class="text-center mt-4 small">
            <span class="text-muted">Already registered?</span>
            <a href="<?= e(base_url('login.php?role=student')) ?>" class="fw-semibold text-decoration-none">Login here</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
