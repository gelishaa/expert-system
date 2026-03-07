<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'expert') {
    header("Location: dashboard.php");
    exit;
}

$sql = "SELECT t.id, t.title, t.description, COUNT(q.id) as q_count 
        FROM tests t 
        LEFT JOIN questions q ON t.id = q.test_id 
        GROUP BY t.id 
        HAVING q_count > 0";
$stmt = $pdo->query($sql);
$tests = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Доступні тести | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="app-layout">
    
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Доступні тести</h1>
                <p style="color: var(--gray); margin-top: 5px;">Оберіть тест зі списку нижче, щоб підтвердити свою компетентність.</p>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 24px;">
            <?php if (count($tests) === 0): ?>
                <div class="card" style="grid-column: 1 / -1;">
                    <p style="color: var(--gray-dark);">Наразі немає доступних тестів. Зверніться до адміністратора.</p>
                </div>
            <?php else: ?>
                <?php foreach ($tests as $test): ?>
                    <div class="card" style="display: flex; flex-direction: column;">
                        <h3 style="margin-top: 0; margin-bottom: 8px; font-size: 20px;"><?= htmlspecialchars($test['title']) ?></h3>
                        <p style="color: var(--primary-blue); font-size: 14px; font-weight: 600; margin-top: 0;">
                            Питань у тесті: <?= $test['q_count'] ?>
                        </p>
                        <p style="color: var(--gray-dark); margin-bottom: 24px; flex-grow: 1;">
                            <?= htmlspecialchars($test['description']) ?>
                        </p>
                        
                        <a href="take_test.php?id=<?= $test['id'] ?>" class="btn-primary" style="text-align: center;">Почати тестування ▶</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </main>
</div>

</body>
</html>