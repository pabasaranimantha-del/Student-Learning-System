<?php
declare(strict_types=1);

/**
 * Role-Based Sidebar Navigation
 */
if (!isset($authUser) || !$authUser) {
    return;
}

$role = $authUser['role'];
$activeNav = $activeNav ?? '';
$isActive = static fn(string $key): string => $activeNav === $key ? ' active' : '';
?>
<aside class="lms-sidebar" id="lmsSidebar">
    <div class="sidebar-header d-flex align-items-center justify-content-between">
        <a href="<?= e(base_url(dashboard_path_for_role($role))) ?>" class="text-decoration-none text-white d-flex align-items-center gap-2">
            <span class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></span>
            <div>
                <div class="fw-bold lh-1">Student LMS</div>
                <small class="text-info text-capitalize" style="font-size:0.72rem;"><?= e($role) ?> Portal</small>
            </div>
        </a>
    </div>

    <div class="flex-grow-1 overflow-y-auto py-2">
        <?php if ($role === 'admin'): ?>
            <div class="nav-section-label">Overview</div>
            <nav class="nav flex-column">
                <a class="nav-link<?= $isActive('dashboard') ?>" href="<?= e(base_url('admin/dashboard.php')) ?>">
                    <i class="fa-solid fa-gauge-high"></i> Dashboard
                </a>
                <a class="nav-link<?= $isActive('reports') ?>" href="<?= e(base_url('admin/reports.php')) ?>">
                    <i class="fa-solid fa-chart-column"></i> Reports
                </a>
            </nav>

            <div class="nav-section-label">User Management</div>
            <nav class="nav flex-column">
                <a class="nav-link<?= $isActive('students') ?>" href="<?= e(base_url('admin/students.php')) ?>">
                    <i class="fa-solid fa-user-graduate"></i> Students
                </a>
                <a class="nav-link<?= $isActive('teachers') ?>" href="<?= e(base_url('admin/teachers.php')) ?>">
                    <i class="fa-solid fa-chalkboard-user"></i> Teachers
                </a>
            </nav>

            <div class="nav-section-label">Academics</div>
            <nav class="nav flex-column">
                <a class="nav-link<?= $isActive('courses') ?>" href="<?= e(base_url('admin/courses.php')) ?>">
                    <i class="fa-solid fa-book-open"></i> Courses
                </a>
                <a class="nav-link<?= $isActive('lessons') ?>" href="<?= e(base_url('admin/lessons.php')) ?>">
                    <i class="fa-solid fa-circle-play"></i> Lessons
                </a>
                <a class="nav-link<?= $isActive('assignments') ?>" href="<?= e(base_url('admin/assignments.php')) ?>">
                    <i class="fa-solid fa-file-pen"></i> Assignments
                </a>
                <a class="nav-link<?= $isActive('announcements') ?>" href="<?= e(base_url('admin/announcements.php')) ?>">
                    <i class="fa-solid fa-bullhorn"></i> Announcements
                </a>
            </nav>

        <?php elseif ($role === 'teacher'): ?>
            <div class="nav-section-label">Teacher Workspace</div>
            <nav class="nav flex-column">
                <a class="nav-link<?= $isActive('dashboard') ?>" href="<?= e(base_url('teacher/dashboard.php')) ?>">
                    <i class="fa-solid fa-gauge-high"></i> Dashboard
                </a>
                <a class="nav-link<?= $isActive('courses') ?>" href="<?= e(base_url('teacher/courses.php')) ?>">
                    <i class="fa-solid fa-book-open"></i> My Courses
                </a>
                <a class="nav-link<?= $isActive('lessons') ?>" href="<?= e(base_url('teacher/lessons.php')) ?>">
                    <i class="fa-solid fa-circle-play"></i> Manage Lessons
                </a>
                <a class="nav-link<?= $isActive('assignments') ?>" href="<?= e(base_url('teacher/assignments.php')) ?>">
                    <i class="fa-solid fa-file-pen"></i> Assignments
                </a>
                <a class="nav-link<?= $isActive('submissions') ?>" href="<?= e(base_url('teacher/submissions.php')) ?>">
                    <i class="fa-solid fa-clipboard-check"></i> Submissions &amp; Marks
                </a>
                <a class="nav-link<?= $isActive('announcements') ?>" href="<?= e(base_url('teacher/announcements.php')) ?>">
                    <i class="fa-solid fa-bullhorn"></i> Announcements
                </a>
            </nav>

        <?php else: ?>
            <div class="nav-section-label">Learning Portal</div>
            <nav class="nav flex-column">
                <a class="nav-link<?= $isActive('dashboard') ?>" href="<?= e(base_url('student/dashboard.php')) ?>">
                    <i class="fa-solid fa-gauge-high"></i> Dashboard
                </a>
                <a class="nav-link<?= $isActive('courses') ?>" href="<?= e(base_url('student/courses.php')) ?>">
                    <i class="fa-solid fa-compass"></i> Browse Courses
                </a>
                <a class="nav-link<?= $isActive('my_courses') ?>" href="<?= e(base_url('student/my_courses.php')) ?>">
                    <i class="fa-solid fa-book-open-reader"></i> My Courses
                </a>
                <a class="nav-link<?= $isActive('lessons') ?>" href="<?= e(base_url('student/lessons.php')) ?>">
                    <i class="fa-solid fa-circle-play"></i> Lessons
                </a>
                <a class="nav-link<?= $isActive('assignments') ?>" href="<?= e(base_url('student/assignments.php')) ?>">
                    <i class="fa-solid fa-file-arrow-up"></i> Assignments
                </a>
                <a class="nav-link<?= $isActive('results') ?>" href="<?= e(base_url('student/results.php')) ?>">
                    <i class="fa-solid fa-award"></i> Marks &amp; Feedback
                </a>
                <a class="nav-link<?= $isActive('announcements') ?>" href="<?= e(base_url('student/announcements.php')) ?>">
                    <i class="fa-solid fa-bullhorn"></i> Announcements
                </a>
            </nav>
        <?php endif; ?>

        <div class="nav-section-label">Account</div>
        <nav class="nav flex-column">
            <a class="nav-link<?= $isActive('profile') ?>" href="<?= e(base_url('profile.php')) ?>">
                <i class="fa-solid fa-user-gear"></i> My Profile
            </a>
            <a class="nav-link text-danger-emphasis" href="<?= e(base_url('logout.php')) ?>">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </nav>
    </div>
</aside>
