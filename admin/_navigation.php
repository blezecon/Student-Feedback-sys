<?php
$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$adminLinks = [
    'admin/dashboard.php'        => 'Dashboard',
    'admin/courses/index.php'    => 'Courses',
    'admin/feedback/list.php'    => 'All Feedback',
    'admin/feedback/flagged.php' => 'Flagged Courses',
    'admin/users/index.php'      => 'User Verification',
    'admin/profile.php'          => 'My Profile',
];
$activeTarget = match (true) {
    str_ends_with($script, '/admin/feedback/detail.php') => 'admin/feedback/list.php',
    default => '',
};
?>
<nav aria-label="Admin portal" class="border-bottom pb-2 mb-4">
    <ul class="nav nav-pills flex-wrap gap-1">
        <?php foreach ($adminLinks as $path => $label):
            $isActive = $activeTarget === $path || str_ends_with($script, '/' . $path);
        ?>
            <li class="nav-item">
                <a class="nav-link <?= $isActive ? 'active' : 'text-body-secondary' ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>
                   href="<?= BASE_URL . $path ?>"><?= a_esc($label) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
