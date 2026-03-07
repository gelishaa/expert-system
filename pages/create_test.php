<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$message = '';
$msg_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $admin_id = $_SESSION['user_id'];

    if (!empty($title)) {
        $sql = "INSERT INTO tests (title, description, created_by) VALUES (:title, :description, :created_by)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':created_by' => $admin_id
        ]);

        $new_test_id = $pdo->lastInsertId();

        header("Location: add_question.php?test_id=" . $new_test_id);
        exit;
    } else {
        $message = "Назва тесту є обов'язковою!";
        $msg_class = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Створити тест | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="app-layout">
    
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Створення нового тесту</h1>
                <p style="color: var(--gray); margin-top: 5px;">Додайте інформацію про тест та запитання для перевірки експертів</p>
            </div>
        </div>

        <div class="card" style="max-width: 800px;">
            <?php if(!empty($message)): ?>
                <div style="padding: 12px; border-radius: var(--radius-md); margin-bottom: 24px; font-size: 14px; background: #dcfce7; color: #166534;">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <label>Назва тесту</label>
                <input type="text" name="title" required placeholder="Введіть назву тесту...">

                <label>Опис тесту</label>
                <textarea name="description" rows="3" placeholder="Про що цей тест?"></textarea>

                <button type="submit" class="btn-primary" style="margin-top: 24px;">Зберегти в базу даних</button>
            </form>

            </div>
    </main>

</div>

</body>
</html>