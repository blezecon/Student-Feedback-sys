<?php
require_once __DIR__ . '/_helpers.php';

$teacherId = t_id();
$feedbackId = (int) ($_GET['id'] ?? 0);
$assignmentId = (int) ($_GET['assignment_id'] ?? 0);

if ($feedbackId > 0) {
    $detail = t_feedback_detail($pdo, $teacherId, $feedbackId);
    if (!$detail) {
        set_flash('danger', 'Feedback entry not found or not assigned to you.');
        header('Location: ' . BASE_URL . 'teacher/catalog.php');
        exit;
    }
    $answers = $detail['answers'];
    $avg = $answers ? array_sum(array_column($answers, 'rating')) / count($answers) : null;
    $generalComment = trim((string) ($answers[0]['answer_text'] ?? ''));

    $pageTitle = 'Feedback Detail';
    require_once __DIR__ . '/../includes/header.php';
    require __DIR__ . '/_navigation.php';
    ?>
    <div class="mb-3">
        <a href="<?= BASE_URL ?>teacher/feedback_detail.php?assignment_id=<?= (int) $detail['assignment_id'] ?>" class="text-decoration-none small">&larr; Back to Course Feedback</a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <div class="small text-body-secondary mb-1">
                        <?= t_esc($detail['course_code']) ?> &middot; <?= t_esc($detail['department']) ?> &middot; <?= t_esc($detail['semester']) ?> (Sec <?= t_esc($detail['section']) ?>)
                    </div>
                    <h1 class="h4 fw-bold mb-2"><?= t_esc($detail['course_name']) ?></h1>
                    <div class="d-flex flex-wrap align-items-center gap-2 small">
                        <span class="badge bg-<?= t_status_badge($detail['status']) ?>-subtle text-<?= t_status_badge($detail['status']) ?>-emphasis">
                            <?= t_esc(ucfirst($detail['status'])) ?>
                        </span>
                        <span class="text-body-secondary">Submitted: <?= t_esc(date('d M Y, H:i', strtotime($detail['submitted_at']))) ?></span>
                        <span class="text-body-secondary">&middot; Anonymous Student Submission #<?= (int) $detail['feedback_id'] ?></span>
                    </div>
                </div>
                <div class="text-md-end">
                    <div class="small text-body-secondary">Submission Average</div>
                    <div class="h3 fw-bold mb-0"><?= $avg !== null ? number_format($avg, 2) . ' / 5' : '—' ?></div>
                    <div class="small text-warning"><?= t_stars($avg) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Question-by-Question Breakdown</h2>
            <?php if (!$answers): ?>
                <p class="text-body-secondary mb-0">No question ratings recorded.</p>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($answers as $i => $ans): $rating = (int) $ans['rating']; ?>
                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <span class="fw-semibold"><?= $i + 1 ?>. <?= t_esc($ans['question']) ?></span>
                                <span class="text-nowrap">
                                    <span class="text-warning"><?= t_stars((float) $rating) ?></span>
                                    <strong class="ms-1"><?= $rating ?>/5</strong>
                                </span>
                            </div>
                            <?php if ($i > 0 && trim((string) $ans['answer_text']) !== ''): ?>
                                <p class="small text-body-secondary mb-0 mt-2"><?= nl2br(t_esc($ans['answer_text'])) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-2">Student Comments</h2>
            <p class="mb-0"><?= $generalComment !== '' ? nl2br(t_esc($generalComment)) : '<span class="text-body-secondary">No written comments provided.</span>' ?></p>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

if ($assignmentId <= 0) {
    set_flash('warning', 'Select a course or feedback entry to view.');
    header('Location: ' . BASE_URL . 'teacher/catalog.php');
    exit;
}

$courseStmt = $pdo->prepare(
    'SELECT ca.assignment_id, c.course_code, c.course_name, c.department, c.semester, c.section
     FROM course_assignments ca
     JOIN courses c ON c.course_id = ca.course_id
     WHERE ca.assignment_id = ? AND ca.teacher_id = ? AND ca.is_active = 1'
);
$courseStmt->execute([$assignmentId, $teacherId]);
$course = $courseStmt->fetch();

if (!$course) {
    set_flash('danger', 'Course assignment not found.');
    header('Location: ' . BASE_URL . 'teacher/catalog.php');
    exit;
}

$qStmt = $pdo->prepare(
    'SELECT q.question_id, q.question, ROUND(AVG(a.rating), 2) AS avg_rating, COUNT(a.answer_id) AS responses
     FROM feedback f
     JOIN feedback_answers a ON a.feedback_id = f.feedback_id
     JOIN questions q ON q.question_id = a.question_id
     WHERE f.assignment_id = ?
     GROUP BY q.question_id, q.question
     ORDER BY q.question_id'
);
$qStmt->execute([$assignmentId]);
$questionStats = $qStmt->fetchAll();

$entries = t_course_feedback($pdo, $teacherId, $assignmentId);
$totalRatings = array_filter(array_column($entries, 'avg_rating'), static fn($v) => $v !== null);
$courseAvg = $totalRatings ? array_sum($totalRatings) / count($totalRatings) : null;

$pageTitle = $course['course_code'] . ' Feedback';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>

<div class="mb-3">
    <a href="<?= BASE_URL ?>teacher/catalog.php" class="text-decoration-none small">&larr; Back to My Courses</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="small text-body-secondary mb-1">
                    <?= t_esc($course['course_code']) ?> &middot; <?= t_esc($course['department']) ?> &middot; <?= t_esc($course['semester']) ?> (Sec <?= t_esc($course['section']) ?>)
                </div>
                <h1 class="h4 fw-bold mb-1"><?= t_esc($course['course_name']) ?></h1>
                <div class="small text-body-secondary"><?= count($entries) ?> student feedback submission(s)</div>
            </div>
            <div class="text-md-end">
                <div class="small text-body-secondary">Course Average</div>
                <div class="h3 fw-bold mb-0"><?= $courseAvg !== null ? number_format($courseAvg, 2) . ' / 5' : '—' ?></div>
                <div class="small text-warning"><?= t_stars($courseAvg) ?></div>
            </div>
        </div>
    </div>
</div>

<?php if ($questionStats): ?>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3">Question Averages</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Question</th>
                        <th class="text-end">Avg Rating</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($questionStats as $qs): $qAvg = (float) $qs['avg_rating']; ?>
                        <tr>
                            <td><?= t_esc($qs['question']) ?></td>
                            <td class="text-end text-nowrap">
                                <span class="text-warning"><?= t_stars($qAvg) ?></span>
                                <strong class="ms-1"><?= number_format($qAvg, 2) ?>/5</strong>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3">Student Feedback Submissions</h2>
        <?php if (!$entries): ?>
            <p class="text-body-secondary mb-0">No feedback has been submitted for this course yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Submitted</th>
                            <th>Avg Rating</th>
                            <th>Status</th>
                            <th>Comments</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entries as $entry): ?>
                            <tr>
                                <td class="text-nowrap"><?= t_esc(date('d M Y, H:i', strtotime($entry['submitted_at']))) ?></td>
                                <td class="text-nowrap">
                                    <?= $entry['avg_rating'] !== null ? number_format((float) $entry['avg_rating'], 2) . '/5' : '—' ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= t_status_badge($entry['status']) ?>-subtle text-<?= t_status_badge($entry['status']) ?>-emphasis">
                                        <?= t_esc(ucfirst($entry['status'])) ?>
                                    </span>
                                </td>
                                <td class="small">
                                    <?= $entry['comment_text'] ? t_esc(t_excerpt($entry['comment_text'], 120)) : '<span class="text-body-secondary">None</span>' ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= BASE_URL ?>teacher/feedback_detail.php?id=<?= (int) $entry['feedback_id'] ?>"
                                       class="btn btn-sm btn-outline-primary">Breakdown</a>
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
