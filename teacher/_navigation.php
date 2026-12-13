<?php
$teacherPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$activeTeacherPage = $teacherPage === 'feedback_detail.php' ? 'catalog.php' : $teacherPage;
$teacherLinks = [
    'dashboard.php' => 'Dashboard',
    'catalog.php'   => 'My Courses',
    'reports.php'   => 'Reports',
    'profile.php'   => 'My Profile',
];
?>
<nav aria-label="Teacher portal" class="border-bottom pb-2 mb-4">
    <ul class="nav nav-pills flex-wrap gap-1">
        <?php foreach ($teacherLinks as $file => $label): ?>
            <li class="nav-item">
                <a class="nav-link <?= $activeTeacherPage === $file ? 'active' : 'text-body-secondary' ?>"
                   <?= $activeTeacherPage === $file ? 'aria-current="page"' : '' ?>
                   href="<?= BASE_URL ?>teacher/<?= $file ?>"><?= t_esc($label) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
