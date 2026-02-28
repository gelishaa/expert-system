<?php
session_start();
require_once '../config/db.php';

// Перевірка: чи це взагалі користувач, і чи він АДМІНІСТРАТОР
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // Якщо ні - відправляємо геть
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
        // Зберігаємо тест у базу
        $sql = "INSERT INTO tests (title, description, created_by) VALUES (:title, :description, :created_by)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':created_by' => $admin_id
        ]);

        // Отримуємо ID щойно створеного тесту
        $new_test_id = $pdo->lastInsertId();

        // Перенаправляємо на сторінку додавання питань (створимо її пізніше)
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
    <title>Створення тесту</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn-secondary">← Назад у кабінет</a>
        
        <h2>Створити новий тест</h2>
        <p>Цей тест буде доступний для проходження експертам.</p>

        <?php if($message): ?>
            <div class="<?= $msg_class ?>"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label>Назва тесту:</label>
            <input type="text" name="title" required placeholder="Наприклад: Тест на знання PHP">

            <label>Опис тесту (необов'язково):</label>
            <textarea name="description" rows="4" placeholder="Коротко опишіть, що перевіряє цей тест..."></textarea>

            <button type="submit">Створити та перейти до додавання питань</button>
        </form>
    </div>
</body>
</html>