<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: manage_criteria.php");
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $group_type = $_POST['group_type'];
    $question_text = trim($_POST['question_text']);
    $weight = (float) $_POST['weight'];

    if (!empty($question_text)) {
        $stmt = $pdo->prepare("UPDATE evaluation_criteria SET group_type = ?, question_text = ?, weight = ? WHERE id = ?");
        if ($stmt->execute([$group_type, $question_text, $weight, $id])) {
            $message = "Критерій успішно оновлено!";
        }
    } else {
        $message = "Текст питання не може бути порожнім.";
    }
}

$stmt = $pdo->prepare("SELECT * FROM evaluation_criteria WHERE id = ?");
$stmt->execute([$id]);
$criterion = $stmt->fetch();

if (!$criterion) {
    header("Location: manage_criteria.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Редагування критерію | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="app-layout">
    
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Редагування критерію</h1>
                <p style="color: var(--gray); margin-top: 5px;">Зміна тексту, групи або вагового коефіцієнта оцінювання</p>
            </div>
            <a href="manage_criteria.php" style="color: var(--dark); font-weight: 500;">← Повернутися до списку</a>
        </div>

        <?php if(!empty($message)): ?>
            <div style="padding: 12px; border-radius: var(--radius-md); margin-bottom: 24px; font-size: 14px; background: #dcfce7; color: #166534;">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="">
                <label>Група:</label>
                <select name="group_type" required>
                    <option value="experience" <?= $criterion['group_type'] === 'experience' ? 'selected' : '' ?>>Досвід роботи</option>
                    <option value="education" <?= $criterion['group_type'] === 'education' ? 'selected' : '' ?>>Освіта</option>
                </select>

                <label>Текст питання:</label>
                <input type="text" name="question_text" value="<?= htmlspecialchars($criterion['question_text']) ?>" required>

                <label>Ваговий коефіцієнт (від 0.01 до 1.00):</label>
                <input type="number" name="weight" min="0.01" max="1.00" step="0.01" value="<?= htmlspecialchars($criterion['weight']) ?>" required>

                <button type="submit" class="btn-primary" style="margin-top: 24px;">Зберегти зміни</button>
            </form>
        </div>

    </main>
</div>

</body>
</html>