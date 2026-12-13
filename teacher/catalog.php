<?php
require_once __DIR__ . '/_helpers.php';

$courses = t_assigned_courses($pdo, t_id());
$search = trim((string) ($_GET['search'] ?? ''));
$semester = trim((string) ($_GET['semester'] ?? ''));

$semesters = array_values(array_unique(array_column($courses, 'semester')));
sort($semesters);

$filtered = array_filter($courses, static function (array $c) use ($search, $semester): bool {
    if ($semester !== '' && $c['semester'] !== $semester) {
        return false;
    }
    if ($search !== '') {
        $haystack = $c['course_code'] . ' ' . $c['course_name'];
        return stripos($haystack, $search) !== false;
    }
    return true;
});

$pageTitle = 'My Courses';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="small text-uppercase fw-semibold text-success mb-1">Teacher Portal</div>
        <h1 class="h3 fw-bold mb-0">My Assigned Courses</h1>
    </div>
    <a href="<?= BASE_URL ?>teacher/reports.php" class="btn btn-outline-success">Summary Reports</a>
</div>

<form method="GET" class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label for="search" class="form-label small">Search</label>
                <input type="text" class="form-control" id="search" name="search" placeholder="Course code or name" value="<?= t_esc($search) ?>">
            </div>
            <div class="col-6 col-md-4">
                <label for="semester" class="form-label small">Semester</label>
                <select class="form-select" id="semester" name="semester">
                    <option value="">All semesters</option>
                    <?php foreach ($semesters as $sem): ?>
                        <option value="<?= t_esc($sem) ?>" <?= $sem === $semester ? 'selected' : '' ?>><?= t_esc($sem) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                <a href="<?= BASE_URL ?>teacher/catalog.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Course Name</th>
                    <th>Department</th>
                    <th>Semester</th>
                    <th>Section</th>
                    <th>Submissions</th>
                    <th>Average Rating</th>
                    <th class="text-end">Details</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$filtered): ?>
                    <tr>
                        <td colspan="8" class="text-center text-body-secondary py-4">No assigned courses match your filter.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($filtered as $course): $avg = $course['avg_rating'] !== null ? (float) $course['avg_rating'] : null; ?>
                    <tr>
                        <td class="fw-semibold"><?= t_esc($course['course_code']) ?></td>
                        <td><?= t_esc($course['course_name']) ?></td>
                        <td><?= t_esc($course['department']) ?></td>
                        <td><?= t_esc($course['semester']) ?></td>
                        <td><?= t_esc($course['section']) ?></td>
                        <td><?= (int) $course['feedback_count'] ?></td>
                        <td class="text-nowrap">
                            <?php if ($avg !== null): ?>
                                <span class="text-warning"><?= t_stars($avg) ?></span>
                                <span class="fw-semibold ms-1"><?= number_format($avg, 2) ?>/5</span>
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
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
