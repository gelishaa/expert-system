<?php
session_start();
require_once '../config/db.php';

// Перевірка: чи це Експерт
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'expert') {
    header("Location: dashboard.php");
    exit;
}

// Запит у БД: беремо всі тести, і рахуємо скільки в них питань.
// Показуємо тільки ті тести, де кількість питань більше 0.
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
    <title>Доступні тести</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .test-card {
            background: #fff;
            border: 1px solid #ddd;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .test-card h3 { margin-top: 0; color: #007bff; }
        .test-meta { color: #666; font-size: 0.9em; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn-secondary">← Назад у кабінет</a>
        
        <h2>Доступні тести для перевірки знань</h2>
        <p>Оберіть тест зі списку нижче, щоб підтвердити свою компетентність.</p>

        <?php if (count($tests) === 0): ?>
            <p>Наразі немає доступних тестів. Зверніться до адміністратора.</p>
        <?php else: ?>
            <?php foreach ($tests as $test): ?>
                <div class="test-card">
                    <h3><?= htmlspecialchars($test['title']) ?></h3>
                    <p class="test-meta">Кількість питань: <strong><?= $test['q_count'] ?></strong></p>
                    <p><?= htmlspecialchars($test['description']) ?></p>
                    
                    <a href="take_test.php?id=<?= $test['id'] ?>" style="display: inline-block; background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px;">Почати тестування ▶</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>