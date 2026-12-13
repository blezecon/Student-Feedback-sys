<?php
require_once __DIR__ . '/../_helpers.php';

$filters = a_feedback_filters();
$rows = a_feedback_rows($pdo, $filters);

$courses = $pdo->query('SELECT course_id, course_code, course_name, semester FROM courses ORDER BY course_code, semester')->fetchAll();
$teachers = $pdo->query("SELECT user_id, name FROM users WHERE role = 'teacher' ORDER BY name")->fetchAll();

$exportQuery = http_build_query(array_filter($filters, static fn($v) => $v !== '' && $v !== 0));
$exportUrl = BASE_URL . 'admin/feedback/export.php' . ($exportQuery !== '' ? '?' . $exportQuery : '');

$pageTitle = 'All Feedback';
require_once __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../_navigation.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="small text-uppercase fw-semibold text-danger mb-1">Admin Portal</div>
        <h1 class="h3 fw-bold mb-0">Feedback Moderation</h1>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>admin/feedback/flagged.php" class="btn btn-outline-danger">Flagged Courses</a>
        <a href="<?= a_esc($exportUrl) ?>" class="btn btn-success">Export CSV</a>
    </div>
</div>

<form method="GET" class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label for="status" class="form-label small">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All statuses</option>
                    <?php foreach (['submitted', 'reviewed', 'resolved'] as $st): ?>
                        <option value="<?= $st ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label for="course_id" class="form-label small">Course</label>
                <select class="form-select" id="course_id" name="course_id">
                    <option value="0">All courses</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int) $c['course_id'] ?>" <?= $filters['course_id'] === (int) $c['course_id'] ? 'selected' : '' ?>>
                            <?= a_esc($c['course_code'] . ' - ' . $c['course_name'] . ' (' . $c['semester'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label for="teacher_id" class="form-label small">Teacher</label>
                <select class="form-select" id="teacher_id" name="teacher_id">
                    <option value="0">All teachers</option>
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= (int) $t['user_id'] ?>" <?= $filters['teacher_id'] === (int) $t['user_id'] ? 'selected' : '' ?>>
                            <?= a_esc($t['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                <a href="<?= BASE_URL ?>admin/feedback/list.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student</th>
                    <th>Course</th>
                    <th>Teacher</th>
                    <th>Rating</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="8" class="text-center text-body-secondary py-4">No feedback records found.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($rows as $row): $nextStatuses = a_allowed_transitions($row['status']); ?>
                    <tr>
                        <td class="text-body-secondary">#<?= (int) $row['feedback_id'] ?></td>
                        <td>
                            <div class="fw-semibold"><?= a_esc($row['student_name']) ?></div>
                            <small class="text-body-secondary"><?= a_esc($row['student_number'] ?? '—') ?></small>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= a_esc($row['course_code']) ?></div>
                            <small class="text-body-secondary"><?= a_esc($row['course_name']) ?></small>
                        </td>
                        <td><?= a_esc($row['teacher_name']) ?></td>
                        <td class="fw-semibold text-nowrap">
                            <?= $row['avg_rating'] !== null ? number_format((float) $row['avg_rating'], 2) . '/5' : '—' ?>
                        </td>
                        <td>
                            <span class="badge bg-<?= a_status_badge($row['status']) ?>-subtle text-<?= a_status_badge($row['status']) ?>-emphasis">
                                <?= a_esc(ucfirst($row['status'])) ?>
                            </span>
                        </td>
                        <td class="text-nowrap small"><?= a_esc(date('d M Y, H:i', strtotime($row['submitted_at']))) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= BASE_URL ?>admin/feedback/detail.php?id=<?= (int) $row['feedback_id'] ?>"
                               class="btn btn-sm btn-outline-primary">View</a>
                            <?php foreach ($nextStatuses as $next): ?>
                                <form method="POST" action="<?= BASE_URL ?>admin/feedback/update_status.php" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= a_esc(csrf_token()) ?>">
                                    <input type="hidden" name="feedback_id" value="<?= (int) $row['feedback_id'] ?>">
                                    <input type="hidden" name="status" value="<?= a_esc($next) ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-<?= $next === 'resolved' ? 'success' : 'info' ?>">
                                        Mark <?= a_esc(ucfirst($next)) ?>
                                    </button>
                                </form>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
