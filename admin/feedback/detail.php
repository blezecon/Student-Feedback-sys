<?php
require_once __DIR__ . '/../_helpers.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT f.feedback_id, f.status, f.submitted_at,
            s.name AS student_name, s.student_number, s.email AS student_email,
            c.course_code, c.course_name, c.department, c.semester, c.section,
            t.name AS teacher_name, t.employee_id
     FROM feedback f
     JOIN users s ON s.user_id = f.student_id
     JOIN course_assignments ca ON ca.assignment_id = f.assignment_id
     JOIN courses c ON c.course_id = ca.course_id
     JOIN users t ON t.user_id = ca.teacher_id
     WHERE f.feedback_id = ?'
);
$stmt->execute([$id]);
$entry = $stmt->fetch();

if (!$entry) {
    set_flash('danger', 'Feedback entry not found.');
    header('Location: ' . BASE_URL . 'admin/feedback/list.php');
    exit;
}

$ansStmt = $pdo->prepare(
    'SELECT q.question, a.rating, a.answer_text
     FROM feedback_answers a
     JOIN questions q ON q.question_id = a.question_id
     WHERE a.feedback_id = ?
     ORDER BY q.question_id'
);
$ansStmt->execute([$id]);
$answers = $ansStmt->fetchAll();

$avg = $answers ? array_sum(array_column($answers, 'rating')) / count($answers) : null;
$comments = trim((string) ($answers[0]['answer_text'] ?? ''));
$nextStatuses = a_allowed_transitions($entry['status']);

$pageTitle = 'Feedback #' . $id;
require_once __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../_navigation.php';
?>

<div class="mb-3">
    <a href="<?= BASE_URL ?>admin/feedback/list.php" class="text-decoration-none small">&larr; Back to All Feedback</a>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="small text-body-secondary">Feedback #<?= (int) $entry['feedback_id'] ?> &middot; <?= a_esc($entry['course_code']) ?></div>
                        <h1 class="h4 fw-bold mb-1"><?= a_esc($entry['course_name']) ?></h1>
                        <div class="small text-body-secondary">
                            <?= a_esc($entry['department']) ?> &middot; <?= a_esc($entry['semester']) ?> &middot; Sec <?= a_esc($entry['section']) ?>
                        </div>
                    </div>
                    <span class="badge bg-<?= a_status_badge($entry['status']) ?>-subtle text-<?= a_status_badge($entry['status']) ?>-emphasis fs-6">
                        <?= a_esc(ucfirst($entry['status'])) ?>
                    </span>
                </div>

                <dl class="row small mb-0">
                    <dt class="col-sm-3 text-body-secondary">Student</dt>
                    <dd class="col-sm-9"><?= a_esc($entry['student_name']) ?> (<?= a_esc($entry['student_number'] ?: $entry['student_email']) ?>)</dd>
                    <dt class="col-sm-3 text-body-secondary">Instructor</dt>
                    <dd class="col-sm-9"><?= a_esc($entry['teacher_name']) ?><?= $entry['employee_id'] ? ' (' . a_esc($entry['employee_id']) . ')' : '' ?></dd>
                    <dt class="col-sm-3 text-body-secondary">Submitted</dt>
                    <dd class="col-sm-9 mb-0"><?= a_esc(date('d M Y, H:i', strtotime($entry['submitted_at']))) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="small text-body-secondary">Overall Average Rating</div>
                    <div class="display-6 fw-bold mb-3"><?= $avg !== null ? number_format($avg, 2) . ' <span class="fs-6 text-body-secondary">/ 5</span>' : '—' ?></div>
                </div>

                <?php if ($nextStatuses): ?>
                    <form method="POST" action="<?= BASE_URL ?>admin/feedback/update_status.php">
                        <input type="hidden" name="csrf_token" value="<?= a_esc(csrf_token()) ?>">
                        <input type="hidden" name="feedback_id" value="<?= (int) $entry['feedback_id'] ?>">
                        <input type="hidden" name="redirect" value="detail">
                        <label for="status" class="form-label small fw-semibold">Update Moderation Status</label>
                        <div class="d-flex gap-2">
                            <select name="status" id="status" class="form-select">
                                <?php foreach ($nextStatuses as $next): ?>
                                    <option value="<?= a_esc($next) ?>"><?= a_esc(ucfirst($next)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary text-nowrap">Update</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-success small mb-0">This feedback has been resolved.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3">Question Ratings</h2>
        <?php if (!$answers): ?>
            <p class="text-body-secondary mb-0">No question ratings recorded.</p>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($answers as $i => $ans): ?>
                    <div class="list-group-item px-0 py-3">
                        <div class="d-flex justify-content-between gap-2">
                            <span class="fw-semibold"><?= $i + 1 ?>. <?= a_esc($ans['question']) ?></span>
                            <strong><?= (int) $ans['rating'] ?>/5</strong>
                        </div>
                        <?php if ($i > 0 && trim((string) $ans['answer_text']) !== ''): ?>
                            <p class="small text-body-secondary mb-0 mt-2"><?= nl2br(a_esc($ans['answer_text'])) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-2">Written Comments</h2>
        <p class="mb-0"><?= $comments !== '' ? nl2br(a_esc($comments)) : '<span class="text-body-secondary">No written comments recorded.</span>' ?></p>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
