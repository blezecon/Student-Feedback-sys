<?php
require_once __DIR__ . '/_helpers.php';

$studentId = (int) $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT department, semester, section FROM users WHERE user_id = ? AND role = 'student' AND is_verified = 1");
$stmt->execute([$studentId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$student) {
    http_response_code(403);
    exit('Student account is unavailable.');
}

$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';

$sql = "SELECT c.course_code, c.course_name, c.department, c.semester, c.section,
               ca.assignment_id, u.name AS teacher_name, f.feedback_id, f.status AS feedback_status
        FROM courses c
        JOIN users s ON s.user_id = ? AND s.role = 'student' AND s.is_verified = 1
        LEFT JOIN course_assignments ca ON ca.course_id = c.course_id AND ca.is_active = 1
        LEFT JOIN users u ON u.user_id = ca.teacher_id AND u.role = 'teacher' AND u.is_verified = 1
        LEFT JOIN feedback f ON f.assignment_id = ca.assignment_id AND f.student_id = s.user_id
        WHERE " . STUDENT_CLASS_MATCH;
$params = [$studentId];
if ($search !== '') {
    $sql .= ' AND (c.course_code LIKE ? OR c.course_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$stmt = $pdo->prepare($sql . ' ORDER BY c.course_code, u.name');
$stmt->execute($params);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Course Catalog';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="small text-uppercase fw-semibold text-primary mb-2">Student portal</div>
        <h1 class="h3 fw-bold mb-1">Course Catalog</h1>
        <?php if (in_array('', array_map('trim', array_map('strval', $student)), true)): ?>
            <p class="text-body-secondary mb-0">Contact your administrator to complete your department, semester and section before viewing courses.</p>
        <?php else: ?>
            <p class="text-body-secondary mb-0"><?= student_escape($student['department']) ?> · <?= student_escape($student['semester']) ?> · Section <?= student_escape($student['section']) ?></p>
        <?php endif; ?>
    </div>
    <a href="<?= BASE_URL ?>student/dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
</div>

<form method="GET" class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md">
                <label for="search" class="form-label small">Search</label>
                <div class="input-group"><span class="input-group-text" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg></span><input type="search" class="form-control" id="search" name="search" placeholder="Course name or code" value="<?= htmlspecialchars($search) ?>"></div>
            </div>
            <div class="col-12 col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary w-100">Search</button>
                <a href="<?= BASE_URL ?>student/catalog.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </div>
</form>

<div id="catalog-results">
<div role="status" class="small text-body-secondary mb-3"><strong><?= count($courses) ?></strong> <?= count($courses) === 1 ? 'result' : 'results' ?> found</div>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th scope="col">Code</th><th scope="col">Course</th><th scope="col">Department</th><th scope="col">Semester</th><th scope="col">Section</th><th scope="col">Teacher</th><th scope="col">Feedback</th></tr>
            </thead>
            <tbody>
                <?php if (!$courses): ?>
                    <tr><td colspan="7" class="text-center text-body-secondary py-4">No matching courses for your section.</td></tr>
                <?php endif; ?>
                <?php foreach ($courses as $course): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($course['course_code']) ?></td>
                        <td><?= htmlspecialchars($course['course_name']) ?></td>
                        <td><?= student_escape($course['department']) ?></td>
                        <td><?= htmlspecialchars($course['semester']) ?></td>
                        <td><?= htmlspecialchars($course['section']) ?></td>
                        <td><?= htmlspecialchars($course['teacher_name'] ?? 'Unassigned') ?></td>
                        <td>
                            <?php if ($course['feedback_id'] !== null): ?>
                                <span class="portal-status portal-status-<?= student_status_class($course['feedback_status']) ?>"><?= student_escape(ucfirst($course['feedback_status'])) ?></span>
                            <?php elseif (!$course['teacher_name'] || !$course['assignment_id']): ?>
                                <span class="text-body-secondary small">Not assigned</span>
                            <?php else: ?>
                                <a class="btn btn-sm btn-outline-primary text-nowrap" href="<?= BASE_URL ?>student/feedback_submit.php?assignment_id=<?= (int) $course['assignment_id'] ?>">Give Feedback</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>


</div>
<script src="<?= BASE_URL ?>assets/js/student-catalog.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
