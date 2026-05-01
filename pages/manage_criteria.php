<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_criterion'])) {
    $group_type = $_POST['group_type'];
    $question_text = trim($_POST['question_text']);
    $weight = (float) $_POST['weight'];

    if (!empty($question_text)) {
        $stmt = $pdo->prepare("INSERT INTO evaluation_criteria (group_type, question_text, weight) VALUES (?, ?, ?)");
        if ($stmt->execute([$group_type, $question_text, $weight])) {
            $message = "Критерій успішно додано!";
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM evaluation_criteria WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: manage_criteria.php");
    exit;
}

$stmt = $pdo->query("SELECT * FROM evaluation_criteria ORDER BY group_type, id");
$criteria = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Керування критеріями | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="app-layout">
    
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Керування критеріями</h1>
                <p style="color: var(--gray); margin-top: 5px;">Створюйте питання для груп "Освіта" та "Досвід" і задавайте їм вагові коефіцієнти</p>
            </div>
        </div>

        <?php if(!empty($message)): ?>
            <div style="padding: 12px; border-radius: var(--radius-md); margin-bottom: 24px; font-size: 14px; background: #dcfce7; color: #166534;">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="card" style="margin-bottom: 32px;">
            <h3 style="margin-top:0; margin-bottom:16px;">Додати нове питання</h3>
            <form method="POST" action="">
                <label>Група:</label>
                <select name="group_type" required>
                    <option value="experience">Досвід роботи</option>
                    <option value="education">Освіта</option>
                </select>

                <label>Текст питання (наприклад: "Оцініть стаж роботи" або "Рівень вищої освіти"):</label>
                <input type="text" name="question_text" required placeholder="Введіть питання...">

                <label>Ваговий коефіцієнт (від 0.01 до 1.00):</label>
                <input type="number" name="weight" min="0.01" max="1.00" step="0.01" value="0.50" required>

                <button type="submit" name="add_criterion" class="btn-primary" style="margin-top: 24px;">Додати критерій</button>
            </form>
        </div>

        <div class="card">
            <h3 style="margin-top:0; margin-bottom:16px;">Існуючі критерії</h3>
            <table style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="border-bottom: 2px solid var(--gray-light);">
                        <th style="padding: 12px 8px;">Група</th>
                        <th style="padding: 12px 8px;">Питання</th>
                        <th style="padding: 12px 8px;">Вага</th>
                        <th style="padding: 12px 8px;">Дія</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($criteria) > 0): ?>
                        <?php foreach($criteria as $c): ?>
                        <tr style="border-bottom: 1px solid var(--gray-light);">
                            <td style="padding: 12px 8px; font-weight: 600;">
                                <?= $c['group_type'] === 'experience' ? 'Досвід' : 'Освіта' ?>
                            </td>
                            <td style="padding: 12px 8px;"><?= htmlspecialchars($c['question_text']) ?></td>
                            <td style="padding: 12px 8px;"><?= $c['weight'] ?></td>
                            <td style="padding: 12px 8px;">
                                <a href="?delete=<?= $c['id'] ?>" style="color: #ef4444; font-weight: 500;" onclick="return confirm('Ви точно хочете видалити цей критерій?')">Видалити</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="padding: 16px; text-align: center; color: var(--gray);">Критерії ще не створені. Додайте перше питання вище.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>

</body>
</html>