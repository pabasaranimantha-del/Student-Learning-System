<?php
declare(strict_types=1);

/**
 * Profile Management (All Authenticated Roles)
 */
require_once __DIR__ . '/includes/auth.php';

$user = require_login();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'update_profile');

    if ($action === 'update_profile') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $phone    = trim((string) ($_POST['phone'] ?? ''));
        $bio      = trim((string) ($_POST['bio'] ?? ''));
        $profileImage = $user['profile_image'];

        if ($fullName === '' || mb_strlen($fullName) < 3) {
            set_flash('danger', 'Full name must be at least 3 characters.');
            redirect('profile.php');
        }

        if (!empty($_FILES['profile_image']['name'])) {
            $upload = handle_file_upload(
                $_FILES['profile_image'],
                'profiles',
                ['jpg', 'jpeg', 'png', 'webp'],
                ['image/jpeg', 'image/png', 'image/webp'],
                3145728 // 3 MB
            );
            if (!$upload['success']) {
                set_flash('danger', $upload['error']);
                redirect('profile.php');
            }
            delete_uploaded_file($profileImage, 'profiles');
            $profileImage = $upload['filename'];
        }

        $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, bio = ?, profile_image = ? WHERE id = ?');
        $stmt->execute([$fullName, $phone !== '' ? $phone : null, $bio !== '' ? $bio : null, $profileImage, $user['id']]);
        $_SESSION['user_name'] = $fullName;
        set_flash('success', 'Profile updated successfully.');
        redirect('profile.php');
    }

    if ($action === 'change_password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($current, $row['password'])) {
            set_flash('danger', 'Current password is incorrect.');
            redirect('profile.php');
        }
        if (strlen($newPass) < 6) {
            set_flash('danger', 'New password must be at least 6 characters.');
            redirect('profile.php');
        }
        if ($newPass !== $confirm) {
            set_flash('danger', 'New passwords do not match.');
            redirect('profile.php');
        }

        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $user['id']]);
        set_flash('success', 'Password changed successfully.');
        redirect('profile.php');
    }
}

// Refresh user data
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$user['id']]);
$user = $stmt->fetch();

$pageTitle = 'My Profile';
$activeNav = 'profile';
$layoutMode = 'dashboard';
include __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-lms p-4 text-center">
            <img src="<?= e(avatar_url($user['profile_image'])) ?>" id="profilePreview" alt="Profile" class="avatar-lg mx-auto mb-3">
            <h5 class="fw-bold mb-1"><?= e($user['full_name']) ?></h5>
            <span class="badge bg-primary-subtle text-primary text-capitalize mb-2"><?= e($user['role']) ?></span>
            <p class="text-muted small mb-2"><i class="fa-regular fa-envelope me-1"></i><?= e($user['email']) ?></p>
            <?php if (!empty($user['phone'])): ?>
                <p class="text-muted small mb-2"><i class="fa-solid fa-phone me-1"></i><?= e($user['phone']) ?></p>
            <?php endif; ?>
            <p class="text-muted small mb-0">Member since <?= e(format_datetime($user['created_at'], 'M Y')) ?></p>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-lms p-4 mb-4">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-user-pen text-primary me-2"></i>Update Profile Information</h5>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Full Name *</label>
                        <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Phone Number</label>
                        <input type="text" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-medium">Bio</label>
                        <textarea name="bio" class="form-control" rows="3"><?= e($user['bio'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-medium">Profile Photo (JPG, PNG, WEBP - Max 3MB)</label>
                        <input type="file" name="profile_image" class="form-control" accept=".jpg,.jpeg,.png,.webp" data-preview="profilePreview">
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save me-1"></i>Save Changes</button>
                </div>
            </form>
        </div>

        <div class="card-lms p-4">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-key text-primary me-2"></i>Change Password</h5>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Current Password *</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">New Password *</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Confirm New Password *</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-lock me-1"></i>Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
