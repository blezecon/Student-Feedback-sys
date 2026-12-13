<?php
require_once __DIR__ . '/../includes/auth_check_admin.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

function a_esc(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function a_status_badge(string $status): string
{
    return match ($status) {
        'resolved' => 'success',
        'reviewed' => 'info',
        'submitted' => 'warning',
        default => 'secondary',
    };
}

/** Valid forward transitions in the moderation workflow. */
function a_allowed_transitions(string $currentStatus): array
{
    return match ($currentStatus) {
        'submitted' => ['reviewed', 'resolved'],
        'reviewed' => ['resolved'],
        default => [],
    };
}

/** Guard against spreadsheet formula injection when exporting CSV cells. */
function a_csv_safe(mixed $value): string
{
    $str = (string) $value;
    if ($str !== '' && strpbrk($str[0], "=+-@\t\r") !== false) {
        return "'" . $str;
    }
    return $str;
}

function a_feedback_filters(): array
{
    $status = trim((string) ($_GET['status'] ?? ''));
    if (!in_array($status, ['submitted', 'reviewed', 'resolved'], true)) {
        $status = '';
    }
    return [
        'status'     => $status,
        'course_id'  => max(0, (int) ($_GET['course_id'] ?? 0)),
        'teacher_id' => max(0, (int) ($_GET['teacher_id'] ?? 0)),
    ];
}

/** Fetch feedback rows with optional status, course, and teacher filters. */
function a_feedback_rows(PDO $pdo, array $filters = []): array
{
    $sql = "SELECT f.feedback_id, f.status, f.submitted_at,
                   s.user_id AS student_id, s.name AS student_name, s.student_number,
                   c.course_id, c.course_code, c.course_name, c.department, c.semester, c.section,
                   t.user_id AS teacher_id, t.name AS teacher_name,
                   ROUND(AVG(fa.rating), 2) AS avg_rating,
                   MAX(NULLIF(TRIM(fa.answer_text), '')) AS comment_text
            FROM feedback f
            JOIN users s ON s.user_id = f.student_id
            JOIN course_assignments ca ON ca.assignment_id = f.assignment_id
            JOIN courses c ON c.course_id = ca.course_id
            JOIN users t ON t.user_id = ca.teacher_id
            LEFT JOIN feedback_answers fa ON fa.feedback_id = f.feedback_id
            WHERE 1 = 1";
    $params = [];

    if (($filters['status'] ?? '') !== '') {
        $sql .= ' AND f.status = ?';
        $params[] = $filters['status'];
    }
    if (($filters['course_id'] ?? 0) > 0) {
        $sql .= ' AND c.course_id = ?';
        $params[] = (int) $filters['course_id'];
    }
    if (($filters['teacher_id'] ?? 0) > 0) {
        $sql .= ' AND t.user_id = ?';
        $params[] = (int) $filters['teacher_id'];
    }

    $sql .= ' GROUP BY f.feedback_id, f.status, f.submitted_at,
                       s.user_id, s.name, s.student_number,
                       c.course_id, c.course_code, c.course_name, c.department, c.semester, c.section,
                       t.user_id, t.name
              ORDER BY f.submitted_at DESC, f.feedback_id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Course assignments whose average rating is below the quality threshold. */
function a_flagged_courses(PDO $pdo, float $threshold = 3.0): array
{
    $stmt = $pdo->prepare(
        'SELECT ca.assignment_id, c.course_id, c.course_code, c.course_name,
                c.department, c.semester, c.section,
                t.user_id AS teacher_id, t.name AS teacher_name,
                COUNT(DISTINCT f.feedback_id) AS feedback_count,
                ROUND(AVG(fa.rating), 2) AS avg_rating
         FROM course_assignments ca
         JOIN courses c ON c.course_id = ca.course_id
         JOIN users t ON t.user_id = ca.teacher_id
         JOIN feedback f ON f.assignment_id = ca.assignment_id
         JOIN feedback_answers fa ON fa.feedback_id = f.feedback_id
         GROUP BY ca.assignment_id, c.course_id, c.course_code, c.course_name,
                  c.department, c.semester, c.section, t.user_id, t.name
         HAVING AVG(fa.rating) < ?
         ORDER BY avg_rating ASC, feedback_count DESC'
    );
    $stmt->execute([$threshold]);
    return $stmt->fetchAll();
}
