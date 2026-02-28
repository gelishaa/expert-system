<?php
session_start();
require_once '../config/db.php';

// Перевірка прав (тільки адмін)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

// Отримуємо ID тесту з адресного рядка (URL)
$test_id = $_GET['test_id'] ?? null;

if (!$test_id) {
    die("Помилка: Тест не знайдено.");
}

// Отримуємо інформацію про тест, щоб вивести його назву
$stmt = $pdo->prepare("SELECT title FROM tests WHERE id = :id");
$stmt->execute([':id' => $test_id]);
$test = $stmt->fetch();

if (!$test) {
    die("Помилка: Такого тесту не існує.");
}

$message = '';
$msg_class = '';

// Обробка форми: збереження нового питання в базу
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question_text = trim($_POST['question_text']);
    $option_a = trim($_POST['option_a']);
    $option_b = trim($_POST['option_b']);
    $option_c = trim($_POST['option_c']);
    $option_d = trim($_POST['option_d']);
    $correct_option = $_POST['correct_option'];

    if (!empty($question_text) && !empty($option_a) && !empty($option_b)) {
        $sql = "INSERT INTO questions (test_id, question_text, option_a, option_b, option_c, option_d, correct_option) 
                VALUES (:test_id, :question_text, :a, :b, :c, :d, :correct)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':test_id' => $test_id,
            ':question_text' => $question_text,
            ':a' => $option_a,
            ':b' => $option_b,
            ':c' => $option_c,
            ':d' => $option_d,
            ':correct' => $correct_option
        ]);
        $message = "Питання успішно додано!";
        $msg_class = "success";
    } else {
        $message = "Будь ласка, заповніть текст питання та всі варіанти відповідей.";
        $msg_class = "error";
    }
}

// Отримуємо всі вже існуючі питання для цього тесту (щоб показати їх списком)
$stmt = $pdo->prepare("SELECT * FROM questions WHERE test_id = :test_id ORDER BY id ASC");
$stmt->execute([':test_id' => $test_id]);
$questions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Додавання питань</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .question-card {
            background: #fdfdfd;
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            border-left: 4px solid #007bff;
        }
        .correct {
            font-weight: bold;
            color: green;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn-secondary">← В кабінет</a>
        <a href="create_test.php" class="btn-secondary">Створити інший тест</a>
        
        <h2>Тест: <?= htmlspecialchars($test['title']) ?></h2>
        <p>Додайте запитання до цього тесту.</p>

        <?php if($message): ?>
            <div class="<?= $msg_class ?>"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST" action="" style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
            <label>Текст питання:</label>
            <textarea name="question_text" rows="2" required placeholder="Наприклад: Що таке PHP?"></textarea>

            <div style="display: flex; gap: 10px;">
                <div style="flex: 1;">
                    <label>Варіант А:</label>
                    <input type="text" name="option_a" required>
                </div>
                <div style="flex: 1;">
                    <label>Варіант B:</label>
                    <input type="text" name="option_b" required>
                </div>
            </div>

            <div style="display: flex; gap: 10px;">
                <div style="flex: 1;">
                    <label>Варіант C:</label>
                    <input type="text" name="option_c" required>
                </div>
                <div style="flex: 1;">
                    <label>Варіант D:</label>
                    <input type="text" name="option_d" required>
                </div>
            </div>

            <label>Правильна відповідь:</label>
            <select name="correct_option">
                <option value="A">Варіант А</option>
                <option value="B">Варіант B</option>
                <option value="C">Варіант C</option>
                <option value="D">Варіант D</option>
            </select>

            <button type="submit" style="margin-top: 10px;">➕ Додати питання</button>
        </form>

        <hr style="margin: 30px 0;">

        <h3>Список питань у цьому тесті (<?= count($questions) ?>)</h3>
        
        <?php if (count($questions) === 0): ?>
            <p style="color: #666;">Поки що немає жодного питання. Додайте перше!</p>
        <?php else: ?>
            <?php foreach ($questions as $index => $q): ?>
                <div class="question-card">
                    <strong>Питання <?= $index + 1 ?>:</strong> <?= htmlspecialchars($q['question_text']) ?><br><br>
                    
                    <span class="<?= $q['correct_option'] === 'A' ? 'correct' : '' ?>">A) <?= htmlspecialchars($q['option_a']) ?></span><br>
                    <span class="<?= $q['correct_option'] === 'B' ? 'correct' : '' ?>">B) <?= htmlspecialchars($q['option_b']) ?></span><br>
                    <span class="<?= $q['correct_option'] === 'C' ? 'correct' : '' ?>">C) <?= htmlspecialchars($q['option_c']) ?></span><br>
                    <span class="<?= $q['correct_option'] === 'D' ? 'correct' : '' ?>">D) <?= htmlspecialchars($q['option_d']) ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
    </div>
</body>
</html>