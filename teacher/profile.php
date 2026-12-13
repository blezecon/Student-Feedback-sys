<?php
require_once __DIR__ . '/_helpers.php';

$teacherId = t_id();
$stmt = $pdo->prepare("SELECT name, email, phone, employee_id, department, created_at FROM users WHERE user_id = ? AND role = 'teacher' AND is_verified = 1");
$stmt->execute([$teacherId]);
$teacher = $stmt->fetch();
if (!$teacher) {
    http_response_code(403);
    exit('Teacher account is unavailable.');
}

$name = $teacher['name'];
$phone = (string) ($teacher['phone'] ?? '');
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
            $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE user_id = ? AND role = 'teacher'")
                ->execute([$name, $phone === '' ? null : $phone, $teacherId]);
            $_SESSION['name'] = $name;
            set_flash('success', 'Profile updated successfully.');
            header('Location: ' . BASE_URL . 'teacher/profile.php');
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
            $pwStmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ? AND role = 'teacher'");
            $pwStmt->execute([$teacherId]);
            $hash = $pwStmt->fetchColumn();
            if (!$hash || !password_verify($current, $hash)) {
                $errors[] = 'Current password is incorrect.';
            } else {
                $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ? AND role = 'teacher'")
                    ->execute([password_hash($new, PASSWORD_DEFAULT), $teacherId]);
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);
                set_flash('success', 'Password changed successfully.');
                header('Location: ' . BASE_URL . 'teacher/profile.php');
                exit;
            }
        }
    } else {
        $errors[] = 'Invalid profile action.';
    }
}

$pageTitle = 'Teacher Profile';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_navigation.php';
?>

<div class="mb-4">
    <div class="small text-uppercase fw-semibold text-success mb-1">Teacher Portal</div>
    <h1 class="h3 fw-bold mb-0">My Profile</h1>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $error): ?>
                <li><?= t_esc($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-1"><?= t_esc($teacher['name']) ?></h2>
                <p class="small text-body-secondary mb-3"><?= t_esc($teacher['email']) ?></p>
                <div class="d-flex gap-2 mb-4">
                    <span class="badge bg-success-subtle text-success-emphasis">Teacher</span>
                    <span class="badge bg-primary-subtle text-primary-emphasis">Verified</span>
                </div>
                <dl class="mb-0 small">
                    <dt class="text-body-secondary">Employee ID</dt>
                    <dd class="fw-semibold mb-3"><?= t_esc($teacher['employee_id'] ?: 'Not provided') ?></dd>
                    <dt class="text-body-secondary">Department</dt>
                    <dd class="fw-semibold mb-3"><?= t_esc($teacher['department'] ?: 'Not provided') ?></dd>
                    <dt class="text-body-secondary">Member Since</dt>
                    <dd class="fw-semibold mb-0"><?= t_esc(date('d M Y', strtotime($teacher['created_at']))) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Personal Information</h2>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= t_esc(csrf_token()) ?>">
                    <input type="hidden" name="action" value="profile">
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="100" required value="<?= t_esc($name) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number (optional)</label>
                        <input type="tel" class="form-control" id="phone" name="phone" maxlength="15" value="<?= t_esc($phone) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Change Password</h2>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= t_esc(csrf_token()) ?>">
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
