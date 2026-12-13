<?php
require_once __DIR__ . '/_helpers.php';

$courses = t_assigned_courses($pdo, t_id());

if (($_GET['download'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="teacher-feedback-report.csv"');
    header('Cache-Control: no-store');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Course Code', 'Course Name', 'Department', 'Semester', 'Section', 'Submissions', 'Average Rating', 'Submitted', 'Reviewed', 'Resolved'], ',', '"', '');
    foreach ($courses as $c) {
        fputcsv($out, [
            t_csv_safe($c['course_code']),
            t_csv_safe($c['course_name']),
            t_csv_safe($c['department']),
            t_csv_safe($c['semester']),
            t_csv_safe($c['section']),
            (int) $c['feedback_count'],
            $c['avg_rating'] !== null ? number_format((float) $c['avg_rating'], 2) : 'N/A',
            (int) $c['submitted_count'],
            (int) $c['reviewed_count'],
            (int) $c['resolved_count'],
        ], ',', '"', '');
    }
    fclose($out);
    exit;
}

$pageTitle = 'Feedback Summary Reports';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="small text-uppercase fw-semibold text-success mb-1">Teacher Portal</div>
        <h1 class="h3 fw-bold mb-0">Feedback Summary Report</h1>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>teacher/reports.php?download=csv" class="btn btn-success">Download CSV</a>
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">Print Report</button>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Course</th>
                    <th>Department</th>
                    <th>Semester</th>
                    <th>Section</th>
                    <th>Total Feedback</th>
                    <th>Submitted</th>
                    <th>Reviewed</th>
                    <th>Resolved</th>
                    <th>Avg Rating</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$courses): ?>
                    <tr>
                        <td colspan="10" class="text-center text-body-secondary py-4">No assigned courses to report.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($courses as $c): ?>
                    <tr>
                        <td class="fw-semibold"><?= t_esc($c['course_code']) ?></td>
                        <td><?= t_esc($c['course_name']) ?></td>
                        <td><?= t_esc($c['department']) ?></td>
                        <td><?= t_esc($c['semester']) ?></td>
                        <td><?= t_esc($c['section']) ?></td>
                        <td><?= (int) $c['feedback_count'] ?></td>
                        <td><?= (int) $c['submitted_count'] ?></td>
                        <td><?= (int) $c['reviewed_count'] ?></td>
                        <td><?= (int) $c['resolved_count'] ?></td>
                        <td class="fw-semibold">
                            <?= $c['avg_rating'] !== null ? number_format((float) $c['avg_rating'], 2) . '/5' : '—' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
