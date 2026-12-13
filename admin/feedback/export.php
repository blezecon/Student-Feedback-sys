<?php
require_once __DIR__ . '/../_helpers.php';

$filters = a_feedback_filters();
$rows = a_feedback_rows($pdo, $filters);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="feedback-export-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fputcsv($out, [
    'Feedback ID',
    'Student Name',
    'Student Number',
    'Course Code',
    'Course Name',
    'Department',
    'Semester',
    'Section',
    'Teacher Name',
    'Average Rating',
    'Status',
    'Submitted At',
    'Comments',
], ',', '"', '');

foreach ($rows as $row) {
    fputcsv($out, [
        (int) $row['feedback_id'],
        a_csv_safe($row['student_name']),
        a_csv_safe($row['student_number'] ?? ''),
        a_csv_safe($row['course_code']),
        a_csv_safe($row['course_name']),
        a_csv_safe($row['department']),
        a_csv_safe($row['semester']),
        a_csv_safe($row['section']),
        a_csv_safe($row['teacher_name']),
        $row['avg_rating'] !== null ? number_format((float) $row['avg_rating'], 2) : 'N/A',
        a_csv_safe($row['status']),
        a_csv_safe($row['submitted_at']),
        a_csv_safe($row['comment_text'] ?? ''),
    ], ',', '"', '');
}
fclose($out);
exit;
