<?php
require_once __DIR__ . '/../_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    set_flash('danger', 'Invalid status update request.');
    header('Location: ' . BASE_URL . 'admin/feedback/list.php');
    exit;
}

$feedbackId = (int) ($_POST['feedback_id'] ?? 0);
$newStatus = trim((string) ($_POST['status'] ?? ''));
$redirectToDetail = ($_POST['redirect'] ?? '') === 'detail';

$stmt = $pdo->prepare('SELECT status FROM feedback WHERE feedback_id = ?');
$stmt->execute([$feedbackId]);
$currentStatus = $stmt->fetchColumn();

if ($currentStatus === false) {
    set_flash('danger', 'Feedback record not found.');
    header('Location: ' . BASE_URL . 'admin/feedback/list.php');
    exit;
}

if (!in_array($newStatus, a_allowed_transitions($currentStatus), true)) {
    set_flash('danger', "Invalid status transition from '$currentStatus' to '$newStatus'.");
} else {
    $update = $pdo->prepare('UPDATE feedback SET status = ?, status_updated_at = CURRENT_TIMESTAMP
                             WHERE feedback_id = ? AND status = ?');
    $update->execute([$newStatus, $feedbackId, $currentStatus]);
    if ($update->rowCount()) {
        set_flash('success', 'Feedback #' . $feedbackId . ' marked as ' . ucfirst($newStatus) . '.');
    } else {
        set_flash('warning', 'Feedback changed. Check its current status before trying again.');
    }
}

$target = $redirectToDetail
    ? 'admin/feedback/detail.php?id=' . $feedbackId
    : 'admin/feedback/list.php';
header('Location: ' . BASE_URL . $target);
exit;
