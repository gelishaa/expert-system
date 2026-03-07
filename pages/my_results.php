<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'expert') {
    header("Location: dashboard.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT full_name FROM expert_profiles WHERE user_id = :id");
$stmt->execute([':id' => $user_id]);
$profile = $stmt->fetch();
$full_name = $profile['full_name'] ?? $_SESSION['username'];

$stmt = $pdo->prepare("SELECT * FROM evaluations WHERE expert_id = :id ORDER BY evaluated_at DESC LIMIT 1");
$stmt->execute([':id' => $user_id]);
$evaluation = $stmt->fetch();

?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Мої результати | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .report-card {
            background: var(--white);
            padding: 48px;
            border: 1px solid var(--gray-light);
            border-radius: var(--radius-lg);
            text-align: center;
            box-shadow: var(--shadow-sm);
            max-width: 800px;
            margin: 0 auto;
        }
        .score-circle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 160px;
            height: 160px;
            border-radius: 50%;
            background: var(--primary-blue); 
            color: var(--white);
            font-size: 56px;
            font-weight: 700;
            margin: 32px 0;
            box-shadow: var(--shadow-md);
        }
        .details-table {
            width: 100%;
            max-width: 600px;
            margin: 24px auto;
            border-collapse: collapse;
        }
        .details-table th, .details-table td {
            padding: 16px;
            border-bottom: 1px solid var(--gray-light);
            text-align: left;
            font-size: 16px;
        }
        .details-table th {
            color: var(--gray-dark);
            font-weight: 500;
        }
        
        @media print {
            body { background: white; margin: 0; padding: 0; }
            .sidebar { display: none !important; } 
            .main-content { margin-left: 0 !important; padding: 0 !important; } 
            .no-print { display: none !important; } 
            .report-card { border: none; box-shadow: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="app-layout">
    
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header no-print">
            <div>
                <h1>Мої результати</h1>
                <p style="color: var(--gray); margin-top: 5px;">Офіційний висновок про ваш рівень компетентності</p>
            </div>
        </div>

        <div class="report-card">
            <h2 style="color: var(--dark-blue); margin-bottom: 5px; font-size: 28px;">ОФІЦІЙНИЙ ВИСНОВОК</h2>
            <p style="color: var(--gray); margin-top: 0;">Система оцінювання компетентності Expert System</p>
            
            <hr style="border: none; border-top: 1px solid var(--gray-light); margin: 32px 0;">
            
            <h3 style="font-size: 20px; font-weight: 500; color: var(--gray-dark);">Експерт: <strong style="color: var(--dark);"><?= htmlspecialchars($full_name) ?></strong></h3>
            
            <?php if (!$evaluation): ?>
                <div style="padding: 32px; background: var(--accent-yellow); color: var(--dark); border-radius: var(--radius-md); margin-top: 32px;">
                    <h3 style="margin-top: 0;">⏳ Оцінювання ще не завершено</h3>
                    <p style="margin-bottom: 0;">Ваші дані знаходяться на перевірці. Будь ласка, зачекайте, поки Оцінювач розрахує вашу компетентність.</p>
                </div>
            <?php else: ?>
                <p style="color: var(--gray-dark); margin-top: 24px;">За результатами багатокритеріального математичного аналізу, загальний рівень компетентності становить:</p>
                
                <div class="score-circle">
                    <?= ($evaluation['final_competence'] * 100) ?>%
                </div>
                
                <h4 style="color: var(--gray-dark); font-size: 18px;">Деталізація оцінок (за 10-бальною шкалою):</h4>
                <table class="details-table">
                    <tr>
                        <th>Критерій оцінювання</th>
                        <th style="text-align: right;">Отримані бали</th>
                    </tr>
                    <tr>
                        <td>Автоматичне тестування</td>
                        <td style="text-align: right;"><strong><?= $evaluation['test_score'] ?> / 10</strong></td>
                    </tr>
                    <tr>
                        <td>Рівень освіти</td>
                        <td style="text-align: right;"><strong><?= $evaluation['education_score'] ?> / 10</strong></td>
                    </tr>
                    <tr>
                        <td>Практичний досвід</td>
                        <td style="text-align: right;"><strong><?= $evaluation['experience_score'] ?> / 10</strong></td>
                    </tr>
                </table>
                
                <p style="color: var(--gray); font-size: 14px; margin-top: 48px;">
                    Дата формування звіту: <?= date('d.m.Y H:i', strtotime($evaluation['evaluated_at'])) ?>
                </p>

                <button onclick="window.print()" class="btn-primary no-print" style="font-size: 16px; padding: 16px 32px; margin-top: 32px; border-radius: 50px;">
                    📄 Завантажити як PDF
                </button>
            <?php endif; ?>
        </div>
    </main>

</div>

</body>
</html>