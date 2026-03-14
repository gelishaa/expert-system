<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$test_id = $_GET['test_id'] ?? null;

if (!$test_id) {
    die("Помилка: Тест не знайдено.");
}

$stmt = $pdo->prepare("SELECT title FROM tests WHERE id = :id");
$stmt->execute([':id' => $test_id]);
$test = $stmt->fetch();

if (!$test) {
    die("Помилка: Такого тесту не існує.");
}

$message = '';
$msg_class = '';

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

$stmt = $pdo->prepare("SELECT * FROM questions WHERE test_id = :test_id ORDER BY id ASC");
$stmt->execute([':test_id' => $test_id]);
$questions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Додавання питань | Expert System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .grid-2-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .question-list {
            margin-top: 32px;
        }
        .question-item {
            padding: 16px;
            border-bottom: 1px solid var(--gray-light);
        }
        .question-item:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>

<div class="app-layout">
    
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>Тест: <?= htmlspecialchars($test['title'] ?? 'Назва тесту') ?></h1>
                <p style="color: var(--gray); margin-top: 5px;">Додайте запитання до цього тесту.</p>
            </div>
            <a href="create_test.php" style="color: var(--dark); font-weight: 500;">← В кабінет Створити інший тест</a>
        </div>

        <div class="card">
            <?php if(!empty($message)): ?>
                <div style="padding: 12px; border-radius: var(--radius-md); margin-bottom: 24px; font-size: 14px; background: #dcfce7; color: #166534;">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <label>Текст питання:</label>
                <textarea name="question_text" rows="2" required placeholder="Наприклад: Що таке PHP?"></textarea>

                <div class="grid-2-col">
                    <div>
                        <label>Варіант А:</label>
                        <input type="text" name="option_a" required>
                    </div>
                    <div>
                        <label>Варіант В:</label>
                        <input type="text" name="option_b" required>
                    </div>
                    <div>
                        <label>Варіант С:</label>
                        <input type="text" name="option_c" required>
                    </div>
                    <div>
                        <label>Варіант D:</label>
                        <input type="text" name="option_d" required>
                    </div>
                </div>

                <label>Правильна відповідь:</label>
                <select name="correct_option" required>
                    <option value="A">Варіант А</option>
                    <option value="B">Варіант В</option>
                    <option value="C">Варіант С</option>
                    <option value="D">Варіант D</option>
                </select>

                <button type="submit" class="btn-primary" style="margin-top: 24px;">+ Додати питання</button>
            </form>
        </div>

        <div class="card question-list">
            <h2 style="margin-top: 0; font-size: 20px;">Список питань у цьому тесті (<?= count($questions ?? []) ?>)</h2>
            
            <?php if (empty($questions)): ?>
                <p style="color: var(--gray-dark);">Поки що немає жодного питання. Додайте перше!</p>
            <?php else: ?>
                <?php foreach ($questions as $index => $q): ?>
                    <div class="question-item">
                        <strong style="font-size: 16px; color: var(--dark-blue);"><?= $index + 1 ?>. <?= htmlspecialchars($q['question_text']) ?></strong>
                        <div style="color: var(--gray-dark); font-size: 14px; margin-top: 8px;">
                            A: <?= htmlspecialchars($q['option_a']) ?> | 
                            B: <?= htmlspecialchars($q['option_b']) ?> | 
                            C: <?= htmlspecialchars($q['option_c']) ?> | 
                            D: <?= htmlspecialchars($q['option_d']) ?>
                        </div>
                        <div style="color: var(--primary-blue); font-size: 14px; margin-top: 8px; font-weight: 600;">
                            Правильна відповідь: <?= htmlspecialchars($q['correct_option']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

</div>

</body>
</html>