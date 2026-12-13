<?php
require_once __DIR__ . '/../_helpers.php';

$threshold = 3.0;
$flaggedCourses = a_flagged_courses($pdo, $threshold);

$lowStmt = $pdo->prepare(
    "SELECT f.feedback_id, f.status, f.submitted_at,
            c.course_code, c.course_name, t.name AS teacher_name, s.name AS student_name,
            ROUND(AVG(fa.rating), 2) AS avg_rating,
            MAX(NULLIF(TRIM(fa.answer_text), '')) AS comment_text
     FROM feedback f
     JOIN users s ON s.user_id = f.student_id
     JOIN course_assignments ca ON ca.assignment_id = f.assignment_id
     JOIN courses c ON c.course_id = ca.course_id
     JOIN users t ON t.user_id = ca.teacher_id
     JOIN feedback_answers fa ON fa.feedback_id = f.feedback_id
     GROUP BY f.feedback_id, f.status, f.submitted_at,
              c.course_code, c.course_name, t.name, s.name
     HAVING AVG(fa.rating) < ?
     ORDER BY avg_rating ASC, f.submitted_at DESC"
);
$lowStmt->execute([$threshold]);
$lowEntries = $lowStmt->fetchAll();

$pageTitle = 'Flagged Courses';
require_once __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../_navigation.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="small text-uppercase fw-semibold text-danger mb-1">Admin Portal</div>
        <h1 class="h3 fw-bold mb-0">Flagged &amp; Low-Rated Courses</h1>
        <p class="text-body-secondary small mb-0">Courses or feedback averaging below <?= number_format($threshold, 1) ?> / 5.0.</p>
    </div>
    <a href="<?= BASE_URL ?>admin/feedback/list.php" class="btn btn-outline-primary">All Feedback</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5 fw-bold mb-3">Flagged Course Assignments (<?= count($flaggedCourses) ?>)</h2>
        <?php if (!$flaggedCourses): ?>
            <p class="text-body-secondary mb-0">No courses are currently below the <?= number_format($threshold, 1) ?> rating threshold.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Course</th>
                            <th>Department / Term</th>
                            <th>Instructor</th>
                            <th>Submissions</th>
                            <th>Average Rating</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($flaggedCourses as $fc): ?>
                            <tr>
                                <td class="fw-semibold"><?= a_esc($fc['course_code']) ?></td>
                                <td><?= a_esc($fc['course_name']) ?></td>
                                <td class="small"><?= a_esc($fc['department'] . ' · ' . $fc['semester'] . ' · Sec ' . $fc['section']) ?></td>
                                <td><?= a_esc($fc['teacher_name']) ?></td>
                                <td><?= (int) $fc['feedback_count'] ?></td>
                                <td><span class="badge bg-danger-subtle text-danger-emphasis"><?= number_format((float) $fc['avg_rating'], 2) ?>/5</span></td>
                                <td class="text-end">
                                    <a href="<?= BASE_URL ?>admin/feedback/list.php?course_id=<?= (int) $fc['course_id'] ?>"
                                       class="btn btn-sm btn-outline-danger">Inspect Feedback</a>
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
        <h2 class="h5 fw-bold mb-3">Low-Rated Feedback Entries (<?= count($lowEntries) ?>)</h2>
        <?php if (!$lowEntries): ?>
            <p class="text-body-secondary mb-0">No individual feedback entries are below <?= number_format($threshold, 1) ?>.</p>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($lowEntries as $item): ?>
                    <div class="list-group-item px-0 py-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <div>
                                <span class="badge bg-danger-subtle text-danger-emphasis me-2"><?= number_format((float) $item['avg_rating'], 2) ?>/5</span>
                                <strong><?= a_esc($item['course_code']) ?> &mdash; <?= a_esc($item['course_name']) ?></strong>
                                <span class="text-body-secondary small ms-2">Instructor: <?= a_esc($item['teacher_name']) ?></span>
                            </div>
                            <span class="badge bg-<?= a_status_badge($item['status']) ?>-subtle text-<?= a_status_badge($item['status']) ?>-emphasis">
                                <?= a_esc(ucfirst($item['status'])) ?>
                            </span>
                        </div>
                        <p class="small mb-2">
                            <?= $item['comment_text'] ? a_esc($item['comment_text']) : '<span class="text-body-secondary">No written comments.</span>' ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center small text-body-secondary">
                            <span>Student: <?= a_esc($item['student_name']) ?> &middot; <?= a_esc(date('d M Y', strtotime($item['submitted_at']))) ?></span>
                            <a href="<?= BASE_URL ?>admin/feedback/detail.php?id=<?= (int) $item['feedback_id'] ?>" class="text-decoration-none">Review &amp; Moderate &rarr;</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
