<?php
$sidebar_role = $_SESSION['role'] ?? '';
$sidebar_username = $_SESSION['username'] ?? 'Користувач';
$current_page = basename($_SERVER['PHP_SELF']);
$roles_ukr = [
    'admin' => 'Адміністратор',
    'expert' => 'Експерт',
    'evaluator' => 'Оцінювач'
];
$sidebar_role_name = $roles_ukr[$sidebar_role] ?? $sidebar_role;
?>
<script>
    if (localStorage.getItem('theme') === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
    }
</script>
<aside class="sidebar">
   <div class="logo">
        <a href="dashboard.php" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 8px;">
            <span style="color: var(--primary-blue);">●</span> Expert System
        </a>
    </div>
    
    <ul class="nav-menu">
        <li><a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">Дашборд</a></li>
        
        <?php if ($sidebar_role === 'admin'): ?>
            <li><a href="create_test.php" class="<?= $current_page == 'create_test.php' ? 'active' : '' ?>">Створити тест</a></li>
            <li><a href="manage_tests.php" class="<?= $current_page == 'manage_tests.php' ? 'active' : '' ?>">Керування тестами</a></li>
            <li><a href="../pages/manage_criteria.php">Критерії </a></li>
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
        
        <button id="theme-toggle" style="background: transparent; border: 1px solid var(--gray-light); color: var(--dark); padding: 8px; border-radius: var(--radius-md); cursor: pointer; margin-bottom: 12px; width: 100%; font-size: 13px; font-weight: 500; transition: 0.2s;">
            🌙 Темна тема
        </button>

        <a href="../logout.php" class="logout-btn">Вийти</a>
    </div>
</aside>
<script>
    const themeToggleBtn = document.getElementById('theme-toggle');
    
    function updateBtnText(theme) {
        if (theme === 'dark') {
            themeToggleBtn.innerText = '☀️ Світла тема';
            themeToggleBtn.style.background = 'var(--bg-light)';
        } else {
            themeToggleBtn.innerText = '🌙 Темна тема';
            themeToggleBtn.style.background = 'transparent';
        }
    }

    if (localStorage.getItem('theme') === 'dark') {
        updateBtnText('dark');
    }

    themeToggleBtn.addEventListener('click', () => {
        let currentTheme = document.documentElement.getAttribute('data-theme');
        let newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        updateBtnText(newTheme);
    });
</script>