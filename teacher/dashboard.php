<?php
require_once __DIR__ . '/_helpers.php';

$teacherId = t_id();
$courses = t_assigned_courses($pdo, $teacherId);
$recentFeedback = t_course_feedback($pdo, $teacherId, null, 5);

$stmt = $pdo->prepare(
    'SELECT COUNT(DISTINCT f.feedback_id) AS total_feedback,
            ROUND(AVG(fa.rating), 2) AS overall_avg
     FROM course_assignments ca
     LEFT JOIN feedback f ON f.assignment_id = ca.assignment_id
     LEFT JOIN feedback_answers fa ON fa.feedback_id = f.feedback_id
     WHERE ca.teacher_id = ? AND ca.is_active = 1'
);
$stmt->execute([$teacherId]);
$summary = $stmt->fetch();

$totalCourses = count($courses);
$totalFeedback = (int) ($summary['total_feedback'] ?? 0);
$overallAvg = $summary['overall_avg'] !== null ? (float) $summary['overall_avg'] : null;

$pageTitle = 'Teacher Dashboard';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="small text-uppercase fw-semibold text-success mb-1">Teacher Portal</div>
        <h1 class="h3 fw-bold mb-0">Welcome, <?= t_esc($_SESSION['name'] ?? 'Teacher') ?></h1>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>teacher/catalog.php" class="btn btn-outline-primary">My Courses</a>
        <a href="<?= BASE_URL ?>teacher/reports.php" class="btn btn-success">Download Reports</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Assigned Courses', $totalCourses, 'Active course sections', 'text-body-secondary'],
        ['Total Feedback Received', $totalFeedback, 'Across all assigned courses', 'text-body-secondary'],
        ['Overall Average Rating', $overallAvg !== null ? number_format($overallAvg, 2) . ' <span class="fs-6 text-body-secondary fw-normal">/ 5</span>' : '—', t_stars($overallAvg), 'text-warning'],
    ] as [$label, $val, $sub, $subCls]): ?>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="small text-body-secondary fw-semibold mb-1"><?= $label ?></div>
                <div class="display-6 fw-bold"><?= $val ?></div>
                <div class="small <?= $subCls ?> mt-1"><?= $sub ?></div>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0">Assigned Courses</h2>
            <a href="<?= BASE_URL ?>teacher/catalog.php" class="small text-decoration-none">View all &rarr;</a>
        </div>
        <?php if (!$courses): ?>
            <p class="text-body-secondary mb-0">No courses are currently assigned to your account.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Course</th>
                            <th>Semester / Section</th>
                            <th>Submissions</th>
                            <th>Avg Rating</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): $avg = $course['avg_rating'] !== null ? (float) $course['avg_rating'] : null; ?>
                            <tr>
                                <td class="fw-semibold"><?= t_esc($course['course_code']) ?></td>
                                <td>
                                    <div><?= t_esc($course['course_name']) ?></div>
                                    <small class="text-body-secondary"><?= t_esc($course['department']) ?></small>
                                </td>
                                <td><?= t_esc($course['semester']) ?> &middot; Sec <?= t_esc($course['section']) ?></td>
                                <td><?= (int) $course['feedback_count'] ?></td>
                                <td class="text-nowrap">
                                    <?php if ($avg !== null): ?>
                                        <span class="text-warning"><?= t_stars($avg) ?></span>
                                        <span class="fw-semibold ms-1"><?= number_format($avg, 2) ?></span>
                                    <?php else: ?>
                                        <span class="text-body-secondary">No ratings</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= BASE_URL ?>teacher/feedback_detail.php?assignment_id=<?= (int) $course['assignment_id'] ?>"
                                       class="btn btn-sm btn-outline-primary">View Feedback</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h5 fw-bold mb-3">Recent Student Feedback</h2>
        <?php if (!$recentFeedback): ?>
            <p class="text-body-secondary mb-0">No student feedback received yet.</p>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($recentFeedback as $item): ?>
                    <div class="list-group-item px-0 py-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                            <div>
                                <span class="fw-semibold"><?= t_esc($item['course_code']) ?> &mdash; <?= t_esc($item['course_name']) ?></span>
                                <span class="badge bg-<?= t_status_badge($item['status']) ?>-subtle text-<?= t_status_badge($item['status']) ?>-emphasis ms-2">
                                    <?= t_esc(ucfirst($item['status'])) ?>
                                </span>
                            </div>
                            <div class="small text-body-secondary">
                                Rating: <strong><?= $item['avg_rating'] !== null ? number_format((float) $item['avg_rating'], 2) : '—' ?>/5</strong>
                                &middot; <?= t_esc(date('d M Y', strtotime($item['submitted_at']))) ?>
                            </div>
                        </div>
                        <p class="small text-body-secondary mb-2">
                            <?= $item['comment_text'] ? t_esc(t_excerpt($item['comment_text'], 160)) : 'No written comments.' ?>
                        </p>
                        <a href="<?= BASE_URL ?>teacher/feedback_detail.php?id=<?= (int) $item['feedback_id'] ?>" class="small text-decoration-none">
                            View full breakdown &rarr;
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
