<?php
session_start();
require_once '../config/db.php';

// Перевірка: чи це Оцінювач
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'evaluator') {
    header("Location: dashboard.php");
    exit;
}

// Отримуємо список усіх експертів та їхні ПІБ з профілю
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
    <title>Список експертів для оцінювання</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
        .btn-evaluate {
            background-color: #17a2b8;
            color: white;
            padding: 8px 12px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.9em;
        }
        .btn-evaluate:hover {
            background-color: #138496;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn-secondary">← Назад у кабінет</a>
        
        <h2>Експерти системи</h2>
        <p>Оберіть експерта зі списку, щоб переглянути його результати та розрахувати загальний рівень компетентності.</p>

        <?php if (count($experts) === 0): ?>
            <p>У системі поки немає зареєстрованих експертів.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ПІБ (з профілю)</th>
                        <th>Email</th>
                        <th>Дія</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($experts as $expert): ?>
                        <tr>
                            <td><?= $expert['id'] ?></td>
                            <td><?= htmlspecialchars($expert['full_name'] ?? 'Профіль не заповнено') ?></td>
                            <td><?= htmlspecialchars($expert['email']) ?></td>
                            <td>
                                <a href="evaluate_detail.php?expert_id=<?= $expert['id'] ?>" class="btn-evaluate">🔍 Оцінити</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>