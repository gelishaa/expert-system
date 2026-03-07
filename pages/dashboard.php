<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$role = $_SESSION['role'];
$username = $_SESSION['username'];

$roles_ukr = [
    'admin' => 'Адміністратор',
    'expert' => 'Експерт',
    'evaluator' => 'Оцінювач'
];
$role_name = $roles_ukr[$role] ?? $role;
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | Expert System </title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="app-layout">
    
    <aside class="sidebar">
        <div class="logo">
            <span style="color: var(--primary-blue);">●</span> Expert System
        </div>
        
        <ul class="nav-menu">
            <li><a href="dashboard.php" class="active">Дашборд</a></li>
            
            <?php if ($role === 'admin'): ?>
                <li><a href="create_test.php">Створити тест</a></li>
                <li><a href="manage_users.php">Користувачі</a></li>
            <?php elseif ($role === 'expert'): ?>
                <li><a href="profile.php">Мій профіль</a></li>
                <li><a href="tests_list.php">Пройти тести</a></li>
                <li><a href="my_results.php">Мої результати</a></li>
            <?php elseif ($role === 'evaluator'): ?>
                <li><a href="evaluate_list.php">Оцінити експертів</a></li>
            <?php endif; ?>
        </ul>

        <div class="user-profile-mini">
            <p style="margin: 0 0 5px 0; font-weight: 600; font-size: 14px;"><?= htmlspecialchars($username) ?></p>
            <p style="margin: 0 0 15px 0; font-size: 12px; color: var(--gray);"><?= $role_name ?></p>
            <a href="../logout.php" class="logout-btn">Вийти</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Вітаємо, <?= htmlspecialchars($username) ?>!</h1>
                <p style="color: var(--gray); margin-top: 5px;">Огляд вашого робочого простору</p>
            </div>
            </div>

        <div class="stats-grid">
            <div class="stat-card bg-dark">
                <h3>Ваша роль</h3>
                <div class="value"><?= $role_name ?></div>
            </div>
            
            <?php if ($role === 'expert'): ?>
                <div class="stat-card bg-purple">
                    <h3>Статус профілю</h3>
                    <div class="value">Активний</div>
                </div>
                <div class="stat-card bg-yellow">
                    <h3>Доступні тести</h3>
                    <div class="value" style="color: var(--dark);">Переглянути ↗</div>
                </div>
            <?php elseif ($role === 'admin'): ?>
                <div class="stat-card bg-peach">
                    <h3>Система</h3>
                    <div class="value">В нормі</div>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2 style="margin-top: 0;">Останні дії</h2>
            <p style="color: var(--gray-dark);">Тут буде відображатися історія ваших дій або важливі сповіщення системи.</p>
            <br>
            <p>Оберіть потрібний розділ у боковому меню ліворуч, щоб розпочати роботу.</p>
        </div>
    </main>

</div>

</body>
</html>