<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$message = '';

if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    
    if ($delete_id === $_SESSION['user_id']) {
        $message = "Помилка: Ви не можете видалити власний акаунт!";
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $delete_id]);
        $message = "Користувача успішно видалено.";
    }
}

$stmt = $pdo->query("SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC");
$all_users = $stmt->fetchAll();

$roles_ukr = [
    'admin' => 'Адміністратор',
    'expert' => 'Експерт',
    'evaluator' => 'Оцінювач'
];
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Керування користувачами | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .modern-table { width: 100%; border-collapse: collapse; text-align: left; }
        .modern-table th { background-color: var(--bg-light); color: var(--gray-dark); padding: 16px; font-weight: 600; font-size: 14px; border-bottom: 2px solid var(--gray-light); }
        .modern-table td { padding: 16px; border-bottom: 1px solid var(--gray-light); font-size: 14px; color: var(--dark); vertical-align: middle; }
        .modern-table tr:hover { background-color: #f8fafc; }
        
        .badge { padding: 6px 12px; border-radius: 50px; font-size: 12px; font-weight: 600; display: inline-block; }
        .badge-admin { background: #fee2e2; color: #b91c1c; } 
        .badge-expert { background: #e0e7ff; color: #3730a3; } 
        .badge-evaluator { background: #fef3c7; color: #92400e; } 
        
        .btn-danger { background: #ef4444; color: white; padding: 8px 16px; border-radius: var(--radius-md); font-size: 13px; font-weight: 500; transition: 0.2s; border: none; cursor: pointer; }
        .btn-danger:hover { background: #dc2626; }
    </style>
</head>
<body>

<div class="app-layout">
    
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Керування користувачами</h1>
                <p style="color: var(--gray); margin-top: 5px;">Список усіх зареєстрованих користувачів у системі.</p>
            </div>
        </div>

        <div class="card">
            <?php if(!empty($message)): ?>
                <div style="padding: 12px; border-radius: var(--radius-md); margin-bottom: 24px; font-size: 14px; background: #dcfce7; color: #166534;">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <div style="overflow-x: auto;">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>ПІБ (Ім'я)</th>
                            <th>Email адреса</th>
                            <th>Роль у системі</th>
                            <th>Дата реєстрації</th>
                            <th>Дії</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_users as $u): ?>
                            <?php 
                                $badge_class = 'badge-expert';
                                if ($u['role'] === 'admin') $badge_class = 'badge-admin';
                                if ($u['role'] === 'evaluator') $badge_class = 'badge-evaluator';
                            ?>
                            <tr>
                                <td style="color: var(--gray-dark);">#<?= $u['id'] ?></td>
                                <td style="font-weight: 500;"><?= htmlspecialchars($u['username']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <span class="badge <?= $badge_class ?>"><?= $roles_ukr[$u['role']] ?? $u['role'] ?></span>
                                </td>
                                <td style="color: var(--gray-dark);"><?= date('d.m.Y H:i', strtotime($u['created_at'])) ?></td>
                                <td>
                                    <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                        <a href="manage_users.php?delete_id=<?= $u['id'] ?>" class="btn-danger" onclick="return confirm('Ви впевнені, що хочете видалити цього користувача? Усі його дані будуть втрачені!');">Видалити</a>
                                    <?php else: ?>
                                        <span style="color: var(--gray); font-size: 13px; font-weight: 500;">Ваш акаунт</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</div>

</body>
</html>