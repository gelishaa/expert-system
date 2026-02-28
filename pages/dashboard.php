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
    <title>Особистий кабінет</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1>Особистий кабінет</h1>
                <p>Вітаємо, <strong><?= htmlspecialchars($username) ?></strong></p>
            </div>
            <div style="text-align: right;">
                <span style="background: #e9ecef; padding: 5px 10px; border-radius: 15px; font-size: 0.9em;">
                    <?= $role_name ?>
                </span>
                <br><br>
                <a href="../logout.php" style="color: #dc3545;">Вийти</a>
            </div>
        </div>

        <h3>Доступні дії:</h3>
        <ul class="menu-list">
            <?php if ($role === 'admin'): ?>
                <li><a href="create_test.php">📋 Створити новий тест</a></li>
                <li><a href="#">👥 Керування користувачами</a></li>
            <?php elseif ($role === 'expert'): ?>
                <li><a href="profile.php">👤 Мій профіль (Редагувати)</a></li>
                <li><a href="tests_list.php">📝 Пройти доступні тести</a></li>
                <li><a href="my_results.php">📊 Мої результати</a></li>
            <?php elseif ($role === 'evaluator'): ?>
                <li><a href="evaluate_list.php">✅ Оцінити експертів</a></li>
            <?php endif; ?>
        </ul>
    </div>
</body>
</html>