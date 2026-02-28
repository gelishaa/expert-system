<?php
session_start();
require_once '../config/db.php';

// Перевірка: чи це Експерт
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'expert') {
    header("Location: dashboard.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Отримуємо дані профілю експерта
$stmt = $pdo->prepare("SELECT full_name FROM expert_profiles WHERE user_id = :id");
$stmt->execute([':id' => $user_id]);
$profile = $stmt->fetch();
$full_name = $profile['full_name'] ?? $_SESSION['username'];

// Отримуємо ОСТАННЮ оцінку з бази даних
$stmt = $pdo->prepare("SELECT * FROM evaluations WHERE expert_id = :id ORDER BY evaluated_at DESC LIMIT 1");
$stmt->execute([':id' => $user_id]);
$evaluation = $stmt->fetch();

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Мої результати</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* Стилі спеціально для звіту */
        .report-card {
            background: #fff;
            padding: 40px;
            border: 2px solid #007bff;
            border-radius: 10px;
            margin-top: 20px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .score-circle {
            display: inline-block;
            width: 150px;
            height: 150px;
            line-height: 150px;
            border-radius: 50%;
            background: #28a745;
            color: white;
            font-size: 48px;
            font-weight: bold;
            margin: 20px 0;
        }
        .details-table {
            width: 80%;
            margin: 20px auto;
            border-collapse: collapse;
        }
        .details-table th, .details-table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        
        /* СТИЛІ ДЛЯ ЕКСПОРТУ В PDF (ДРУК) */
        @media print {
            body { background: white; margin: 0; padding: 0; }
            .container { box-shadow: none; max-width: 100%; margin: 0; }
            /* Ховаємо кнопки, щоб вони не потрапили в PDF */
            .no-print { display: none !important; }
            .report-card { border: none; box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn-secondary no-print">← Назад у кабінет</a>
        
        <div class="report-card">
            <h1 style="color: #007bff; margin-bottom: 5px;">ОФІЦІЙНИЙ ВИСНОВОК</h1>
            <p style="color: #666; margin-top: 0;">Система оцінювання компетентності експертів</p>
            
            <hr style="border: 1px solid #eee; margin: 30px 0;">
            
            <h3>Експерт: <strong><?= htmlspecialchars($full_name) ?></strong></h3>
            
            <?php if (!$evaluation): ?>
                <div style="padding: 40px; background: #fff3cd; color: #856404; border-radius: 8px; margin-top: 20px;">
                    <h3>⏳ Оцінювання ще не завершено</h3>
                    <p>Ваші дані знаходяться на перевірці в Оцінювача. Будь ласка, зачекайте, поки він розрахує вашу компетентність.</p>
                </div>
            <?php else: ?>
                <p>За результатами багатокритеріального математичного аналізу, загальний рівень компетентності становить:</p>
                
                <div class="score-circle">
                    <?= ($evaluation['final_competence'] * 100) ?>%
                </div>
                
                <h4>Деталізація оцінок (за 10-бальною шкалою):</h4>
                <table class="details-table">
                    <tr>
                        <th>Критерій</th>
                        <th>Бали</th>
                    </tr>
                    <tr>
                        <td>📝 Автоматичне тестування</td>
                        <td><strong><?= $evaluation['test_score'] ?> / 10</strong></td>
                    </tr>
                    <tr>
                        <td>🎓 Освіта</td>
                        <td><strong><?= $evaluation['education_score'] ?> / 10</strong></td>
                    </tr>
                    <tr>
                        <td>💼 Практичний досвід</td>
                        <td><strong><?= $evaluation['experience_score'] ?> / 10</strong></td>
                    </tr>
                </table>
                
                <p style="color: #999; font-size: 0.8em; margin-top: 40px;">
                    Дата формування звіту: <?= date('d.m.Y H:i', strtotime($evaluation['evaluated_at'])) ?>
                </p>

                <button onclick="window.print()" class="no-print" style="background: #dc3545; font-size: 1.2em; padding: 15px; margin-top: 30px; width: auto;">
                    📄 Завантажити як PDF
                </button>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>