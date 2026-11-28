<?php
declare(strict_types=1);

/**
 * Admin: Academic Reports & CSV Export
 */
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('admin');
$pdo = get_db();

$courseReport = $pdo->query("
    SELECT c.course_code, c.course_name, u.full_name AS teacher_name, c.status,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS total_enrolled,
           (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS total_lessons,
           (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS total_assignments
    FROM courses c
    JOIN users u ON c.teacher_id = u.id
    ORDER BY total_enrolled DESC, c.course_name ASC
")->fetchAll();

$studentPerf = $pdo->query("
    SELECT u.full_name, u.email,
           COUNT(DISTINCT e.course_id) AS enrolled_courses,
           COUNT(DISTINCT s.id) AS total_submissions,
           ROUND(AVG(r.marks), 2) AS avg_marks
    FROM users u
    LEFT JOIN enrollments e ON e.student_id = u.id AND e.status = 'enrolled'
    LEFT JOIN submissions s ON s.student_id = u.id
    LEFT JOIN results r ON r.student_id = u.id
    WHERE u.role = 'student'
    GROUP BY u.id
    ORDER BY avg_marks DESC, u.full_name ASC
")->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'courses') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="course_report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Course Code', 'Course Name', 'Teacher', 'Status', 'Enrolled Students', 'Lessons', 'Assignments']);
    foreach ($courseReport as $row) {
        fputcsv($out, [
            $row['course_code'],
            $row['course_name'],
            $row['teacher_name'],
            $row['status'],
            $row['total_enrolled'],
            $row['total_lessons'],
            $row['total_assignments'],
        ]);
    }
    fclose($out);
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'students') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="student_performance_report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Student Name', 'Email', 'Enrolled Courses', 'Submissions', 'Average Marks']);
    foreach ($studentPerf as $row) {
        fputcsv($out, [
            $row['full_name'],
            $row['email'],
            $row['enrolled_courses'],
            $row['total_submissions'],
            $row['avg_marks'] ?? 'N/A',
        ]);
    }
    fclose($out);
    exit;
}

$pageTitle = 'System Reports';
$activeNav = 'reports';
$layoutMode = 'dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="card-lms mb-4 overflow-hidden">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="fa-solid fa-book text-primary me-2"></i>Course Enrollment &amp; Content Report</h6>
        <a href="<?= e(base_url('admin/reports.php?export=courses')) ?>" class="btn btn-sm btn-outline-primary">
            <i class="fa-solid fa-download me-1"></i> Export CSV
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-lms mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Course Name</th>
                    <th>Teacher</th>
                    <th>Enrolled</th>
                    <th>Lessons</th>
                    <th>Assignments</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($courseReport as $r): ?>
                    <tr>
                        <td><span class="badge bg-primary-subtle text-primary"><?= e($r['course_code']) ?></span></td>
                        <td class="fw-medium"><?= e($r['course_name']) ?></td>
                        <td><?= e($r['teacher_name']) ?></td>
                        <td><?= (int) $r['total_enrolled'] ?></td>
                        <td><?= (int) $r['total_lessons'] ?></td>
                        <td><?= (int) $r['total_assignments'] ?></td>
                        <td class="text-capitalize"><?= e($r['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card-lms overflow-hidden">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="fa-solid fa-chart-line text-primary me-2"></i>Student Performance Report</h6>
        <a href="<?= e(base_url('admin/reports.php?export=students')) ?>" class="btn btn-sm btn-outline-primary">
            <i class="fa-solid fa-download me-1"></i> Export CSV
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-lms mb-0">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Email</th>
                    <th>Enrolled Courses</th>
                    <th>Submissions</th>
                    <th>Average Marks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($studentPerf as $sp): ?>
                    <tr>
                        <td class="fw-medium"><?= e($sp['full_name']) ?></td>
                        <td class="small text-muted"><?= e($sp['email']) ?></td>
                        <td><?= (int) $sp['enrolled_courses'] ?></td>
                        <td><?= (int) $sp['total_submissions'] ?></td>
                        <td>
                            <?php if ($sp['avg_marks'] !== null): ?>
                                <span class="badge bg-success-subtle text-success fw-semibold"><?= e((string) $sp['avg_marks']) ?></span>
                            <?php else: ?>
                                <span class="text-muted small">No grades yet</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
