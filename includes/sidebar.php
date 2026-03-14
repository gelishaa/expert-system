<?php
$sidebar_role = $_SESSION['role'] ?? '';
$sidebar_username = $_SESSION['username'] ?? 'Користувач';
$roles_ukr = ['admin' => 'Адміністратор', 'expert' => 'Експерт', 'evaluator' => 'Оцінювач'];
$sidebar_role_name = $roles_ukr[$sidebar_role] ?? $sidebar_role;

$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="logo">
        <span style="color: var(--primary-blue);">●</span> Expert System
    </div>
    
    <ul class="nav-menu">
        <li><a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">Дашборд</a></li>
        
        <?php if ($sidebar_role === 'admin'): ?>
            <li><a href="create_test.php" class="<?= $current_page == 'create_test.php' ? 'active' : '' ?>">Створити тест</a></li>
            <li><a href="manage_tests.php" class="<?= $current_page == 'manage_tests.php' ? 'active' : '' ?>">Керування тестами</a></li>
            <li><a href="manage_users.php" class="<?= $current_page == 'manage_users.php' ? 'active' : '' ?>">Користувачі</a></li>
        <?php elseif ($sidebar_role === 'expert'): ?>
            <li><a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>">Мій профіль</a></li>
            <li><a href="tests_list.php" class="<?= $current_page == 'tests_list.php' ? 'active' : '' ?>">Пройти тести</a></li>
            <li><a href="my_results.php" class="<?= $current_page == 'my_results.php' ? 'active' : '' ?>">Мої результати</a></li>
        <?php elseif ($sidebar_role === 'evaluator'): ?>
            <li><a href="evaluate_list.php" class="<?= $current_page == 'evaluate_list.php' ? 'active' : '' ?>">Оцінити експертів</a></li>
        <?php endif; ?>
    </ul>

    <div class="user-profile-mini">
        <p style="margin: 0 0 5px 0; font-weight: 600; font-size: 14px;"><?= htmlspecialchars($sidebar_username) ?></p>
        <p style="margin: 0 0 15px 0; font-size: 12px; color: var(--gray);"><?= $sidebar_role_name ?></p>
        <a href="../logout.php" class="logout-btn">Вийти</a>
    </div>
</aside>