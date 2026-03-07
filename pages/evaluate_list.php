<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'evaluator') {
    header("Location: dashboard.php");
    exit;
}

$sql = "SELECT u.id, u.email, p.full_name 
        FROM users u 
        LEFT JOIN expert_profiles p ON u.id = p.user_id 
        WHERE u.role = 'expert'";
$stmt = $pdo->query($sql);
$experts = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Список експертів | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .modern-table { width: 100%; border-collapse: collapse; text-align: left; }
        .modern-table th { background-color: var(--bg-light); color: var(--gray-dark); padding: 16px; font-weight: 600; font-size: 14px; border-bottom: 2px solid var(--gray-light); }
        .modern-table td { padding: 16px; border-bottom: 1px solid var(--gray-light); font-size: 14px; color: var(--dark); vertical-align: middle; }
        .modern-table tr:hover { background-color: #f8fafc; }
        
        .btn-action { background: var(--primary-blue); color: white; padding: 8px 16px; border-radius: var(--radius-md); font-size: 13px; font-weight: 500; transition: 0.2s; border: none; cursor: pointer; display: inline-block; }
        .btn-action:hover { background: var(--dark-blue); }
    </style>
</head>
<body>

<div class="app-layout">
    
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Оцінювання експертів</h1>
                <p style="color: var(--gray); margin-top: 5px;">Оберіть експерта зі списку, щоб переглянути його результати та розрахувати компетентність.</p>
            </div>
        </div>

        <div class="card">
            <?php if (count($experts) === 0): ?>
                <p style="color: var(--gray-dark);">У системі поки немає зареєстрованих експертів.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>ПІБ (з профілю)</th>
                                <th>Email адреса</th>
                                <th>Дія</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($experts as $expert): ?>
                                <tr>
                                    <td style="color: var(--gray-dark);">#<?= $expert['id'] ?></td>
                                    <td style="font-weight: 500;"><?= htmlspecialchars($expert['full_name'] ?? 'Профіль не заповнено') ?></td>
                                    <td><?= htmlspecialchars($expert['email']) ?></td>
                                    <td>
                                        <a href="evaluate_detail.php?expert_id=<?= $expert['id'] ?>" class="btn-action">Перейти до оцінювання</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>

</div>

</body>
</html>