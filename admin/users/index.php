<?php
require_once __DIR__ . '/../_helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('danger', 'Invalid verification request.');
    } else {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, otp_code = NULL, otp_expiry = NULL WHERE user_id = ? AND role IN ('student', 'teacher') AND is_verified = 0");
        $stmt->execute([$userId]);
        if ($stmt->rowCount() === 1) {
            set_flash('success', 'User account verified successfully.');
        } else {
            set_flash('warning', 'Account was not pending verification or does not exist.');
        }
    }
    $view = ($_GET['view'] ?? '') === 'all' ? '?view=all' : '';
    header('Location: ' . BASE_URL . 'admin/users/index.php' . $view);
    exit;
}

$view = ($_GET['view'] ?? 'pending') === 'all' ? 'all' : 'pending';
$sql = "SELECT user_id, name, email, role, student_number, employee_id, department, is_verified, created_at
        FROM users
        WHERE role IN ('student', 'teacher')";
if ($view === 'pending') {
    $sql .= ' AND is_verified = 0';
}
$sql .= ' ORDER BY is_verified ASC, created_at DESC';
$users = $pdo->query($sql)->fetchAll();

$pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('student', 'teacher') AND is_verified = 0")->fetchColumn();

$pageTitle = 'User Verification';
require_once __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../_navigation.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <div class="small text-uppercase fw-semibold text-danger mb-1">Admin Portal</div>
        <h1 class="h3 fw-bold mb-0">Account Verification</h1>
    </div>
    <div class="btn-group" role="group" aria-label="User filter">
        <a href="<?= BASE_URL ?>admin/users/index.php?view=pending"
           class="btn btn-sm <?= $view === 'pending' ? 'btn-primary' : 'btn-outline-primary' ?>">
            Pending (<?= $pendingCount ?>)
        </a>
        <a href="<?= BASE_URL ?>admin/users/index.php?view=all"
           class="btn btn-sm <?= $view === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">
            All Students &amp; Teachers
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>ID</th>
                    <th>Department</th>
                    <th>Registered</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$users): ?>
                    <tr>
                        <td colspan="8" class="text-center text-body-secondary py-4">
                            <?= $view === 'pending' ? 'No accounts pending verification.' : 'No student or teacher accounts found.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-semibold"><?= a_esc($u['name']) ?></td>
                        <td><?= a_esc($u['email']) ?></td>
                        <td>
                            <span class="badge bg-<?= $u['role'] === 'teacher' ? 'success' : 'primary' ?>-subtle text-<?= $u['role'] === 'teacher' ? 'success' : 'primary' ?>-emphasis">
                                <?= a_esc(ucfirst($u['role'])) ?>
                            </span>
                        </td>
                        <td class="small"><?= a_esc($u['role'] === 'teacher' ? ($u['employee_id'] ?? '—') : ($u['student_number'] ?? '—')) ?></td>
                        <td><?= a_esc($u['department'] ?: '—') ?></td>
                        <td class="text-nowrap small"><?= a_esc(date('d M Y', strtotime($u['created_at']))) ?></td>
                        <td>
                            <?php if ($u['is_verified']): ?>
                                <span class="badge bg-success-subtle text-success-emphasis">Verified</span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if (!$u['is_verified']): ?>
                                <form method="POST" action="<?= BASE_URL ?>admin/users/index.php<?= $view === 'all' ? '?view=all' : '' ?>" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= a_esc(csrf_token()) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-success">Approve &amp; Verify</button>
                                </form>
                            <?php else: ?>
                                <span class="text-body-secondary small">&mdash;</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
