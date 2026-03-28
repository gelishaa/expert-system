<?php
session_start();
require_once '../config/db.php';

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

$total_users = 0;
$total_tests_taken = 0;
$recent_activities = [];

if ($role === 'admin') {
    $stmt_users = $pdo->query("SELECT COUNT(*) FROM users");
    $total_users = $stmt_users->fetchColumn();

    $stmt_tests = $pdo->query("SELECT COUNT(*) FROM test_results");
    $total_tests_taken = $stmt_tests->fetchColumn();
}

if ($role === 'admin' || $role === 'evaluator') {
    $stmt_act = $pdo->query("SELECT tr.score, tr.total_questions, tr.passed_at, t.title as test_title, u.username FROM test_results tr JOIN tests t ON tr.test_id = t.id JOIN users u ON tr.user_id = u.id ORDER BY tr.passed_at DESC LIMIT 5");
    $recent_activities = $stmt_act->fetchAll();
} elseif ($role === 'expert') {
    $stmt_act = $pdo->prepare("SELECT tr.score, tr.total_questions, tr.passed_at, t.title as test_title FROM test_results tr JOIN tests t ON tr.test_id = t.id WHERE tr.user_id = :uid ORDER BY tr.passed_at DESC LIMIT 5");
    $stmt_act->execute([':uid' => $_SESSION['user_id']]);
    $recent_activities = $stmt_act->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Дашборд | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .activity-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid var(--gray-light);
        }
        .activity-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
    </style>
</head>
<body>
<div class="app-layout">
    <?php include '../includes/sidebar.php'; ?>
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
                    <h3 style="color: var(--dark);">Доступні тести</h3>
                    <div class="value" style="color: var(--dark);">Переглянути ↗</div>
                </div>
            <?php elseif ($role === 'admin'): ?>
                <div class="stat-card bg-peach">
                    <h3>Всього користувачів</h3>
                    <div class="value"><?= $total_users ?></div>
                </div>
                <div class="stat-card bg-yellow">
                    <h3 style="color: var(--dark);">Складено тестів</h3>
                    <div class="value" style="color: var(--dark);"><?= $total_tests_taken ?></div>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2 style="margin-top: 0; margin-bottom: 16px;">Останні дії в системі</h2>
            
            <?php if (empty($recent_activities)): ?>
                <p style="color: var(--gray-dark);">Поки що немає жодних записів про тестування.</p>
            <?php else: ?>
                <div>
                    <?php foreach ($recent_activities as $act): ?>
                        <div class="activity-item">
                            <div>
                                <?php if ($role === 'admin' || $role === 'evaluator'): ?>
                                    <strong style="color: var(--dark-blue);"><?= htmlspecialchars($act['username']) ?></strong> завершив(ла) тест 
                                <?php else: ?>
                                    Ви пройшли тест 
                                <?php endif; ?>
                                <strong style="color: var(--dark);">«<?= htmlspecialchars($act['test_title']) ?>»</strong>
                            </div>
                            <div style="text-align: right;">
                                <span style="background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 50px; font-weight: 600; font-size: 12px;">
                                    <?= $act['score'] ?> / <?= $act['total_questions'] ?>
                                </span>
                                <div style="color: var(--gray); font-size: 12px; margin-top: 6px;">
                                    <?= date('d.m.Y H:i', strtotime($act['passed_at'])) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>