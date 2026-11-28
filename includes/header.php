<?php
declare(strict_types=1);

/**
 * Global HTML Header + Dashboard Shell Opener
 * Expected optional variables before include:
 *   $pageTitle (string)
 *   $layoutMode ('dashboard' | 'public')
 *   $activeNav (string)
 */

require_once __DIR__ . '/auth.php';

$pageTitle  = $pageTitle ?? APP_NAME;
$layoutMode = $layoutMode ?? 'dashboard';
$activeNav  = $activeNav ?? '';
$authUser   = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<?php if ($layoutMode === 'dashboard' && $authUser): ?>
    <?php
    $notifications = get_user_notifications(get_db(), $authUser);
    $notifCount = count($notifications);
    ?>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <div class="lms-wrapper">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <div class="lms-main">
            <header class="lms-topbar d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" id="sidebarToggleBtn" aria-label="Toggle Menu">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div>
                        <h5 class="mb-0 fw-semibold"><?= e($pageTitle) ?></h5>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <a href="<?= e(base_url('index.php')) ?>" class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="fa-solid fa-house"></i> Home
                    </a>

                    <!-- Notification Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-light position-relative rounded-circle p-2 border" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                            <i class="fa-regular fa-bell text-primary"></i>
                            <?php if ($notifCount > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">
                                    <?= $notifCount ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shadow border-0 p-0" style="width:320px;">
                            <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                                <span class="fw-semibold small">Notifications</span>
                                <span class="badge bg-primary-subtle text-primary"><?= $notifCount ?></span>
                            </div>
                            <div style="max-height:300px; overflow-y:auto;">
                                <?php if (empty($notifications)): ?>
                                    <div class="p-3 text-center text-muted small">No new notifications.</div>
                                <?php else: ?>
                                    <?php foreach ($notifications as $n): ?>
                                        <a href="<?= e($n['url']) ?>" class="dropdown-item py-2 px-3 border-bottom text-wrap">
                                            <div class="d-flex gap-2 align-items-start">
                                                <i class="fa-solid <?= e($n['icon']) ?> mt-1"></i>
                                                <div>
                                                    <div class="small fw-medium"><?= e($n['title']) ?></div>
                                                    <div class="text-muted" style="font-size:0.75rem;"><?= e($n['meta']) ?></div>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- User Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-light d-flex align-items-center gap-2 border rounded-pill py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="<?= e(avatar_url($authUser['profile_image'] ?? null)) ?>" alt="Avatar" class="avatar-sm">
                            <div class="text-start d-none d-md-block pe-1">
                                <div class="small fw-semibold lh-1"><?= e($authUser['full_name']) ?></div>
                                <small class="text-muted text-capitalize" style="font-size:0.72rem;"><?= e($authUser['role']) ?></small>
                            </div>
                            <i class="fa-solid fa-chevron-down small text-muted"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                            <li>
                                <a class="dropdown-item" href="<?= e(base_url(dashboard_path_for_role($authUser['role']))) ?>">
                                    <i class="fa-solid fa-gauge-high me-2 text-primary"></i> Dashboard
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= e(base_url('profile.php')) ?>">
                                    <i class="fa-solid fa-user-gear me-2 text-primary"></i> My Profile
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="<?= e(base_url('logout.php')) ?>">
                                    <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <main class="lms-content">
                <?php display_flash(); ?>
<?php endif; ?>
