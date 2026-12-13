<?php
require_once __DIR__ . '/_helpers.php';

$adminId = (int) $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT name, email, phone, created_at FROM users WHERE user_id = ? AND role = 'admin'");
$stmt->execute([$adminId]);
$admin = $stmt->fetch();
if (!$admin) {
    http_response_code(403);
    exit('Admin account is unavailable.');
}

$name = $admin['name'];
$phone = (string) ($admin['phone'] ?? '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if (!csrf_valid()) {
        $errors[] = 'Your session token is invalid. Refresh and try again.';
    } elseif ($action === 'profile') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        if (!preg_match('/^[^\p{Cc}]{1,100}$/uD', $name)) {
            $errors[] = 'Enter a full name between 1 and 100 characters.';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9]{7,14}$/D', $phone) && !preg_match('/^[0-9]{7,15}$/D', $phone)) {
            $errors[] = 'Use 7–15 digits, or + followed by 7–14 digits.';
        }
        if (!$errors) {
            $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE user_id = ? AND role = 'admin'")
                ->execute([$name, $phone === '' ? null : $phone, $adminId]);
            $_SESSION['name'] = $name;
            set_flash('success', 'Admin profile updated successfully.');
            header('Location: ' . BASE_URL . 'admin/profile.php');
            exit;
        }
    } elseif ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if ($current === '') {
            $errors[] = 'Enter your current password.';
        }
        if (strlen($new) < 6 || strlen($new) > 72 || str_contains($new, "\0")) {
            $errors[] = 'New password must be 6–72 characters.';
        }
        if ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        }
        if ($new === $current) {
            $errors[] = 'Choose a different password from your current one.';
        }

        if (!$errors) {
            $pwStmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ? AND role = 'admin'");
            $pwStmt->execute([$adminId]);
            $hash = $pwStmt->fetchColumn();
            if (!$hash || !password_verify($current, $hash)) {
                $errors[] = 'Current password is incorrect.';
            } else {
                $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ? AND role = 'admin'")
                    ->execute([password_hash($new, PASSWORD_DEFAULT), $adminId]);
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);
                set_flash('success', 'Admin password changed successfully.');
                header('Location: ' . BASE_URL . 'admin/profile.php');
                exit;
            }
        }
    } else {
        $errors[] = 'Invalid profile action.';
    }
}

$pageTitle = 'Admin Profile';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>

<div class="mb-4">
    <div class="small text-uppercase fw-semibold text-danger mb-1">Admin Portal</div>
    <h1 class="h3 fw-bold mb-0">Admin Profile</h1>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $error): ?>
                <li><?= a_esc($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-1"><?= a_esc($admin['name']) ?></h2>
                <p class="small text-body-secondary mb-3"><?= a_esc($admin['email']) ?></p>
                <span class="badge bg-danger-subtle text-danger-emphasis mb-4">Administrator</span>
                <dl class="mb-0 small">
                    <dt class="text-body-secondary">Account Created</dt>
                    <dd class="fw-semibold mb-0"><?= a_esc(date('d M Y', strtotime($admin['created_at']))) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Contact Details</h2>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= a_esc(csrf_token()) ?>">
                    <input type="hidden" name="action" value="profile">
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="100" required value="<?= a_esc($name) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Contact Number (optional)</label>
                        <input type="tel" class="form-control" id="phone" name="phone" maxlength="15" value="<?= a_esc($phone) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Change Password</h2>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= a_esc(csrf_token()) ?>">
                    <input type="hidden" name="action" value="password">
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" minlength="6" maxlength="72" required>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" maxlength="72" required>
                    </div>
                    <button type="submit" class="btn btn-outline-primary">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
