<?php
const DEPARTMENTS = [
    'B.Tech in Computer Science & Engineering (CSE)',
    'B.Tech in CSE (Artificial Intelligence & Machine Learning)',
    'B.Tech in CSE (Data Science)',
    'B.Tech in CSE (Cyber Security)',
    'B.Tech in CSE (Internet of Things)',
    'B.Tech in Computer Science & Business Systems (CSBS)',
    'B.Tech in Information Technology (IT)',
    'B.Tech in Electronics & Communication Engineering (ECE)',
    'B.Tech in Electronics & Computer Science',
    'B.Tech in Electronics & Instrumentation Engineering',
    'B.Tech in Electrical Engineering',
    'B.Tech in Mechanical Engineering',
    'B.Tech in Civil Engineering',
    'B.Tech in Agriculture Engineering',
    'B.Tech in Food Technology',
    'B.Tech (Lateral Entry across engineering branches)',
    'BCA (Bachelor of Computer Applications)',
    'BBA (Bachelor of Business Administration)',
    'BBA in Hospital Management',
    'BHM / BHA (Bachelor in Hospital Management / Administration)',
    'B.Sc in Media Science',
    'MCA (Master of Computer Applications)',
    'MBA (Master of Business Administration)',
    'MHA (Master of Hospital Administration)',
    'M.Tech in Computer Science & Engineering (CSE)',
    'M.Tech in Electronics & Communication Engineering (ECE / VLSI & Microelectronics)',
    'Diploma in Computer Science & Technology',
    'Diploma in Electronics & Telecommunication Engineering',
];

function department_select(string $selected, ?string $existing = null): void
{
    $options = DEPARTMENTS;
    if ($existing && !in_array($existing, $options, true)) {
        $options[] = $existing;
    }
    ?>
    <select class="form-select" id="department" name="department" required>
        <option value="">Select Department</option>
        <?php foreach ($options as $option): ?>
            <option value="<?= htmlspecialchars($option) ?>" <?= $option === $selected ? 'selected' : '' ?>><?= htmlspecialchars($option) ?></option>
        <?php endforeach; ?>
    </select>
    <?php
}
