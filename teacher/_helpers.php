<?php
require_once __DIR__ . '/../includes/auth_check_teacher.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';

function t_esc(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function t_id(): int
{
    return (int) $_SESSION['user_id'];
}

function t_status_badge(string $status): string
{
    return match ($status) {
        'resolved' => 'success',
        'reviewed' => 'info',
        'submitted' => 'warning',
        default => 'secondary',
    };
}

function t_stars(?float $avg): string
{
    if ($avg === null) {
        return '—';
    }
    $filled = (int) round(max(0, min(5, $avg)));
    return str_repeat('★', $filled) . str_repeat('☆', 5 - $filled);
}

/** Guard against spreadsheet formula injection when exporting CSV cells. */
function t_csv_safe(mixed $value): string
{
    $str = (string) $value;
    if ($str !== '' && strpbrk($str[0], "=+-@\t\r") !== false) {
        return "'" . $str;
    }
    return $str;
}

function t_excerpt(string $text, int $limit = 150): string
{
    if (preg_match_all('/./us', $text, $chars) !== false && count($chars[0]) > $limit) {
        return implode('', array_slice($chars[0], 0, $limit)) . '...';
    }
    return $text;
}

/** Assigned courses for the teacher with submission counts and average ratings. */
function t_assigned_courses(PDO $pdo, int $teacherId): array
{
    $stmt = $pdo->prepare(
        "SELECT ca.assignment_id, c.course_id, c.course_code, c.course_name,
                c.department, c.semester, c.section,
                COUNT(DISTINCT f.feedback_id) AS feedback_count,
                ROUND(AVG(fa.rating), 2) AS avg_rating,
                COUNT(DISTINCT CASE WHEN f.status = 'submitted' THEN f.feedback_id END) AS submitted_count,
                COUNT(DISTINCT CASE WHEN f.status = 'reviewed' THEN f.feedback_id END) AS reviewed_count,
                COUNT(DISTINCT CASE WHEN f.status = 'resolved' THEN f.feedback_id END) AS resolved_count
         FROM course_assignments ca
         JOIN courses c ON c.course_id = ca.course_id
         LEFT JOIN feedback f ON f.assignment_id = ca.assignment_id
         LEFT JOIN feedback_answers fa ON fa.feedback_id = f.feedback_id
         WHERE ca.teacher_id = ? AND ca.is_active = 1
         GROUP BY ca.assignment_id, c.course_id, c.course_code, c.course_name, c.department, c.semester, c.section
         ORDER BY c.semester, c.course_code, c.section"
    );
    $stmt->execute([$teacherId]);
    return $stmt->fetchAll();
}

/** Feedback entries belonging to this teacher (optionally filtered to one assignment). */
function t_course_feedback(PDO $pdo, int $teacherId, ?int $assignmentId = null, int $limit = 0): array
{
    $sql = "SELECT f.feedback_id, f.assignment_id, f.status, f.submitted_at,
                   c.course_code, c.course_name, c.department, c.semester, c.section,
                   ROUND(AVG(fa.rating), 2) AS avg_rating,
                   MAX(NULLIF(TRIM(fa.answer_text), '')) AS comment_text
            FROM feedback f
            JOIN course_assignments ca ON ca.assignment_id = f.assignment_id
            JOIN courses c ON c.course_id = ca.course_id
            LEFT JOIN feedback_answers fa ON fa.feedback_id = f.feedback_id
            WHERE ca.teacher_id = ? AND ca.is_active = 1";
    $params = [$teacherId];
    if ($assignmentId !== null) {
        $sql .= ' AND ca.assignment_id = ?';
        $params[] = $assignmentId;
    }
    $sql .= ' GROUP BY f.feedback_id, f.assignment_id, f.status, f.submitted_at,
                       c.course_code, c.course_name, c.department, c.semester, c.section
              ORDER BY f.submitted_at DESC, f.feedback_id DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Single feedback detail owned by the teacher, including question-by-question answers. */
function t_feedback_detail(PDO $pdo, int $teacherId, int $feedbackId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT f.feedback_id, f.assignment_id, f.status, f.submitted_at,
                c.course_code, c.course_name, c.department, c.semester, c.section
         FROM feedback f
         JOIN course_assignments ca ON ca.assignment_id = f.assignment_id
         JOIN courses c ON c.course_id = ca.course_id
         WHERE f.feedback_id = ? AND ca.teacher_id = ? AND ca.is_active = 1'
    );
    $stmt->execute([$feedbackId, $teacherId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    $ansStmt = $pdo->prepare(
        'SELECT q.question_id, q.question, a.rating, a.answer_text
         FROM feedback_answers a
         JOIN questions q ON q.question_id = a.question_id
         WHERE a.feedback_id = ?
         ORDER BY q.question_id'
    );
    $ansStmt->execute([$feedbackId]);
    $row['answers'] = $ansStmt->fetchAll();
    return $row;
}
