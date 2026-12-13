<?php
require_once __DIR__ . '/_helpers.php';

$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'submitted'), 0) AS submitted,
            COALESCE(SUM(status = 'reviewed'), 0) AS reviewed,
            COALESCE(SUM(status = 'resolved'), 0) AS resolved
     FROM feedback"
)->fetch();

$overallAvg = $pdo->query('SELECT ROUND(AVG(rating), 2) FROM feedback_answers')->fetchColumn();
$flaggedCount = count(a_flagged_courses($pdo, 3.0));
$pendingUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('student', 'teacher') AND is_verified = 0")->fetchColumn();
$totalCourses = (int) $pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();

$recent = array_slice(a_feedback_rows($pdo), 0, 5);

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="small text-uppercase fw-semibold text-danger mb-1">Admin Portal</div>
        <h1 class="h3 fw-bold mb-0">System Overview</h1>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>admin/courses/index.php" class="btn btn-outline-primary">Manage Courses (<?= $totalCourses ?>)</a>
        <a href="<?= BASE_URL ?>admin/feedback/flagged.php" class="btn btn-outline-danger">Flagged Courses (<?= $flaggedCount ?>)</a>
        <a href="<?= BASE_URL ?>admin/feedback/export.php" class="btn btn-success">Export CSV</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Total Submissions', (int) $stats['total'], 'All recorded feedback', ''],
        ['Overall Avg Rating', $overallAvg !== null ? number_format((float) $overallAvg, 2) : '—', 'Out of 5.00', ''],
        ['Pending Reviews', (int) $stats['submitted'], 'Awaiting moderation', 'text-warning'],
        ['Flagged Courses', $flaggedCount, 'Average rating < 3.0', 'text-danger'],
    ] as [$label, $val, $hint, $cls]): ?>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="small text-body-secondary fw-semibold mb-1"><?= $label ?></div>
                <div class="display-6 fw-bold <?= $cls ?>"><?= $val ?></div>
                <div class="small text-body-secondary mt-1"><?= a_esc($hint) ?></div>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Status Distribution</h2>
                <div class="row g-3 text-center">
                    <?php foreach (['submitted' => 'warning', 'reviewed' => 'info', 'resolved' => 'success'] as $st => $tone): ?>
                        <div class="col-4">
                            <a href="<?= BASE_URL ?>admin/feedback/list.php?status=<?= $st ?>" class="text-decoration-none">
                                <div class="p-3 rounded bg-<?= $tone ?>-subtle text-<?= $tone ?>-emphasis">
                                    <div class="h3 fw-bold mb-0"><?= (int) $stats[$st] ?></div>
                                    <div class="small fw-semibold"><?= ucfirst($st) ?></div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Quick Actions</h2>
                <div class="d-grid gap-2">
                    <a href="<?= BASE_URL ?>admin/feedback/list.php" class="btn btn-outline-primary text-start">
                        Moderate All Feedback &rarr;
                    </a>
                    <a href="<?= BASE_URL ?>admin/users/index.php" class="btn btn-outline-secondary text-start d-flex justify-content-between align-items-center">
                        <span>Verify Pending Users</span>
                        <?php if ($pendingUsers > 0): ?>
                            <span class="badge bg-danger"><?= $pendingUsers ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= BASE_URL ?>admin/courses/index.php" class="btn btn-outline-secondary text-start">
                        Manage Course Catalog &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0">Recent Feedback Submissions</h2>
            <a href="<?= BASE_URL ?>admin/feedback/list.php" class="small text-decoration-none">View all &rarr;</a>
        </div>
        <?php if (!$recent): ?>
            <p class="text-body-secondary mb-0">No feedback submissions yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Student</th>
                            <th>Teacher</th>
                            <th>Rating</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $row): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= a_esc($row['course_code']) ?></div>
                                    <small class="text-body-secondary"><?= a_esc($row['course_name']) ?></small>
                                </td>
                                <td><?= a_esc($row['student_name']) ?></td>
                                <td><?= a_esc($row['teacher_name']) ?></td>
                                <td class="fw-semibold"><?= $row['avg_rating'] !== null ? number_format((float) $row['avg_rating'], 2) . '/5' : '—' ?></td>
                                <td>
                                    <span class="badge bg-<?= a_status_badge($row['status']) ?>-subtle text-<?= a_status_badge($row['status']) ?>-emphasis">
                                        <?= a_esc(ucfirst($row['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="<?= BASE_URL ?>admin/feedback/detail.php?id=<?= (int) $row['feedback_id'] ?>" class="btn btn-sm btn-outline-primary">Review</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
